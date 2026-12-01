<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Accounting software classifies each line, not the invoice: one bill can sell
 * a ticket and a visa, and the books must be able to tell which earned what.
 */
class InvoiceIncomeHeadPerLineTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.view', 'invoice.update', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Abdul Kadir', 'passport_number' => 'IH1234567']);
    }

    private function ticket(): AirlineTicket
    {
        return AirlineTicket::create([
            'client_id' => $this->client->id, 'passenger_name' => 'Abdul Kadir', 'passport_number' => 'IH1234567',
            'airline_name' => 'Biman', 'flight_number' => 'BG147', 'origin' => 'DAC', 'destination' => 'DXB',
            'flight_date' => '2026-12-15', 'status' => 'confirmed', 'created_by' => auth()->id(),
            'total_amount' => 45000, 'cost_amount' => 40000,
        ]);
    }

    private function visa(): VisaApplication
    {
        return VisaApplication::create([
            'client_id' => $this->client->id, 'applicant_name' => 'Abdul Kadir', 'passport_number' => 'IH1234567',
            'destination_country' => 'Thailand', 'application_date' => '2026-09-01', 'status' => 'submitted',
            'selling_price' => 8000, 'purchase_price' => 6000, 'contact_type' => 'self',
            'currency' => 'BDT', 'exchange_rate' => 1, 'created_by' => auth()->id(),
        ]);
    }

    private function invoice(array $items)
    {
        return $this->post('/invoices', [
            'client_id' => $this->client->id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket Service Charge', 'terms_type' => 'default',
            'items' => $items,
        ]);
    }

    /** @return array<string, mixed> */
    private function bookingLine(string $type, int $id, string $description): array
    {
        return [
            'source_type' => $type, 'source_id' => $id, 'service_description' => $description,
            'quantity' => 1, 'unit_price' => '', 'discount_type' => 'percent',
        ];
    }

    public function test_each_booking_line_earns_under_its_own_head(): void
    {
        $ticket = $this->ticket();
        $visa   = $this->visa();

        $this->invoice([
            $this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing'),
            $this->bookingLine('visa_application', $visa->id, 'Visa Processing'),
        ])->assertSessionHasNoErrors();

        $heads = IncomeEntry::pluck('amount', 'subcategory');

        $this->assertCount(2, $heads, 'A ticket and a visa are two kinds of income.');
        $this->assertEqualsWithDelta(45000, (float) $heads['Air Ticket Service Charge'], 0.01);
        $this->assertEqualsWithDelta(8000, (float) $heads['Visa Processing Fee'], 0.01);
    }

    /** Gross profit is only readable per service if cost follows its sale. */
    public function test_the_cost_of_each_sale_sits_under_the_same_head(): void
    {
        $ticket = $this->ticket();
        $visa   = $this->visa();

        $this->invoice([
            $this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing'),
            $this->bookingLine('visa_application', $visa->id, 'Visa Processing'),
        ])->assertSessionHasNoErrors();

        $costs = CostOfSale::pluck('amount', 'subcategory');

        $this->assertEqualsWithDelta(40000, (float) $costs['Air Ticket Service Charge'], 0.01);
        $this->assertEqualsWithDelta(6000, (float) $costs['Visa Processing Fee'], 0.01);
    }

    /** A head chosen by hand wins over the module's default. */
    public function test_a_head_named_on_the_line_is_the_one_used(): void
    {
        $ticket = $this->ticket();

        $this->invoice([
            array_merge(
                $this->bookingLine('airline_ticket', $ticket->id, 'Ticket reissue'),
                ['subcategory' => 'Re-issue & Cancellation Charge'],
            ),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Re-issue & Cancellation Charge', IncomeEntry::sole()->subcategory);
    }

    /**
     * A head belongs to a service of its own, so a manpower fee billed on a
     * travel invoice is still manpower income.
     */
    public function test_the_entry_follows_the_heads_own_service_not_the_invoices(): void
    {
        Subcategory::create([
            'type' => 'income', 'category' => 'manpower_exporting',
            'name' => 'Recruitment Service Fee', 'vat_rate' => 15,
        ]);

        $this->invoice([[
            'service_description' => 'Recruitment service', 'subcategory' => 'Recruitment Service Fee',
            'quantity' => 1, 'unit_price' => 5000, 'discount_type' => 'percent',
        ]])->assertSessionHasNoErrors();

        $entry = IncomeEntry::sole();
        $this->assertSame('Recruitment Service Fee', $entry->subcategory);
        $this->assertSame('manpower_exporting', $entry->category);
    }

    /** Transport had no head of its own until now. */
    public function test_transport_has_a_head_to_earn_under(): void
    {
        $this->assertTrue(
            Subcategory::where('type', 'income')->where('name', 'Transport Service Charge')->exists(),
            'Transport sales need somewhere truthful to land.'
        );
    }

    public function test_the_head_is_kept_on_the_line_itself(): void
    {
        $ticket = $this->ticket();

        $this->invoice([$this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing')])
            ->assertSessionHasNoErrors();

        $this->assertSame('Air Ticket Service Charge', Invoice::sole()->items->first()->subcategory);
    }

    /** The form is told which head each bookable row belongs under. */
    /**
     * The invoice no longer names one head, so its label is read off the lines
     * — a bill covering three services must not claim to be one.
     */
    public function test_the_invoice_label_is_written_from_its_lines(): void
    {
        $ticket = $this->ticket();
        $visa   = $this->visa();

        $this->invoice([$this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing')])
            ->assertSessionHasNoErrors();

        $this->assertSame('Air Ticket Service Charge', Invoice::sole()->service_type);

        Invoice::query()->delete();

        $this->invoice([
            $this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing'),
            $this->bookingLine('visa_application', $visa->id, 'Visa Processing'),
        ])->assertSessionHasNoErrors();

        $this->assertSame('Air Ticket Service Charge + 1 more', Invoice::sole()->service_type);
    }

    /** The business is read off the lines, not chosen on the invoice. */
    public function test_the_business_follows_the_heads_the_lines_earn_under(): void
    {
        Subcategory::create([
            'type' => 'income', 'category' => 'student_package',
            'name' => 'Student File Opening Fee', 'vat_rate' => 15,
        ]);

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'terms_type' => 'default',
            'items' => [[
                'service_description' => 'File opening', 'subcategory' => 'Student File Opening Fee',
                'quantity' => 1, 'unit_price' => 5000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('student_package', Invoice::sole()->service_category, 'Nobody had to say so on the form.');
    }

    /** Nothing on the invoice needs a head any more. */
    public function test_an_invoice_saves_without_naming_a_service_or_head_of_its_own(): void
    {
        $ticket = $this->ticket();

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'terms_type' => 'default',
            'items' => [$this->bookingLine('airline_ticket', $ticket->id, 'Air Ticketing')],
        ])->assertSessionHasNoErrors();

        $this->assertSame('travel_tourism', Invoice::sole()->service_category);

        $this->assertSame('Air Ticket Service Charge', Invoice::sole()->service_type);
    }

    public function test_the_invoice_form_is_offered_a_head_for_every_booking(): void
    {
        $this->ticket();
        $this->visa();

        $services = $this->getJson("/invoices/client-services/{$this->client->id}")
            ->assertOk()
            ->json('services');

        $heads = array_column($services, 'income_head', 'category_label');

        $this->assertSame('Air Ticket Service Charge', $heads['Air Ticketing']);
        $this->assertSame('Visa Processing Fee', $heads['Visa Processing']);
    }
}
