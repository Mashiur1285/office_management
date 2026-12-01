<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A ticket is an itinerary of flight segments, the way a GDS records it: one
 * segment going out, a second coming back, or one per hop on a multi-city
 * trip. The first segment stays mirrored on the ticket itself, because the
 * lists, exports and notifications all read the ticket's own columns.
 */
class AirlineTicketItineraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['airline_ticket.add', 'airline_ticket.view', 'airline_ticket.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    /** @param array<int, array<string, mixed>> $legs */
    private function ticketPayload(array $legs, array $overrides = []): array
    {
        return array_merge([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'IT1234567',
            'airline_name' => 'Emirates', 'flight_number' => 'EK585',
            'status' => 'confirmed', 'legs' => $legs,
        ], $overrides);
    }

    private function leg(string $from, string $to, string $date, array $extra = []): array
    {
        return array_merge([
            'origin' => $from, 'destination' => $to, 'departure_date' => $date,
        ], $extra);
    }

    public function test_a_one_way_ticket_is_a_single_segment(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['departure_time' => '02:30', 'arrival_time' => '05:45']),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $ticket = AirlineTicket::sole();
        $this->assertSame('one_way', $ticket->trip_type);
        $this->assertCount(1, $ticket->legs);
        $this->assertSame('DAC', $ticket->origin, 'The ticket still carries its own route.');
    }

    public function test_a_return_ticket_keeps_both_flights_and_is_recognised_as_a_round_trip(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['flight_number' => 'EK585', 'arrival_date' => '2026-12-15', 'departure_time' => '02:30', 'arrival_time' => '05:45']),
            $this->leg('DXB', 'DAC', '2026-12-22', ['flight_number' => 'EK586', 'arrival_date' => '2026-12-22', 'departure_time' => '21:00', 'arrival_time' => '04:10']),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole()->load('legs');

        $this->assertSame('round_trip', $ticket->trip_type);
        $this->assertCount(2, $ticket->legs);

        [$out, $back] = $ticket->legs->all();
        $this->assertSame(['DAC', 'DXB'], [$out->origin, $out->destination]);
        $this->assertSame(['DXB', 'DAC'], [$back->origin, $back->destination]);
        $this->assertSame('EK586', $back->flight_number, 'Each flight keeps its own number.');
    }

    /** Flying home from a different city is an open jaw, not a mistake. */
    public function test_an_open_jaw_return_is_allowed(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('AUH', 'DAC', '2026-12-22'),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole();
        $this->assertSame('round_trip', $ticket->trip_type, 'It still ends where it began.');
    }

    public function test_a_multi_city_trip_keeps_every_hop_in_order(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('DXB', 'IST', '2026-12-18'),
            $this->leg('IST', 'DAC', '2026-12-24'),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole()->load('legs');

        $this->assertSame('multi_city', $ticket->trip_type);
        $this->assertSame([1, 2, 3], $ticket->legs->pluck('sequence')->all());
        $this->assertSame(['DAC', 'DXB', 'IST'], $ticket->legs->pluck('origin')->all());
    }

    public function test_a_journey_cannot_double_back_in_time(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('DXB', 'DAC', '2026-12-10'),
        ]))->assertSessionHasErrors('legs.1.departure_date');

        $this->assertSame(0, AirlineTicket::count());
    }

    /** Landing at 10:29 and leaving at 07:30 the same day is not a connection. */
    public function test_a_flight_cannot_leave_before_the_previous_one_lands(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('MEL', 'SYD', '2026-09-28', ['departure_time' => '07:27', 'arrival_date' => '2026-09-28', 'arrival_time' => '10:29']),
            $this->leg('SYD', 'IST', '2026-09-28', ['departure_time' => '07:30']),
        ]))->assertSessionHas('errors', function ($errors) {
            $message = $errors->first('legs.1.departure_date');

            $this->assertStringContainsString('before flight 1 lands', $message);

            return true;
        });

        $this->assertSame(0, AirlineTicket::count());
    }

    public function test_a_connection_later_the_same_day_is_fine(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('MEL', 'SYD', '2026-09-28', ['departure_time' => '07:27', 'arrival_date' => '2026-09-28', 'arrival_time' => '10:29']),
            $this->leg('SYD', 'IST', '2026-09-28', ['departure_time' => '13:30']),
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, AirlineTicket::count());
    }

    public function test_a_segment_cannot_land_where_it_took_off(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DAC', '2026-12-15'),
        ]))->assertSessionHasErrors('legs.0.destination');
    }

    public function test_more_segments_than_a_real_trip_are_refused(): void
    {
        $legs = [];
        for ($i = 0; $i < AirlineTicket::MAX_LEGS + 1; $i++) {
            $legs[] = $this->leg('DAC', 'DXB', '2026-12-' . str_pad((string) (10 + $i), 2, '0', STR_PAD_LEFT));
        }

        $this->post('/airline-tickets', $this->ticketPayload($legs))->assertSessionHasErrors('legs');
    }

    /** Each segment may stop on the way, and each stop keeps its own layover. */
    public function test_every_segment_carries_its_own_transit(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'LHR', '2026-12-15', [
                'has_transit' => true,
                'transits' => [[
                    'at' => 'DOH - Hamad International Airport',
                    'arrival_date' => '2026-12-15', 'arrival_time' => '13:00',
                    'departure_date' => '2026-12-15', 'departure_time' => '18:30',
                ]],
            ]),
            $this->leg('LHR', 'DAC', '2026-12-25', ['has_transit' => false]),
        ]))->assertSessionHasNoErrors();

        $legs = AirlineTicket::sole()->legs;

        $this->assertSame('5h 30m', $legs[0]->transits[0]['layover']);
        $this->assertSame([], $legs[1]->transits);
    }

    /** The gap between landing and the next flight is the connection time. */
    public function test_the_wait_between_two_flights_is_reported(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['arrival_date' => '2026-12-15', 'arrival_time' => '05:45']),
            $this->leg('DXB', 'IST', '2026-12-15', ['departure_time' => '09:15']),
        ]))->assertSessionHasNoErrors();

        $itinerary = $this->get('/airline-tickets/' . AirlineTicket::sole()->id)
            ->assertOk()
            ->viewData('page')['props']['itinerary'];

        $this->assertSame('3h 30m', $itinerary[0]['connection']);
        $this->assertNull($itinerary[1]['connection'], 'The last flight has nothing to connect to.');
    }

    /** Tickets written before segments existed still read as one-segment trips. */
    public function test_an_older_ticket_without_segments_still_shows_its_journey(): void
    {
        $ticket = AirlineTicket::create([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'IT7654321',
            'airline_name' => 'Biman', 'flight_number' => 'BG147',
            'origin' => 'DAC', 'destination' => 'DXB', 'flight_date' => '2026-12-15',
            'status' => 'confirmed', 'created_by' => auth()->id(),
        ]);
        $ticket->legs()->delete();

        $itinerary = $ticket->fresh()->itinerary();

        $this->assertCount(1, $itinerary);
        $this->assertSame('DAC → DXB', $itinerary->first()->route);
    }

    public function test_the_printed_ticket_shows_every_flight(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['flight_number' => 'EK585']),
            $this->leg('DXB', 'IST', '2026-12-18', ['flight_number' => 'EK123']),
            $this->leg('IST', 'DAC', '2026-12-24', ['flight_number' => 'TK712']),
        ]))->assertSessionHasNoErrors();

        $body = $this->get('/airline-tickets/' . AirlineTicket::sole()->id . '/pdf')
            ->assertOk()
            ->getContent();

        $this->assertNotEmpty($body);
        $this->assertStringStartsWith('%PDF', $body, 'The ticket must still render as a PDF.');
    }

    /** The passenger's confirmation must list the way home, not just the way out. */
    public function test_the_confirmation_email_lists_every_flight(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['flight_number' => 'EK585']),
            $this->leg('DXB', 'DAC', '2026-12-22', ['flight_number' => 'EK586']),
        ], ['passenger_email' => 'ripon@example.com']))->assertSessionHasNoErrors();

        $mail = null;
        \Illuminate\Support\Facades\Notification::assertSentOnDemand(
            \App\Notifications\TicketCreatedNotification::class,
            function ($notification) use (&$mail) {
                $mail = (fn () => $this->itinerary)->call($notification);

                return true;
            }
        );

        $this->assertCount(2, $mail);

        $html = view('emails.notifications.ticket_created', [
            'passengerName' => 'Ripon Ahmed', 'airlineName' => 'Emirates', 'flightNumber' => 'EK585',
            'origin' => 'DAC', 'destination' => 'DXB', 'flightDate' => '15 Dec 2026',
            'departureTime' => null, 'pnr' => null, 'ticketNumber' => null, 'passportNumber' => 'IT1234567',
            'issueDate' => null, 'arrivalDate' => null, 'arrivalTime' => null, 'transits' => null,
            'reservationPnr' => null, 'passengers' => [], 'itinerary' => $mail,
        ])->render();

        $this->assertStringContainsString('EK586', $html, 'The return flight belongs in the email.');
        $this->assertStringContainsString('Flight 2', $html);
    }

    /** Moving the return must not move the day the journey starts. */
    public function test_rescheduling_the_return_leaves_the_outbound_alone(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('DXB', 'DAC', '2026-12-22'),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole();

        $this->post("/airline-tickets/{$ticket->id}/reschedule", [
            'leg' => 2, 'new_flight_date' => '2026-12-27', 'reason' => 'Passenger asked to stay longer',
        ])->assertSessionHasNoErrors();

        $ticket->refresh()->load('legs');

        $this->assertSame('2026-12-15', $ticket->flight_date->format('Y-m-d'), 'The outbound is untouched.');
        $this->assertSame('2026-12-27', $ticket->legs[1]->departure_date->format('Y-m-d'));
        $this->assertSame('rescheduled', $ticket->status);
    }

    public function test_rescheduling_the_outbound_still_moves_the_ticket(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('DXB', 'DAC', '2026-12-22'),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole();

        $this->post("/airline-tickets/{$ticket->id}/reschedule", [
            'new_flight_date' => '2026-12-17',
        ])->assertSessionHasNoErrors();

        $ticket->refresh()->load('legs');

        $this->assertSame('2026-12-17', $ticket->flight_date->format('Y-m-d'));
        $this->assertSame('2026-12-17', $ticket->legs[0]->departure_date->format('Y-m-d'), 'The segment moves with it.');
        $this->assertSame('2026-12-22', $ticket->legs[1]->departure_date->format('Y-m-d'));
    }

    /** A terminal and gate belong to the flight that leaves from them. */
    public function test_each_flight_keeps_its_own_terminal_and_gate(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15', ['departure_terminal' => 'T2', 'departure_gate' => '12B']),
            $this->leg('DXB', 'DAC', '2026-12-22', ['departure_terminal' => 'T3', 'departure_gate' => 'A7']),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole()->load('legs');

        $this->assertSame(['T2', 'T3'], $ticket->legs->pluck('departure_terminal')->all());
        $this->assertSame(['12B', 'A7'], $ticket->legs->pluck('departure_gate')->all());

        // The outbound's pair still sits on the ticket, where the older
        // screens and exports read them.
        $this->assertSame('T2', $ticket->terminal);
        $this->assertSame('12B', $ticket->gate);
    }

    public function test_editing_a_ticket_replaces_its_itinerary(): void
    {
        $this->post('/airline-tickets', $this->ticketPayload([
            $this->leg('DAC', 'DXB', '2026-12-15'),
            $this->leg('DXB', 'DAC', '2026-12-22'),
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole();

        $this->put("/airline-tickets/{$ticket->id}", $this->ticketPayload([
            $this->leg('DAC', 'KUL', '2026-12-16'),
        ], ['passport_number' => 'IT1234567']))->assertSessionHasNoErrors();

        $ticket->refresh()->load('legs');

        $this->assertCount(1, $ticket->legs, 'The dropped return must not linger.');
        $this->assertSame('one_way', $ticket->trip_type);
        $this->assertSame('KUL', $ticket->destination);
        $this->assertSame('2026-12-16', $ticket->flight_date->format('Y-m-d'));
    }
}
