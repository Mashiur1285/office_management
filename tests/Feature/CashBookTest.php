<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use App\Models\User;
use App\Services\CashBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Profit is not cash. This checks the agency can see what it actually holds.
 */
class CashBookTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;
    private AirlineTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'CB1234567']);

        $this->ticket = AirlineTicket::create([
            'client_id' => $this->client->id, 'passenger_name' => 'Maisha Tasnim',
            'passport_number' => 'CB1234567', 'airline_name' => 'Biman Bangladesh',
            'flight_number' => 'BG147', 'origin' => 'DAC', 'destination' => 'DXB',
            'flight_date' => '2026-12-15', 'status' => 'confirmed',
            'total_amount' => 10000, 'cost_amount' => 7000,
            'supplier_name' => 'Biman Bangladesh', 'created_by' => $user->id,
        ]);
    }

    private function collect(float $amount, string $method = 'Cash'): void
    {
        $this->ticket->payments()->create([
            'type' => 'payment', 'amount' => $amount,
            'payment_method' => $method, 'payment_date' => '2026-09-01',
        ]);
    }

    private function paySupplier(float $amount, string $method = 'Bank'): void
    {
        $this->post('/accounting/supplier-payments', [
            'module' => 'air_ticketing', 'record_id' => $this->ticket->id,
            'amount' => $amount, 'payment_method' => $method, 'payment_date' => '2026-09-02',
        ])->assertSessionHasNoErrors();
    }

    public function test_it_nets_what_came_in_against_what_went_out(): void
    {
        $this->collect(10000);
        $this->paySupplier(7000);

        $summary = app(CashBook::class)->summary();

        $this->assertEqualsWithDelta(10000, $summary['total_in'], 0.01);
        $this->assertEqualsWithDelta(7000, $summary['total_out'], 0.01);
        $this->assertEqualsWithDelta(3000, $summary['net_position'], 0.01);
    }

    public function test_a_refund_counts_as_money_leaving(): void
    {
        $this->collect(10000);
        $this->ticket->payments()->create([
            'type' => 'refund', 'amount' => 2500,
            'payment_method' => 'Cash', 'payment_date' => '2026-09-03',
        ]);

        $summary = app(CashBook::class)->summary();

        $this->assertEqualsWithDelta(2500, $summary['refunded'], 0.01);
        $this->assertEqualsWithDelta(7500, $summary['net_position'], 0.01);
    }

    public function test_expenses_reduce_the_position_too(): void
    {
        $this->collect(10000);

        $period = AccountingPeriod::create([
            'name' => 'September 2026', 'type' => 'monthly',
            'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'status' => 'active',
        ]);

        OperatingExpense::create([
            'accounting_period_id' => $period->id, 'category' => 'administrative',
            'subcategory' => 'Office rent', 'amount' => 4000, 'paid_amount' => 4000,
        ]);

        NonOperatingEntry::create([
            'accounting_period_id' => $period->id, 'type' => 'expense',
            'category' => 'interest_expense', 'amount' => 500,
        ]);

        $summary = app(CashBook::class)->summary();

        $this->assertEqualsWithDelta(4000, $summary['operating_expenses'], 0.01);
        $this->assertEqualsWithDelta(500, $summary['non_operating_expenses'], 0.01);
        $this->assertEqualsWithDelta(5500, $summary['net_position'], 0.01);
    }

    public function test_each_payment_method_carries_its_own_balance(): void
    {
        $this->collect(6000, 'Cash');
        $this->collect(4000, 'bKash');
        $this->paySupplier(3000, 'Cash');

        $byMethod = app(CashBook::class)->byMethod()->keyBy('method');

        $this->assertEqualsWithDelta(3000, $byMethod['Cash']['balance'], 0.01, '6,000 in less 3,000 out.');
        $this->assertEqualsWithDelta(4000, $byMethod['bKash']['balance'], 0.01);
    }

    public function test_a_movement_with_no_method_is_labelled_rather_than_guessed(): void
    {
        $this->ticket->payments()->create([
            'type' => 'payment', 'amount' => 1000,
            'payment_method' => null, 'payment_date' => '2026-09-01',
        ]);

        $methods = app(CashBook::class)->byMethod()->pluck('method');

        $this->assertContains('Unspecified', $methods);
    }

    public function test_the_range_filter_only_counts_movements_inside_it(): void
    {
        $this->collect(10000);                       // 2026-09-01
        $this->paySupplier(7000);                    // 2026-09-02

        $onlyFirstDay = app(CashBook::class)->summary('2026-09-01', '2026-09-01');

        $this->assertEqualsWithDelta(10000, $onlyFirstDay['total_in'], 0.01);
        $this->assertEqualsWithDelta(0, $onlyFirstDay['paid_to_suppliers'], 0.01);
    }

    public function test_the_page_lists_every_movement(): void
    {
        $this->collect(10000);
        $this->paySupplier(7000);

        $this->get('/accounting/cash-book')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/CashBook/Index')
                ->where('summary.net_position', 3000)
                ->has('entries', 2)
                ->has('byMethod', 2));
    }
}
