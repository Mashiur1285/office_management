<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\Payment;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The invoice form pulls a client's existing bookings so they can be billed
 * without retyping them.
 */
class InvoiceClientServicesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsInvoicer(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('invoice.add', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('invoice.update', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('invoice.view', 'web'));
        $this->actingAs($user);

        return $user;
    }

    private function client(): Client
    {
        return Client::create(['name' => 'Abdul Kadir', 'passport_number' => 'IV1234567']);
    }

    public function test_it_lists_every_booking_the_client_holds(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();

        AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'IV1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'pnr'             => 'ABC123',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 45000,
            'created_by'      => auth()->id(),
        ]);

        VisaApplication::create([
            'client_id'           => $client->id,
            'applicant_name'      => 'Abdul Kadir',
            'passport_number'     => 'IV1234567',
            'no_of_applicants'    => 1,
            'destination_country' => 'Thailand',
            'visa_type'           => 'tourist',
            'entry_type'          => 'single',
            'processing_type'     => 'normal',
            'application_date'    => '2026-08-01',
            'status'              => 'submitted',
            'total_amount'        => 8000,
            'created_by'          => auth()->id(),
        ]);

        $services = $this->getJson("/invoices/client-services/{$client->id}")
            ->assertOk()
            ->json('services');

        $this->assertCount(2, $services);

        $labels = array_column($services, 'category_label');
        $this->assertContains('Air Ticketing', $labels);
        $this->assertContains('Visa Processing', $labels);

        $ticket = collect($services)->firstWhere('category_label', 'Air Ticketing');
        $this->assertEqualsWithDelta(45000, $ticket['total_amount'], 0.01);
        $this->assertEqualsWithDelta(0, $ticket['paid_amount'], 0.01);
        $this->assertEqualsWithDelta(45000, $ticket['due_amount'], 0.01);
        $this->assertFalse($ticket['is_settled']);
        $this->assertStringContainsString('Biman Bangladesh', $ticket['description']);
        $this->assertStringContainsString('PNR ABC123', $ticket['description']);
    }

    public function test_payments_already_made_are_reported_and_settle_a_booking(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();

        $ticket = AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'IV1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 45000,
            'created_by'      => auth()->id(),
        ]);

        $ticket->payments()->save(new Payment([
            'type'           => 'payment',
            'amount'         => 30000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-10',
        ]));
        $ticket->payments()->save(new Payment([
            'type'           => 'refund',
            'amount'         => 5000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-12',
        ]));

        $service = $this->getJson("/invoices/client-services/{$client->id}")
            ->assertOk()
            ->json('services.0');

        // 30,000 paid less a 5,000 refund.
        $this->assertEqualsWithDelta(25000, $service['paid_amount'], 0.01);
        $this->assertEqualsWithDelta(20000, $service['due_amount'], 0.01);
        $this->assertFalse($service['is_settled']);

        $ticket->payments()->save(new Payment([
            'type'           => 'payment',
            'amount'         => 20000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-15',
        ]));

        $settled = $this->getJson("/invoices/client-services/{$client->id}")
            ->assertOk()
            ->json('services.0');

        $this->assertEqualsWithDelta(0, $settled['due_amount'], 0.01);
        $this->assertTrue($settled['is_settled'], 'A fully paid booking must be flagged so it is not billed twice.');
    }

    private function ticketFor(Client $client): AirlineTicket
    {
        return AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'IV1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 45000,
            'created_by'      => auth()->id(),
        ]);
    }

    private function invoicePayload(Client $client, array $items): array
    {
        return [
            'client_id'        => $client->id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => $items,
        ];
    }

    public function test_an_invoice_line_remembers_the_booking_it_bills(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Abdul Kadir',
            'quantity'            => 1,
            'unit_price'          => 45000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $line = InvoiceItem::sole();
        $this->assertSame('airline_ticket', $line->source_type);
        $this->assertSame($ticket->id, $line->source_id);
        $this->assertTrue($ticket->is($line->source));
    }

    public function test_a_booking_already_billed_is_flagged_with_its_invoice_number(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $before = $this->getJson("/invoices/client-services/{$client->id}")->json('services.0');
        $this->assertFalse($before['is_invoiced']);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Abdul Kadir',
            'quantity'            => 1,
            'unit_price'          => 45000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $after = $this->getJson("/invoices/client-services/{$client->id}")->json('services.0');

        $this->assertTrue($after['is_invoiced']);
        $this->assertSame(Invoice::sole()->invoice_no, $after['invoices'][0]['invoice_no']);
    }

    public function test_an_invoice_does_not_report_its_own_lines_as_already_billed(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Abdul Kadir',
            'quantity'            => 1,
            'unit_price'          => 45000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $invoice = Invoice::sole();

        $service = $this->getJson("/invoices/client-services/{$client->id}?except_invoice={$invoice->id}")
            ->json('services.0');

        $this->assertFalse($service['is_invoiced'], 'The invoice being edited must not flag its own booking.');
    }

    public function test_an_arbitrary_class_cannot_be_set_as_a_line_source(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => User::class, // a class name, not an allowed alias
            'source_id'           => 1,
            'service_description' => 'Something',
            'quantity'            => 1,
            'unit_price'          => 100,
            'discount_type'       => 'percent',
        ]]))->assertSessionHasErrors('items.0.source_type');

        $this->assertSame(0, Invoice::count());
    }

    public function test_an_invoice_can_be_created_without_the_optional_contact_fields(): void
    {
        $this->actingAsInvoicer();

        $client = Client::create([
            'name'              => 'Abdul Kadir',
            'passport_number'   => 'IV1234567',
            'organization_name' => 'Kadir Travels',
            'email'             => 'kadir@example.com',
        ]);

        // organization_name and client_email are optional, so a caller may omit them.
        $this->post('/invoices', $this->invoicePayload($client, [[
            'service_description' => 'Consultancy',
            'quantity'            => 1,
            'unit_price'          => 5000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertSame('Kadir Travels', $invoice->organization_name, 'It should fall back to the client.');
        $this->assertSame('kadir@example.com', $invoice->client_email);
    }

    public function test_an_invoice_can_be_updated_without_the_optional_contact_fields(): void
    {
        $this->actingAsInvoicer();

        $client = Client::create([
            'name'              => 'Abdul Kadir',
            'passport_number'   => 'IV1234567',
            'organization_name' => 'Kadir Travels',
            'email'             => 'kadir@example.com',
        ]);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'service_description' => 'Consultancy',
            'quantity'            => 1,
            'unit_price'          => 5000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $invoice = Invoice::sole();

        $this->put("/invoices/{$invoice->id}", $this->invoicePayload($client, [[
            'service_description' => 'Consultancy — revised',
            'quantity'            => 1,
            'unit_price'          => 7500,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $invoice->refresh();
        $this->assertSame('Kadir Travels', $invoice->organization_name);
        $this->assertEqualsWithDelta(7500, $invoice->total_amount, 0.01);
    }

    public function test_the_endpoint_reports_the_booking_under_its_morph_alias(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $this->ticketFor($client);

        $service = $this->getJson("/invoices/client-services/{$client->id}")->json('services.0');

        // Must match the value payments store in payable_type, or nothing lines up.
        $this->assertSame('airline_ticket', $service['source_type']);
    }

    public function test_a_later_payment_on_the_booking_settles_the_invoice(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 2000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-30',
        ]);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Abdul Kadir',
            'quantity'            => 1,
            'unit_price'          => 45000,
            'discount_type'       => 'percent',
            'paid_amount'         => 2000,
        ]]))->assertRedirect();

        // The rest of the money arrives against the ticket, not the invoice.
        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 43000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-09-01',
        ]);

        app(\App\Services\InvoicePaymentSync::class)->syncForBooking($ticket);

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(45000, $invoice->paid_amount, 0.01);
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01);
        $this->assertSame('paid', $invoice->payment_status, 'A fully collected invoice must not still read partial.');
    }

    public function test_the_invoice_is_never_credited_more_than_it_charges(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        // Bill only part of the booking.
        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — part payment',
            'quantity'            => 1,
            'unit_price'          => 10000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 45000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-09-01',
        ]);

        app(\App\Services\InvoicePaymentSync::class)->syncForBooking($ticket);

        $invoice = Invoice::sole();
        $this->assertEqualsWithDelta(10000, $invoice->paid_amount, 0.01);
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01);
    }

    public function test_a_money_receipt_is_produced_for_an_invoice(): void
    {
        $this->actingAsInvoicer();
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 45000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-09-01',
        ]);

        $this->post('/invoices', $this->invoicePayload($client, [[
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Abdul Kadir',
            'quantity'            => 1,
            'unit_price'          => 45000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $response = $this->get('/invoices/' . Invoice::sole()->id . '/receipt');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_a_client_with_no_bookings_returns_an_empty_list(): void
    {
        $this->actingAsInvoicer();

        $this->getJson("/invoices/client-services/{$this->client()->id}")
            ->assertOk()
            ->assertJson(['services' => []]);
    }

    public function test_the_endpoint_is_closed_to_users_without_invoice_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson("/invoices/client-services/{$this->client()->id}")
            ->assertForbidden();
    }
}
