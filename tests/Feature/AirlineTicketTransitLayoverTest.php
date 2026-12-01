<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A transit stop now records when the plane lands and when it leaves again,
 * and the wait between the two is worked out rather than typed.
 */
class AirlineTicketTransitLayoverTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->user = User::factory()->create();
        foreach (['airline_ticket.add', 'airline_ticket.view', 'airline_ticket.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    private function ticketWith(array $transit): AirlineTicket
    {
        return AirlineTicket::create([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'TL1234567',
            'airline_name' => 'Qatar Airways', 'flight_number' => 'QR634',
            'origin' => 'DAC', 'destination' => 'LHR', 'flight_date' => '2026-12-15',
            'status' => 'confirmed', 'has_transit' => true, 'transits' => [$transit],
            'created_by' => $this->user->id,
        ]);
    }

    public function test_the_layover_is_the_wait_between_landing_and_taking_off_again(): void
    {
        $ticket = $this->ticketWith([
            'at' => 'DOH - Hamad International Airport',
            'arrival_date' => '2026-12-15', 'arrival_time' => '13:00',
            'departure_date' => '2026-12-15', 'departure_time' => '18:30',
        ]);

        $this->assertSame('5h 30m', $ticket->refresh()->transits[0]['layover']);
        $this->assertSame(330, $ticket->transits[0]['layover_minutes']);
    }

    public function test_a_stop_running_past_midnight_is_counted_as_one_wait(): void
    {
        $ticket = $this->ticketWith([
            'at' => 'DXB', 'arrival_date' => '2026-12-15', 'arrival_time' => '22:00',
            'departure_date' => '2026-12-16', 'departure_time' => '06:15',
        ]);

        $this->assertSame('8h 15m', $ticket->refresh()->transits[0]['layover']);
    }

    /** Over a day at the airport reads better in days than in 26 hours. */
    public function test_a_long_stop_is_told_in_days(): void
    {
        $ticket = $this->ticketWith([
            'at' => 'IST', 'arrival_date' => '2026-12-15', 'arrival_time' => '10:00',
            'departure_date' => '2026-12-16', 'departure_time' => '12:45',
        ]);

        $this->assertSame('1d 2h 45m', $ticket->refresh()->transits[0]['layover']);
    }

    /** Operators often leave the departure day blank on an overnight stop. */
    public function test_a_missing_departure_day_rolls_over_to_the_next_morning(): void
    {
        $ticket = $this->ticketWith([
            'at' => 'DOH', 'arrival_date' => '2026-12-15', 'arrival_time' => '23:30',
            'departure_time' => '02:00',
        ]);

        $this->assertSame('2h 30m', $ticket->refresh()->transits[0]['layover']);
    }

    public function test_a_half_filled_stop_simply_has_no_layover(): void
    {
        $ticket = $this->ticketWith([
            'at' => 'DOH', 'arrival_date' => '2026-12-15', 'arrival_time' => '13:00',
        ]);

        $this->assertNull($ticket->refresh()->transits[0]['layover']);
        $this->assertNull($ticket->transits[0]['layover_minutes']);
    }

    /** Tickets saved before this change kept one date and time: the arrival. */
    public function test_an_old_transit_is_read_as_an_arrival(): void
    {
        $ticket = $this->ticketWith(['at' => 'DOH', 'date' => '2026-12-15', 'time' => '13:00']);

        // Write the legacy shape past the model, as the old code left it.
        $ticket->newQuery()->whereKey($ticket->id)->update([
            'transits' => json_encode([['at' => 'DOH', 'date' => '2026-12-15', 'time' => '13:00:00']]),
        ]);

        $transit = $ticket->refresh()->transits[0];
        $this->assertSame('2026-12-15', $transit['arrival_date']);
        $this->assertSame('13:00', $transit['arrival_time']);
        $this->assertNull($transit['departure_time']);
    }

    public function test_the_form_saves_both_legs_of_a_transit(): void
    {
        $this->post('/airline-tickets', [
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'TL7654321',
            'airline_name' => 'Qatar Airways', 'flight_number' => 'QR634',
            'origin' => 'DAC', 'destination' => 'LHR', 'flight_date' => '2026-12-15',
            'status' => 'confirmed', 'has_transit' => true,
            'transits' => [[
                'at' => 'DOH - Hamad International Airport',
                'arrival_date' => '2026-12-15', 'arrival_time' => '13:00',
                'departure_date' => '2026-12-15', 'departure_time' => '18:30',
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $transit = AirlineTicket::sole()->transits[0];
        $this->assertSame('DOH - Hamad International Airport', $transit['at']);
        $this->assertSame('18:30', $transit['departure_time']);
        $this->assertSame('5h 30m', $transit['layover']);
    }
}
