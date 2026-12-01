<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The client payments page shares its account definitions with invoicing, so
 * it is covered here to keep that shared code honest.
 */
class ClientPaymentsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('accounting.view', 'web'));
        $this->actingAs($user);
    }

    public function test_it_summarises_a_client_across_every_account(): void
    {
        $client = Client::create(['name' => 'Abdul Kadir', 'passport_number' => 'CP1234567']);

        $ticket = AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'CP1234567',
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
            'amount'         => 15000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-10',
        ]));

        $this->get("/accounting/client-payments?client_id={$client->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/ClientPayments/Index')
                ->where('selectedClient.name', 'Abdul Kadir')
                ->where('selectedClient.ticket_count', 1)
                ->where('selectedClient.combined_paid', 15000)
                ->where('selectedClient.combined_due', 30000));
    }

    public function test_a_passenger_on_someone_elses_booking_is_not_offered_as_a_payer(): void
    {
        $payer = Client::create(['name' => 'Asif', 'passport_number' => 'PY1111111']);

        // Raihan travels on Asif's PNR: a traveller profile, but nothing is
        // owed in his name, so he is not somewhere money can be collected.
        Client::create(['name' => 'Raihan', 'passport_number' => 'PY2222222', 'source' => 'air_ticket']);

        AirlineTicket::create([
            'client_id'             => $payer->id,
            'passenger_name'        => 'Asif',
            'passport_number'       => 'PY1111111',
            'additional_passengers' => [['passenger_name' => 'Raihan', 'passport_number' => 'PY2222222', 'client_id' => 2]],
            'airline_name'          => 'Biman Bangladesh',
            'flight_number'         => 'BG147',
            'origin'                => 'DAC',
            'destination'           => 'DXB',
            'flight_date'           => '2026-09-15',
            'status'                => 'confirmed',
            'total_amount'          => 6000,
            'created_by'            => auth()->id(),
        ]);

        $this->get('/accounting/client-payments')
            ->assertOk()
            ->assertInertia(function ($page) {
                $names = collect($page->toArray()['props']['clients'])->pluck('name');

                $this->assertContains('Asif', $names, 'The booking holder is a payer.');
                $this->assertNotContains('Raihan', $names, 'A passenger on another person\'s booking is not a payer.');
            });

        // Both remain in the client directory — only the payer list is narrowed.
        $this->assertSame(2, Client::count());
    }

    public function test_a_client_becomes_a_payer_once_something_is_billed_to_them(): void
    {
        $client = Client::create(['name' => 'Raihan', 'passport_number' => 'PY2222222', 'source' => 'air_ticket']);

        $this->get('/accounting/client-payments')->assertOk()->assertInertia(
            fn ($page) => $this->assertNotContains(
                'Raihan',
                collect($page->toArray()['props']['clients'])->pluck('name')
            )
        );

        Invoice::create([
            'invoice_no'   => 'INV-2026-0009',
            'invoice_year' => 2026,
            'sequence'     => 9,
            'invoice_date' => '2026-08-30',
            'client_id'    => $client->id,
            'client_name'  => 'Raihan',
            'service_category' => 'travel_tourism',
            'service_type' => 'Consultancy',
            'terms_type'   => 'default',
            'total_amount' => 1000,
            'due_amount'   => 1000,
            'created_by'   => auth()->id(),
        ]);

        $this->get('/accounting/client-payments')->assertOk()->assertInertia(
            fn ($page) => $this->assertContains(
                'Raihan',
                collect($page->toArray()['props']['clients'])->pluck('name'),
                'Raising an invoice in someone\'s name makes them a payer.'
            )
        );
    }

    public function test_it_shows_what_the_bookings_cost_and_what_is_left_over(): void
    {
        $client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'CS1234567']);

        AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'CS1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'cost_amount'     => 6000,
            'created_by'      => auth()->id(),
        ]);

        $this->get("/accounting/client-payments?client_id={$client->id}")
            ->assertOk()
            ->assertInertia(function ($page) {
                $props = $page->toArray()['props'];

                $account = collect($props['selectedClient']['accounts'])
                    ->firstWhere('category_key', 'air_ticketing');

                $this->assertEqualsWithDelta(6000, $account['cost_amount'], 0.01);
                $this->assertEqualsWithDelta(4000, $account['margin_amount'], 0.01);

                $category = collect($props['selectedClient']['categories'])->firstWhere('key', 'air_ticketing');
                $this->assertEqualsWithDelta(6000, $category['cost_amount'], 0.01);
                $this->assertEqualsWithDelta(4000, $category['margin_amount'], 0.01);

                $this->assertEqualsWithDelta(6000, $props['selectedClient']['combined_cost'], 0.01);
                $this->assertEqualsWithDelta(4000, $props['selectedClient']['combined_margin'], 0.01);
            });
    }

    public function test_a_discount_narrows_the_margin_it_reports(): void
    {
        $user = User::first();
        foreach (['invoice.add', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'CS7654321']);

        $ticket = AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'CS7654321',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'cost_amount'     => 6000,
            'created_by'      => auth()->id(),
        ]);

        $this->post('/invoices', [
            'client_id'        => $client->id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => [[
                'source_type'         => 'airline_ticket',
                'source_id'           => $ticket->id,
                'service_description' => 'Air Ticketing',
                'quantity'            => 1,
                'unit_price'          => 10000,
                'discount_type'       => 'amount',
                'discount_value'      => 100,
            ]],
        ])->assertRedirect();

        $this->get("/accounting/client-payments?client_id={$client->id}")
            ->assertOk()
            ->assertInertia(function ($page) {
                $account = collect($page->toArray()['props']['selectedClient']['accounts'])
                    ->firstWhere('category_key', 'air_ticketing');

                // Billed 9,900 against a 6,000 cost — the discount comes out of margin.
                $this->assertEqualsWithDelta(3900, $account['margin_amount'], 0.01);
            });
    }

    public function test_the_page_loads_without_a_client_selected(): void
    {
        $this->get('/accounting/client-payments')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('selectedClient', null));
    }
}
