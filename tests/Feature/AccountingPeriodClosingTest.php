<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A closed month is final. Without that, a report signed off in September
 * could quietly change in October.
 */
class AccountingPeriodClosingTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'accounting.update', 'accounting.delete', 'invoice.add', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'PC1234567']);
    }

    private function period(string $status = 'active'): AccountingPeriod
    {
        return AccountingPeriod::create([
            'name'       => 'September 2026',
            'type'       => 'monthly',
            'start_date' => '2026-09-01',
            'end_date'   => '2026-09-30',
            'status'     => $status,
        ]);
    }

    private function incomePayload(AccountingPeriod $period): array
    {
        return [
            'accounting_period_id' => $period->id,
            'client_id'            => $this->client->id,
            'category'             => 'travel_tourism',
            'subcategory'          => 'Air Ticket',
            'amount'               => 5000,
        ];
    }

    public function test_an_open_period_accepts_entries(): void
    {
        $period = $this->period();

        $this->post('/accounting/income', $this->incomePayload($period))->assertSessionHasNoErrors();

        $this->assertSame(1, IncomeEntry::count());
    }

    public function test_a_closed_period_refuses_new_entries(): void
    {
        $period = $this->period('closed');

        $this->post('/accounting/income', $this->incomePayload($period))
            ->assertSessionHasErrors('accounting_period_id');

        $this->assertSame(0, IncomeEntry::count());
    }

    public function test_a_closed_period_refuses_edits_and_deletions(): void
    {
        $period = $this->period();
        $this->post('/accounting/income', $this->incomePayload($period))->assertSessionHasNoErrors();
        $entry = IncomeEntry::sole();

        $period->forceFill(['status' => 'closed'])->save();

        $this->put("/accounting/income/{$entry->id}", $this->incomePayload($period) + ['amount' => 9999])
            ->assertSessionHasErrors('accounting_period_id');

        $this->delete("/accounting/income/{$entry->id}")
            ->assertSessionHasErrors('accounting_period_id');

        $this->assertSame(1, IncomeEntry::count());
        $this->assertEqualsWithDelta(5000, $entry->refresh()->amount, 0.01);
    }

    public function test_an_invoice_cannot_post_into_a_closed_month(): void
    {
        $this->period('closed');

        $ticket = AirlineTicket::create([
            'client_id' => $this->client->id, 'passenger_name' => 'Maisha Tasnim',
            'passport_number' => 'PC1234567', 'airline_name' => 'Biman', 'flight_number' => 'BG1',
            'origin' => 'DAC', 'destination' => 'DXB', 'flight_date' => '2026-12-15',
            'status' => 'confirmed', 'total_amount' => 5000, 'created_by' => auth()->id(),
        ]);

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'invoice_date' => '2026-09-15',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 5000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasErrors('invoice_date');

        $this->assertSame(0, Invoice::count(), 'The whole sale rolls back, not just the ledger half.');
    }

    public function test_the_refusal_says_which_period_and_what_to_do(): void
    {
        $this->period('closed');

        $ticket = AirlineTicket::create([
            'client_id' => $this->client->id, 'passenger_name' => 'Maisha Tasnim',
            'passport_number' => 'PC1234567', 'airline_name' => 'Biman', 'flight_number' => 'BG1',
            'origin' => 'DAC', 'destination' => 'DXB', 'flight_date' => '2026-12-15',
            'status' => 'confirmed', 'total_amount' => 5000, 'created_by' => auth()->id(),
        ]);

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'invoice_date' => '2026-09-15',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 5000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHas('errors', function ($errors) {
            $message = $errors->first('invoice_date');

            // The operator must be told which month is shut and how to proceed,
            // because this error hangs on a field the form never shows.
            $this->assertStringContainsString('September 2026', $message);
            $this->assertStringContainsString('closed', $message);
            $this->assertStringContainsString('Reopen', $message);

            return true;
        });
    }

    public function test_a_period_can_be_closed_from_the_page(): void
    {
        $period = $this->period();

        $this->get('/accounting/periods')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/Periods/Index')
                ->where('periods.0.is_closed', false));

        $this->post("/accounting/periods/{$period->id}/close")
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'is closed'));

        $this->assertTrue($period->refresh()->isClosed());
    }

    public function test_reopening_demands_a_reason(): void
    {
        $period = $this->period('closed');

        $this->post("/accounting/periods/{$period->id}/reopen")
            ->assertSessionHasErrors('reason');

        $this->assertTrue($period->refresh()->isClosed());

        $this->post("/accounting/periods/{$period->id}/reopen", ['reason' => 'Supplier invoice arrived late'])
            ->assertSessionHasNoErrors();

        $this->assertFalse($period->refresh()->isClosed());
    }

    public function test_entries_flow_again_once_a_period_is_reopened(): void
    {
        $period = $this->period('closed');

        $this->post('/accounting/income', $this->incomePayload($period))->assertSessionHasErrors();

        $this->post("/accounting/periods/{$period->id}/reopen", ['reason' => 'Late correction']);

        $this->post('/accounting/income', $this->incomePayload($period))->assertSessionHasNoErrors();
        $this->assertSame(1, IncomeEntry::count());
    }

    public function test_the_page_reports_each_periods_own_figures(): void
    {
        $period = $this->period();
        $this->post('/accounting/income', $this->incomePayload($period));

        $this->get('/accounting/periods')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('periods.0.name', 'September 2026')
                ->where('periods.0.total_income', 5000)
                ->where('periods.0.entry_count', 1));
    }
}
