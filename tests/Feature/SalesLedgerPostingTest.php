<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A sale must reach the books on its own. Revenue is recognised when the
 * invoice is raised, together with the cost of what was sold.
 */
class SalesLedgerPostingTest extends TestCase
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

    private function client(): Client
    {
        return Client::create(['name' => 'Asif', 'passport_number' => 'SL1234567']);
    }

    /** Sold for 6,000, bought from the airline for 5,000. */
    private function ticketFor(Client $client): AirlineTicket
    {
        return AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Asif',
            'passport_number' => 'SL1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 6000,
            'cost_amount'     => 5000,
            'created_by'      => auth()->id(),
        ]);
    }

    private function invoicePayload(Client $client, array $items, array $overrides = []): array
    {
        return array_merge([
            'client_id'        => $client->id,
            'service_category' => 'travel_tourism',
            'service_type'     => 'Air Ticket',
            'terms_type'       => 'default',
            'items'            => $items,
        ], $overrides);
    }

    private function ticketLine(AirlineTicket $ticket, array $overrides = []): array
    {
        return array_merge([
            'source_type'         => 'airline_ticket',
            'source_id'           => $ticket->id,
            'service_description' => 'Air Ticketing — Asif',
            'quantity'            => 1,
            'unit_price'          => 6000,
            'discount_type'       => 'percent',
        ], $overrides);
    }

    public function test_raising_an_invoice_posts_revenue_and_its_cost(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->invoicePayload($client, [$this->ticketLine($ticket)]))
            ->assertRedirect();

        $income = IncomeEntry::sole();
        $cost   = CostOfSale::sole();

        $this->assertEqualsWithDelta(6000, $income->amount, 0.01);
        $this->assertEqualsWithDelta(5000, $cost->amount, 0.01);
        $this->assertSame($client->id, $income->client_id);
        $this->assertStringContainsString(Invoice::sole()->invoice_no, $income->description);

        // The margin the agency actually made.
        $this->assertEqualsWithDelta(1000, $income->amount - $cost->amount, 0.01);
    }

    public function test_the_period_for_the_invoice_date_is_opened_on_demand(): void
    {
        $this->assertSame(0, AccountingPeriod::count());

        $client = $this->client();
        $this->post('/invoices', $this->invoicePayload($client, [$this->ticketLine($this->ticketFor($client))]))
            ->assertRedirect();

        $period = AccountingPeriod::sole();
        $this->assertSame('monthly', $period->type);
        $this->assertSame(IncomeEntry::sole()->accounting_period_id, $period->id);
    }

    public function test_re_saving_an_invoice_replaces_its_entries_instead_of_posting_twice(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->invoicePayload($client, [$this->ticketLine($ticket)]))
            ->assertRedirect();

        $invoice = Invoice::sole();

        $this->put("/invoices/{$invoice->id}", $this->invoicePayload($client, [
            $this->ticketLine($ticket, ['unit_price' => 7000]),
        ]))->assertRedirect();

        $this->assertSame(1, IncomeEntry::count(), 'A re-save is the same sale, not a second one.');
        $this->assertSame(1, CostOfSale::count());
        $this->assertEqualsWithDelta(7000, IncomeEntry::sole()->amount, 0.01);
    }

    public function test_revenue_is_recorded_net_of_vat(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        $this->post('/invoices', $this->invoicePayload($client, [
            $this->ticketLine($ticket, ['vat_rate' => 15]),
        ]))->assertRedirect();

        $invoice = Invoice::sole();
        $income  = IncomeEntry::sole();

        $this->assertEqualsWithDelta(6900, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(900, $invoice->vat_amount, 0.01);
        $this->assertEqualsWithDelta(6000, $income->amount, 0.01, 'VAT is collected for the state, not earned.');
        $this->assertEqualsWithDelta(900, $income->vat_amount, 0.01);
    }

    public function test_billing_only_part_of_a_booking_carries_only_that_share_of_the_cost(): void
    {
        $client = $this->client();
        $ticket = $this->ticketFor($client);

        // Half the booking is billed, so half its cost belongs to this invoice.
        $this->post('/invoices', $this->invoicePayload($client, [
            $this->ticketLine($ticket, ['unit_price' => 3000]),
        ]))->assertRedirect();

        $this->assertEqualsWithDelta(3000, IncomeEntry::sole()->amount, 0.01);
        $this->assertEqualsWithDelta(2500, CostOfSale::sole()->amount, 0.01);
    }

    public function test_a_manual_invoice_posts_revenue_but_no_cost(): void
    {
        $client = $this->client();

        $this->post('/invoices', $this->invoicePayload($client, [[
            'service_description' => 'Consultancy',
            'quantity'            => 1,
            'unit_price'          => 2000,
            'discount_type'       => 'percent',
        ]]))->assertRedirect();

        $this->assertEqualsWithDelta(2000, IncomeEntry::sole()->amount, 0.01);
        $this->assertSame(0, CostOfSale::count(), 'Nothing was bought from a supplier.');
    }
}
