<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\ClientAccountSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A discount belongs to the sale, not to a printed page: once an invoice
 * reduces what a booking costs, every screen that collects money must ask
 * for the reduced figure.
 */
class InvoiceDiscountBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.update', 'invoice.view', 'airline_ticket.view', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    /** Maisha's ticket: 10,000 fare, 7,000 already collected. */
    private function ticketWithPartPayment(): AirlineTicket
    {
        $client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'MT1234567']);

        $ticket = AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'MT1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'cost_amount'     => 8000,
            'created_by'      => auth()->id(),
        ]);

        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 7000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-30',
        ]);

        return $ticket->refresh();
    }

    private function invoiceWithDiscount(AirlineTicket $ticket, float $discount): Invoice
    {
        $this->post('/invoices', [
            'client_id'        => $ticket->client_id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => [[
                'source_type'         => 'airline_ticket',
                'source_id'           => $ticket->id,
                'service_description' => 'Air Ticketing — Maisha Tasnim',
                'quantity'            => 1,
                'unit_price'          => 10000,
                'discount_type'       => 'amount',
                'discount_value'      => $discount,
            ]],
        ])->assertRedirect();

        return Invoice::sole();
    }

    public function test_a_discount_on_the_invoice_reduces_what_is_collectable(): void
    {
        $ticket = $this->ticketWithPartPayment();

        // Before invoicing the fare governs: 10,000 − 7,000.
        $before = app(ClientAccountSummary::class)->balanceFor($ticket);
        $this->assertEqualsWithDelta(3000, $before['due'], 0.01);

        $this->invoiceWithDiscount($ticket, 100);

        $after = app(ClientAccountSummary::class)->balanceFor($ticket->refresh());

        $this->assertEqualsWithDelta(10000, $after['fare'], 0.01);
        $this->assertEqualsWithDelta(100, $after['discount'], 0.01);
        $this->assertEqualsWithDelta(9900, $after['invoiced'], 0.01);
        $this->assertEqualsWithDelta(2900, $after['due'], 0.01, 'The discount must reach the collection screen.');
    }

    public function test_the_ticket_payment_page_quotes_the_discounted_balance(): void
    {
        $ticket  = $this->ticketWithPartPayment();
        $invoice = $this->invoiceWithDiscount($ticket, 100);

        $this->get("/airline-tickets/payments?ticket_id={$ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedTicket.fare_amount', 10000)
                ->where('selectedTicket.invoiced_amount', 9900)
                ->where('selectedTicket.discount_amount', 100)
                ->where('selectedTicket.invoice_no', $invoice->invoice_no)
                ->where('selectedTicket.due_amount', 2900));
    }

    public function test_collecting_the_undiscounted_amount_is_refused(): void
    {
        $ticket = $this->ticketWithPartPayment();
        $this->invoiceWithDiscount($ticket, 100);

        // The old, pre-discount figure the operator might remember.
        $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $ticket->id,
            'total_amount'      => 10000,
            'cost_amount'       => 8000,
            'amount'            => 3000,
            'payment_method'    => 'Cash',
            'payment_date'      => '2026-09-01',
        ])->assertSessionHasErrors('amount');

        $this->assertEqualsWithDelta(7000, $ticket->refresh()->payments->sum('amount'), 0.01);
    }

    public function test_collecting_the_discounted_amount_settles_both_documents(): void
    {
        $ticket  = $this->ticketWithPartPayment();
        $invoice = $this->invoiceWithDiscount($ticket, 100);

        $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $ticket->id,
            'total_amount'      => 10000,
            'cost_amount'       => 8000,
            'amount'            => 2900,
            'payment_method'    => 'Cash',
            'payment_date'      => '2026-09-01',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $balance = app(ClientAccountSummary::class)->balanceFor($ticket->refresh());

        $this->assertEqualsWithDelta(9900, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(0, $balance['due'], 0.01);
        $this->assertEqualsWithDelta(0, $balance['credit'], 0.01, 'Nothing was over-collected.');

        $invoice->refresh();
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01);
        $this->assertSame('paid', $invoice->payment_status);
    }

    public function test_money_taken_before_a_discount_existed_shows_up_as_credit(): void
    {
        $ticket = $this->ticketWithPartPayment();

        // The full fare was collected first...
        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 3000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-31',
        ]);

        // ...and only then was a discount granted on the invoice.
        $this->invoiceWithDiscount($ticket->refresh(), 100);

        $balance = app(ClientAccountSummary::class)->balanceFor($ticket->refresh());

        $this->assertEqualsWithDelta(0, $balance['due'], 0.01);
        $this->assertEqualsWithDelta(100, $balance['credit'], 0.01, 'The overpaid 100 must not vanish.');
    }

    public function test_an_uninvoiced_booking_still_uses_its_own_fare(): void
    {
        $ticket = $this->ticketWithPartPayment();

        $balance = app(ClientAccountSummary::class)->balanceFor($ticket);

        $this->assertNull($balance['invoiced']);
        $this->assertEqualsWithDelta(0, $balance['discount'], 0.01);
        $this->assertEqualsWithDelta(3000, $balance['due'], 0.01);
    }
}
