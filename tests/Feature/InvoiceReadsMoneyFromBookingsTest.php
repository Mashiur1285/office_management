<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * An invoice reports money, it does not decide it. The price is set on the
 * booking's payment page and the payment is collected there too, so the
 * invoice only repeats both.
 */
class InvoiceReadsMoneyFromBookingsTest extends TestCase
{
    use RefreshDatabase;

    private AirlineTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.view', 'invoice.update', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $client = Client::create(['name' => 'Abdul Kadir', 'passport_number' => 'RO1234567']);

        $this->ticket = AirlineTicket::create([
            'client_id' => $client->id, 'passenger_name' => 'Abdul Kadir', 'passport_number' => 'RO1234567',
            'airline_name' => 'Biman', 'flight_number' => 'BG147', 'origin' => 'DAC', 'destination' => 'DXB',
            'flight_date' => '2026-12-15', 'status' => 'confirmed', 'created_by' => $user->id,
        ]);
    }

    private function collect(float $price, float $paid): void
    {
        // The payment screen is where a ticket is priced; with nothing to
        // collect yet, the price is simply set on the ticket.
        if ($paid <= 0) {
            $this->ticket->forceFill(['total_amount' => $price, 'cost_amount' => $price * 0.8])->save();

            return;
        }

        $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $this->ticket->id,
            'total_amount' => $price, 'cost_amount' => $price * 0.8,
            'amount' => $paid, 'payment_method' => 'Cash', 'payment_date' => '2026-09-20',
        ])->assertSessionHasNoErrors();
    }

    private function raiseInvoice(array $itemOverrides = [], array $overrides = [])
    {
        return $this->post('/invoices', array_merge([
            'client_id' => $this->ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [array_merge([
                'source_type' => 'airline_ticket', 'source_id' => $this->ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => '', 'discount_type' => 'percent',
            ], $itemOverrides)],
        ], $overrides));
    }

    /** With no price sent, the line bills exactly what the ticket costs. */
    public function test_a_line_with_no_price_takes_the_bookings_price(): void
    {
        $this->collect(price: 10000, paid: 4000);

        $this->raiseInvoice()->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(10000, $invoice->items->first()->unit_price, 0.01);
        $this->assertEqualsWithDelta(10000, $invoice->total_amount, 0.01);
    }

    /** Money already taken at the counter is what the invoice calls paid. */
    public function test_the_paid_amount_comes_from_the_payments_not_the_form(): void
    {
        $this->collect(price: 10000, paid: 4000);

        // Someone types a different figure into paid amount; it must not stick.
        $this->raiseInvoice([], ['paid_amount' => 9999])->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(4000, $invoice->paid_amount, 0.01, 'Only what was really collected.');
        $this->assertEqualsWithDelta(6000, $invoice->due_amount, 0.01);
        $this->assertSame('partial', $invoice->payment_status);
    }

    /** A later payment on the ticket shows up on the invoice by itself. */
    public function test_a_payment_taken_after_invoicing_reaches_the_invoice(): void
    {
        $this->collect(price: 10000, paid: 4000);
        $this->raiseInvoice()->assertSessionHasNoErrors();

        $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $this->ticket->id,
            'amount' => 6000, 'payment_method' => 'Cash', 'payment_date' => '2026-09-25',
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::sole()->refresh();
        $this->assertEqualsWithDelta(10000, $invoice->paid_amount, 0.01);
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01);
        $this->assertSame('paid', $invoice->payment_status);
    }

    /** Billing part of a booking is deliberate, so an explicit price stands. */
    public function test_a_line_priced_on_purpose_still_bills_only_that_part(): void
    {
        $this->collect(price: 10000, paid: 0);

        $this->raiseInvoice(['unit_price' => 4000])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(4000, Invoice::sole()->total_amount, 0.01);
    }

    /** And correcting the booking's price must not swallow that split. */
    public function test_correcting_the_price_leaves_a_part_billed_line_alone(): void
    {
        $this->collect(price: 10000, paid: 0);
        $this->raiseInvoice(['unit_price' => 4000])->assertSessionHasNoErrors();

        $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $this->ticket->id,
            'total_amount' => 12000, 'amount' => 100,
            'payment_method' => 'Cash', 'payment_date' => '2026-09-25',
        ])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(4000, Invoice::sole()->refresh()->total_amount, 0.01);
    }

    /** An invoice with no booking behind it is still filled in by hand. */
    public function test_a_manual_invoice_still_takes_its_own_figures(): void
    {
        $this->post('/invoices', [
            'client_id' => $this->ticket->client_id, 'service_category' => 'manpower_exporting',
            'service_type' => 'Processing Fees', 'terms_type' => 'default',
            'paid_amount' => 3000,
            'items' => [[
                'service_description' => 'Recruitment service', 'quantity' => 1,
                'unit_price' => 5000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(5000, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(3000, $invoice->paid_amount, 0.01, 'Nothing collected it for us.');
    }
}
