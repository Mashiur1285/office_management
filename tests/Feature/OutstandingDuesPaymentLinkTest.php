<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The outstanding-dues report is where collection starts, so each row links
 * straight to the payment screen with the right account already chosen.
 */
class OutstandingDuesPaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'invoice.add', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    private function clientWithDue(): array
    {
        $client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'OD1234567']);

        $ticket = AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'OD1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'created_by'      => auth()->id(),
        ]);

        $ticket->payments()->create([
            'type'           => 'payment',
            'amount'         => 7000,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-30',
        ]);

        return [$client, $ticket->refresh()];
    }

    public function test_every_due_row_offers_a_link_to_collect_payment(): void
    {
        [$client, $ticket] = $this->clientWithDue();

        $this->get('/reports/outstanding-dues')
            ->assertOk()
            ->assertInertia(function ($page) use ($client, $ticket) {
                $props = $page->toArray()['props'];

                $account = collect($props['due_accounts'])->firstWhere('record_id', $ticket->id);
                $this->assertNotNull($account);
                $this->assertStringContainsString("client_id={$client->id}", $account['payment_url']);
                $this->assertStringContainsString('target_key=air_ticketing', $account['payment_url']);
                $this->assertStringContainsString("target_id={$ticket->id}", $account['payment_url']);

                $rollup = collect($props['due_clients'])->firstWhere('client_id', $client->id);
                $this->assertSame("/accounting/client-payments?client_id={$client->id}", $rollup['payment_url']);
            });
    }

    public function test_the_report_quotes_the_invoiced_due_not_the_raw_fare(): void
    {
        [$client, $ticket] = $this->clientWithDue();

        $this->post('/invoices', [
            'client_id'        => $client->id,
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
                'discount_value'      => 100,
            ]],
        ])->assertRedirect();

        $this->get('/reports/outstanding-dues')
            ->assertOk()
            ->assertInertia(function ($page) use ($ticket) {
                $account = collect($page->toArray()['props']['due_accounts'])->firstWhere('record_id', $ticket->id);

                // 9,900 invoiced less 7,000 collected — the same figure the
                // payment screen will ask for.
                $this->assertEqualsWithDelta(9900, $account['total_amount'], 0.01);
                $this->assertEqualsWithDelta(2900, $account['due_amount'], 0.01);
            });
    }

    public function test_following_the_link_preselects_that_account(): void
    {
        [$client, $ticket] = $this->clientWithDue();

        $this->get("/accounting/client-payments?client_id={$client->id}&target_key=air_ticketing&target_id={$ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('preselectedTarget.key', 'air_ticketing')
                ->where('preselectedTarget.id', $ticket->id));
    }

    public function test_the_payments_page_quotes_the_discounted_due_everywhere(): void
    {
        [$client, $ticket] = $this->clientWithDue();

        $this->post('/invoices', [
            'client_id'        => $client->id,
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
                'discount_value'      => 100,
            ]],
        ])->assertRedirect();

        $this->get("/accounting/client-payments?client_id={$client->id}")
            ->assertOk()
            ->assertInertia(function ($page) use ($ticket) {
                $props = $page->toArray()['props'];

                $account = collect($props['selectedClient']['accounts'])->firstWhere('id', $ticket->id);

                // The dropdown, the summary card and the validation must all
                // quote 9,900 − 7,000, never the undiscounted 3,000.
                $this->assertEqualsWithDelta(9900, $account['total_amount'], 0.01);
                $this->assertEqualsWithDelta(2900, $account['due_amount'], 0.01);
                $this->assertEqualsWithDelta(100, $account['discount_amount'], 0.01);

                $this->assertEqualsWithDelta(2900, $props['selectedClient']['combined_due'], 0.01);

                $category = collect($props['selectedClient']['categories'])->firstWhere('key', 'air_ticketing');
                $this->assertEqualsWithDelta(2900, $category['due_amount'], 0.01);
            });
    }

    public function test_collecting_the_undiscounted_amount_here_is_refused(): void
    {
        [$client, $ticket] = $this->clientWithDue();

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

        $this->post('/accounting/client-payments', [
            'client_id'      => $client->id,
            'target_type'    => 'air_ticket',
            'target_key'     => 'air_ticketing',
            'target_id'      => $ticket->id,
            'amount'         => 3000,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-09-01',
        ])->assertSessionHasErrors('amount');
    }

    public function test_the_payments_page_has_no_preselection_when_opened_directly(): void
    {
        [$client] = $this->clientWithDue();

        $this->get("/accounting/client-payments?client_id={$client->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('preselectedTarget', null));
    }
}
