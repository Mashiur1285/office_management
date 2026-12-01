<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * After taking money the operator should be told what was taken and what is
 * left, without having to look the account up again.
 */
class PaymentFeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'accounting.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    private function ticket(): AirlineTicket
    {
        $client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'PF1234567']);

        return AirlineTicket::create([
            'client_id'       => $client->id,
            'passenger_name'  => 'Maisha Tasnim',
            'passport_number' => 'PF1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
            'total_amount'    => 10000,
            'created_by'      => auth()->id(),
        ]);
    }

    private function pay(AirlineTicket $ticket, float $amount)
    {
        return $this->post('/airline-tickets/payments', [
            'airline_ticket_id' => $ticket->id,
            'total_amount'      => 10000,
            'cost_amount'       => 8000,
            'amount'            => $amount,
            'payment_method'    => 'Cash',
            'payment_date'      => '2026-09-01',
        ]);
    }

    public function test_a_part_payment_reports_what_is_still_owed(): void
    {
        $ticket = $this->ticket();

        $this->pay($ticket, 7000)
            ->assertSessionHas('success', function (string $message) {
                $this->assertStringContainsString('7,000.00 received', $message);
                $this->assertStringContainsString('Maisha Tasnim', $message);
                $this->assertStringContainsString('3,000.00 still due', $message);

                return true;
            });
    }

    public function test_a_final_payment_reports_the_account_as_settled(): void
    {
        $ticket = $this->ticket();

        $this->pay($ticket, 7000);
        $this->pay($ticket->refresh(), 3000)
            ->assertSessionHas('success', function (string $message) {
                $this->assertStringContainsString('3,000.00 received', $message);
                $this->assertStringContainsString('fully paid', $message);

                return true;
            });
    }

    public function test_the_central_payment_screen_reports_the_same_way(): void
    {
        $ticket = $this->ticket();

        $this->post('/accounting/client-payments', [
            'client_id'      => $ticket->client_id,
            'target_type'    => 'air_ticket',
            'target_key'     => 'air_ticketing',
            'target_id'      => $ticket->id,
            'amount'         => 4000,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-09-01',
        ])->assertSessionHas('success', function (string $message) {
            $this->assertStringContainsString('4,000.00 received from Maisha Tasnim', $message);
            $this->assertStringContainsString('6,000.00 still due', $message);

            return true;
        });
    }

    public function test_a_rejected_payment_leaves_no_success_message(): void
    {
        $ticket = $this->ticket();

        // More than is owed.
        $this->pay($ticket, 20000)
            ->assertSessionHasErrors('amount')
            ->assertSessionMissing('success');
    }
}
