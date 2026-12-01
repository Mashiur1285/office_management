<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\SupplierLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Accounts payable: the agency owes its suppliers, and must be able to see and
 * settle that as precisely as it tracks what clients owe it.
 */
class SupplierPayableTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'accounting.delete'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'SP1234567']);
    }

    private function ticket(array $overrides = []): AirlineTicket
    {
        return AirlineTicket::create(array_merge([
            'client_id'       => $this->client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'SP1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-12-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'cost_amount'     => 7000,
            'supplier_name'   => 'Biman Bangladesh',
            'created_by'      => auth()->id(),
        ], $overrides));
    }

    private function pay(AirlineTicket $ticket, float $amount)
    {
        return $this->post('/accounting/supplier-payments', [
            'module'         => 'air_ticketing',
            'record_id'      => $ticket->id,
            'amount'         => $amount,
            'payment_method' => 'Bank',
            'payment_date'   => '2026-09-01',
            'reference'      => 'CHQ-101',
        ]);
    }

    public function test_a_bookings_cost_starts_as_money_owed_to_the_supplier(): void
    {
        $ticket = $this->ticket();

        $balance = app(SupplierLedger::class)->balanceFor($ticket);

        $this->assertEqualsWithDelta(7000, $balance['cost'], 0.01);
        $this->assertEqualsWithDelta(0, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(7000, $balance['payable'], 0.01);
    }

    public function test_paying_the_supplier_reduces_what_is_owed(): void
    {
        $ticket = $this->ticket();

        $this->pay($ticket, 3000)->assertSessionHas('success', function (string $message) {
            $this->assertStringContainsString('3,000.00 paid to Biman Bangladesh', $message);
            $this->assertStringContainsString('4,000.00 still owed', $message);

            return true;
        });

        $this->assertEqualsWithDelta(4000, app(SupplierLedger::class)->balanceFor($ticket->refresh())['payable'], 0.01);
    }

    public function test_settling_in_full_marks_the_booking_paid(): void
    {
        $hotel = HotelBooking::create([
            'client_id' => $this->client->id, 'guest_name' => 'Maisha Tasnim', 'passport_number' => 'SP1234567',
            'adults' => 2, 'hotel_name' => 'Ambassador', 'booking_source' => 'agent', 'booking_type' => 'tourism',
            'check_in' => '2026-09-01', 'check_out' => '2026-09-03', 'no_of_rooms' => 1, 'meal_plan' => 'BB',
            'cost_per_night' => 2000, 'rate_per_night' => 3000, 'status' => 'confirmed',
            'supplier_name' => 'Ambassador Hotel', 'contact_type' => 'self', 'currency' => 'BDT',
            'exchange_rate' => 1, 'created_by' => auth()->id(),
        ]);

        $owed = app(SupplierLedger::class)->balanceFor($hotel)['payable'];
        $this->assertGreaterThan(0, $owed);

        $this->post('/accounting/supplier-payments', [
            'module' => 'hotel_booking', 'record_id' => $hotel->id, 'amount' => $owed,
            'payment_method' => 'Cash', 'payment_date' => '2026-09-01',
        ])->assertSessionHas('success', fn (string $m) => str_contains($m, 'fully settled'));

        $hotel->refresh();
        $this->assertTrue((bool) $hotel->paid_to_supplier, "The booking's own flag follows the payments.");
        $this->assertEqualsWithDelta(0, app(SupplierLedger::class)->balanceFor($hotel)['payable'], 0.01);
    }

    public function test_more_cannot_be_paid_than_is_owed(): void
    {
        $ticket = $this->ticket();

        $this->pay($ticket, 9000)->assertSessionHasErrors('amount');
        $this->assertSame(0, SupplierPayment::count());
    }

    public function test_a_settled_booking_refuses_further_payment(): void
    {
        $ticket = $this->ticket();
        $this->pay($ticket, 7000)->assertSessionHasNoErrors();

        $this->pay($ticket, 100)->assertSessionHasErrors('amount');
        $this->assertSame(1, SupplierPayment::count());
    }

    public function test_the_page_reports_the_payable_position(): void
    {
        $this->ticket();
        $this->ticket(['passport_number' => 'SP7654321', 'cost_amount' => 3000, 'supplier_name' => 'Novoair']);

        $this->get('/accounting/supplier-payments')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Accounting/SupplierPayments/Index')
                ->where('summary.total_cost', 10000)
                ->where('summary.total_payable', 10000)
                ->where('summary.open_count', 2)
                ->has('bookings', 2)
                ->has('suppliers', 2));
    }

    public function test_settled_bookings_are_hidden_unless_asked_for(): void
    {
        $ticket = $this->ticket();
        $this->pay($ticket, 7000);

        $this->get('/accounting/supplier-payments')
            ->assertInertia(fn ($page) => $page->has('bookings', 0)->where('summary.total_payable', 0));

        $this->get('/accounting/supplier-payments?show_settled=1')
            ->assertInertia(fn ($page) => $page->has('bookings', 1));
    }

    public function test_a_booking_bought_from_nobody_is_grouped_as_unassigned(): void
    {
        $this->ticket(['supplier_name' => null]);

        $this->get('/accounting/supplier-payments')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('suppliers.0.supplier_name', 'Unassigned supplier'));
    }

    public function test_deleting_a_payment_puts_the_debt_back(): void
    {
        $ticket = $this->ticket();
        $this->pay($ticket, 7000);

        $this->assertEqualsWithDelta(0, app(SupplierLedger::class)->balanceFor($ticket->refresh())['payable'], 0.01);

        $this->delete('/accounting/supplier-payments/' . SupplierPayment::sole()->id)->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(7000, app(SupplierLedger::class)->balanceFor($ticket->refresh())['payable'], 0.01);
    }

    public function test_a_cancelled_booking_is_not_chased_for_payment(): void
    {
        $this->ticket(['status' => 'cancelled']);

        $this->get('/accounting/supplier-payments')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('bookings', 0)->where('summary.total_payable', 0));
    }
}
