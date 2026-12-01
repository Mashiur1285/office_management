<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoicePaymentSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The awkward money cases: refunds that outrun payments, a booking billed
 * twice, someone else's trip on your invoice, a sale given away free.
 */
class InvoiceAccountingEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.update', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    private function client(string $name = 'Asif', string $passport = 'ED1111111'): Client
    {
        return Client::create(['name' => $name, 'passport_number' => $passport]);
    }

    private function ticketFor(Client $client, array $overrides = []): AirlineTicket
    {
        return AirlineTicket::create(array_merge([
            'client_id'       => $client->id,
            'passenger_name'  => $client->name,
            'passport_number' => $client->passport_number,
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 6000,
            'cost_amount'     => 5000,
            'created_by'      => auth()->id(),
        ], $overrides));
    }

    private function payload(Client $client, array $items, array $overrides = []): array
    {
        return array_merge([
            'client_id'        => $client->id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => $items,
        ], $overrides);
    }

    private function line(?AirlineTicket $ticket, array $overrides = []): array
    {
        return array_merge([
            'source_type'         => $ticket ? 'airline_ticket' : null,
            'source_id'           => $ticket?->id,
            'service_description' => 'Air Ticketing',
            'quantity'            => 1,
            'unit_price'          => 6000,
            'discount_type'       => 'percent',
        ], $overrides);
    }

    // ---- Who may be billed for what -------------------------------------

    public function test_one_client_cannot_be_billed_for_another_clients_booking(): void
    {
        $asif   = $this->client();
        $raihan = $this->client('Raihan', 'ED2222222');
        $ticket = $this->ticketFor($raihan);

        $this->post('/invoices', $this->payload($asif, [$this->line($ticket)]))
            ->assertSessionHasErrors('items.0.source_id');

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, IncomeEntry::count());
    }

    public function test_a_booking_that_does_not_exist_is_rejected(): void
    {
        $client = $this->client();

        $this->post('/invoices', $this->payload($client, [
            $this->line(null, ['source_type' => 'airline_ticket', 'source_id' => 987654]),
        ]))->assertSessionHasErrors('items.0.source_id');

        $this->assertSame(0, Invoice::count());
    }

    // ---- Payment synchronisation ----------------------------------------

    public function test_refunds_beyond_what_was_paid_never_push_the_invoice_negative(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [$this->line($ticket)]))->assertRedirect();

        $ticket->payments()->create(['type' => 'payment', 'amount' => 2000, 'payment_method' => 'cash', 'payment_date' => '2026-09-01']);
        $ticket->payments()->create(['type' => 'refund', 'amount' => 5000, 'payment_method' => 'cash', 'payment_date' => '2026-09-02']);

        app(InvoicePaymentSync::class)->syncForBooking($ticket);

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(0, $invoice->paid_amount, 0.01, 'Paid can never be less than nothing.');
        $this->assertEqualsWithDelta(6000, $invoice->due_amount, 0.01, 'Due can never exceed the invoice total.');
        $this->assertSame('unpaid', $invoice->payment_status);
    }

    public function test_a_booking_split_across_two_lines_is_still_capped_at_what_is_charged(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [
            $this->line($ticket, ['unit_price' => 2000, 'service_description' => 'Fare']),
            $this->line($ticket, ['unit_price' => 1000, 'service_description' => 'Service charge']),
        ]))->assertRedirect();

        $ticket->payments()->create(['type' => 'payment', 'amount' => 6000, 'payment_method' => 'cash', 'payment_date' => '2026-09-01']);

        app(InvoicePaymentSync::class)->syncForBooking($ticket);

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(3000, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(3000, $invoice->paid_amount, 0.01, 'Only what this invoice charges may be credited to it.');
        $this->assertSame('paid', $invoice->payment_status);
    }

    public function test_removing_a_payment_puts_the_invoice_back_into_debt(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [$this->line($ticket)]))->assertRedirect();

        $payment = $ticket->payments()->create(['type' => 'payment', 'amount' => 6000, 'payment_method' => 'cash', 'payment_date' => '2026-09-01']);
        app(InvoicePaymentSync::class)->syncForBooking($ticket);
        $this->assertSame('paid', Invoice::sole()->payment_status);

        $payment->delete();
        app(InvoicePaymentSync::class)->syncForBooking($ticket->refresh());

        $this->assertSame('unpaid', Invoice::sole()->payment_status);
        $this->assertEqualsWithDelta(6000, Invoice::sole()->due_amount, 0.01);
    }

    public function test_a_stored_pdf_is_dropped_when_the_balance_changes(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [$this->line($ticket)]))->assertRedirect();
        $this->assertNotNull(Invoice::sole()->pdf_path, 'The invoice PDF is built on save.');

        $ticket->payments()->create(['type' => 'payment', 'amount' => 6000, 'payment_method' => 'cash', 'payment_date' => '2026-09-01']);
        app(InvoicePaymentSync::class)->syncForBooking($ticket);

        $this->assertNull(Invoice::sole()->pdf_path, 'A PDF showing the old balance must not be served again.');
    }

    // ---- Ledger posting --------------------------------------------------

    public function test_a_booking_with_no_supplier_cost_posts_revenue_only(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client, ['cost_amount' => 0]);

        $this->post('/invoices', $this->payload($client, [$this->line($ticket)]))->assertRedirect();

        $this->assertEqualsWithDelta(6000, IncomeEntry::sole()->amount, 0.01);
        $this->assertSame(0, CostOfSale::count());
    }

    public function test_a_booking_with_no_price_still_carries_its_whole_cost(): void
    {
        $client = $this->client();
        // A zero selling price must not divide by zero when apportioning cost.
        $ticket = $this->ticketFor($client, ['total_amount' => 0, 'cost_amount' => 5000]);

        $this->post('/invoices', $this->payload($client, [$this->line($ticket, ['unit_price' => 6000])]))
            ->assertRedirect();

        $this->assertEqualsWithDelta(5000, CostOfSale::sole()->amount, 0.01);
    }

    public function test_a_sale_given_away_free_posts_nothing(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [
            $this->line($ticket, ['discount_type' => 'percent', 'discount_value' => 100]),
        ]))->assertRedirect();

        $this->assertEqualsWithDelta(0, Invoice::sole()->total_amount, 0.01);
        $this->assertSame(0, IncomeEntry::count());
        $this->assertSame(0, CostOfSale::count());
    }

    public function test_invoices_in_different_months_post_to_their_own_periods(): void
    {
        $client = $this->client();

        $this->post('/invoices', $this->payload($client, [
            $this->line(null, ['service_description' => 'August work', 'unit_price' => 1000]),
        ], ['invoice_date' => '2026-08-10']))->assertRedirect();

        $this->travelTo(now()->addMonth());

        $this->post('/invoices', $this->payload($client, [
            $this->line(null, ['service_description' => 'September work', 'unit_price' => 2000]),
        ]))->assertRedirect();

        $this->assertSame(2, AccountingPeriod::count());
        $this->assertSame(2, IncomeEntry::distinct('accounting_period_id')->count('accounting_period_id'));
    }

    public function test_an_invoice_mixing_a_booking_with_hand_typed_work_costs_only_the_booking(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->payload($client, [
            $this->line($ticket),
            $this->line(null, ['service_description' => 'Visa consultancy', 'unit_price' => 1500]),
        ]))->assertRedirect();

        // The ticket earns under its own head, the consultancy under the head
        // the invoice names, so the two are told apart in the books.
        $this->assertSame(2, IncomeEntry::count());
        $this->assertEqualsWithDelta(7500, IncomeEntry::sum('amount'), 0.01);
        $this->assertEqualsWithDelta(
            6000,
            IncomeEntry::where('subcategory', 'Air Ticket Service Charge')->sum('amount'),
            0.01
        );

        $this->assertEqualsWithDelta(5000, CostOfSale::sole()->amount, 0.01, 'Only the ticket was bought from a supplier.');
        $this->assertSame('Air Ticket Service Charge', CostOfSale::sole()->subcategory, 'Cost sits with the sale it belongs to.');
    }

    public function test_a_payment_on_a_booking_nobody_invoiced_changes_nothing(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $ticket->payments()->create(['type' => 'payment', 'amount' => 6000, 'payment_method' => 'cash', 'payment_date' => '2026-09-01']);

        app(InvoicePaymentSync::class)->syncForBooking($ticket);

        $this->assertSame(0, Invoice::count());
        $this->assertSame(1, Payment::count());
    }
}
