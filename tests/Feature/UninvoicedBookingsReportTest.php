<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A booking nobody invoiced is revenue the accounts cannot see, so it has to
 * be findable.
 */
class UninvoicedBookingsReportTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'invoice.add', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'UB1234567']);
    }

    private function ticket(array $overrides = []): AirlineTicket
    {
        return AirlineTicket::create(array_merge([
            'client_id'       => $this->client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'UB1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-12-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'cost_amount'     => 7000,
            'created_by'      => auth()->id(),
        ], $overrides));
    }

    private function invoice(AirlineTicket $ticket): void
    {
        $this->post('/invoices', [
            'client_id'        => $this->client->id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => [[
                'source_type'         => 'airline_ticket',
                'source_id'           => $ticket->id,
                'service_description' => 'Air Ticketing',
                'quantity'            => 1,
                'unit_price'          => 10000,
                'discount_type'       => 'percent',
            ]],
        ])->assertRedirect();
    }

    public function test_a_booking_with_no_invoice_is_listed_with_the_margin_at_stake(): void
    {
        $this->ticket();

        $this->get('/reports/uninvoiced-bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Reports/UninvoicedBookings/Index')
                ->has('bookings', 1)
                ->where('bookings.0.module_label', 'Air Ticketing')
                ->where('bookings.0.total_amount', 10000)
                ->where('bookings.0.cost_amount', 7000)
                ->where('bookings.0.margin_amount', 3000)
                ->where('summary.count', 1)
                ->where('summary.value', 10000));
    }

    public function test_invoicing_a_booking_takes_it_off_the_list(): void
    {
        $ticket = $this->ticket();

        $this->get('/reports/uninvoiced-bookings')->assertInertia(fn ($page) => $page->has('bookings', 1));

        $this->invoice($ticket);

        $this->get('/reports/uninvoiced-bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('bookings', 0)
                ->where('summary.value', 0));
    }

    public function test_cancelled_and_zero_value_bookings_are_not_chased(): void
    {
        $this->ticket(['status' => 'cancelled']);
        $this->ticket(['total_amount' => 0, 'passport_number' => 'UB7654321']);

        $this->get('/reports/uninvoiced-bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings', 0));
    }

    public function test_it_spans_every_service_module(): void
    {
        $this->ticket();

        VisaApplication::create([
            'client_id' => $this->client->id, 'applicant_name' => 'Maisha Tasnim',
            'passport_number' => 'UB1234567', 'no_of_applicants' => 1,
            'destination_country' => 'Thailand', 'visa_type' => 'tourist', 'entry_type' => 'single',
            'processing_type' => 'normal', 'application_date' => '2026-08-01', 'status' => 'submitted',
            'contact_type' => 'self', 'currency' => 'BDT', 'exchange_rate' => 1,
            'selling_price' => 8000, 'purchase_price' => 5000, 'created_by' => auth()->id(),
        ]);

        $this->get('/reports/uninvoiced-bookings')
            ->assertOk()
            ->assertInertia(function ($page) {
                $labels = collect($page->toArray()['props']['bookings'])->pluck('module_label');

                $this->assertContains('Air Ticketing', $labels);
                $this->assertContains('Visa Processing', $labels);
                $this->assertEqualsWithDelta(18000, $page->toArray()['props']['summary']['value'], 0.01);
            });
    }

    public function test_it_can_be_narrowed_to_one_service(): void
    {
        $this->ticket();

        $this->get('/reports/uninvoiced-bookings?module=visa_processing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings', 0));

        $this->get('/reports/uninvoiced-bookings?module=air_ticketing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings', 1));
    }
}
