<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The ticket form must accept what it is given back. A ticket opened for
 * editing and saved unchanged has to save, and keep its dates exactly.
 */
class AirlineTicketFormRoundTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /** What Form.vue sends before the operator fills anything optional. */
    private function formDefaults(array $overrides = []): array
    {
        return array_merge([
            'client_id' => null, 'passenger_name' => '', 'passenger_email' => '', 'secondary_email' => '',
            'passenger_phone' => '', 'passport_number' => '', 'airline_name' => '', 'flight_number' => '',
            'pnr' => '', 'reservation_pnr' => '', 'ticket_number' => '', 'additional_passengers' => [],
            'ticket_class' => '', 'hand_luggage_kg' => '', 'hand_luggage_max_weight' => '',
            'cabin_luggage_kg' => '', 'cabin_luggage_max_weight' => '', 'complementary_food' => false,
            'issue_date' => '', 'total_amount' => '', 'origin' => '', 'destination' => '', 'airport_name' => '', 'terminal' => '',
            'gate' => '', 'flight_date' => '', 'departure_time' => '', 'arrival_date' => '', 'arrival_time' => '',
            'has_transit' => false, 'transits' => [['at' => '', 'date' => '', 'time' => '']],
            'status' => 'confirmed', 'is_purchased' => false, 'purchase_date' => '', 'notes' => '',
            'free_cancellation_days' => '', 'partial_cancellation_days' => '',
            'partial_cancellation_percent' => '', 'no_refund_hours' => '',
        ], $overrides);
    }

    private function fullTicket(array $overrides = []): array
    {
        return $this->formDefaults(array_merge([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'RT1234567',
            'airline_name' => 'Biman Bangladesh', 'flight_number' => 'BG147',
            'origin' => 'DAC', 'destination' => 'DXB',
            'issue_date' => '2026-09-15', 'total_amount' => '10000', 'flight_date' => '2026-12-15',
            'departure_time' => '10:30', 'arrival_date' => '2026-12-15', 'arrival_time' => '15:45',
            'has_transit' => true, 'transits' => [['at' => 'DOH', 'date' => '2026-12-15', 'time' => '13:00']],
            'free_cancellation_days' => '7', 'partial_cancellation_days' => '3',
            'partial_cancellation_percent' => '25', 'no_refund_hours' => '24',
        ], $overrides));
    }

    /** Open the edit page and send its ticket straight back, unchanged. */
    private function resaveUnchanged(AirlineTicket $ticket)
    {
        $props = [];
        $this->get("/airline-tickets/{$ticket->id}/edit")
            ->assertOk()
            ->assertInertia(function ($page) use (&$props) {
                $props = $page->toArray()['props']['ticket'];
            });

        return $this->put(
            "/airline-tickets/{$ticket->id}",
            $this->formDefaults(array_intersect_key($props, $this->formDefaults()))
        );
    }

    public function test_a_ticket_with_times_saves_again_unchanged(): void
    {
        $this->post('/airline-tickets', $this->fullTicket())->assertSessionHasNoErrors();
        $ticket = AirlineTicket::sole();

        // The database hands times back as 10:30:00; that must not be refused.
        $this->resaveUnchanged($ticket)->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_editing_never_shifts_the_flight_date(): void
    {
        $this->post('/airline-tickets', $this->fullTicket())->assertSessionHasNoErrors();
        $ticket = AirlineTicket::sole();

        $this->resaveUnchanged($ticket)->assertSessionHasNoErrors();
        $this->resaveUnchanged($ticket->refresh())->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame('2026-12-15', $ticket->flight_date->format('Y-m-d'), 'Dhaka is UTC+6: a UTC date string would read back a day early.');
        $this->assertSame('2026-09-15', $ticket->issue_date->format('Y-m-d'));
        $this->assertSame('2026-12-15', $ticket->arrival_date->format('Y-m-d'));
        $this->assertSame('10:30', substr((string) $ticket->departure_time, 0, 5));
        $this->assertEqualsWithDelta(10000, $ticket->total_amount, 0.01, 'The price survives being saved again.');
    }

    public function test_the_edit_form_receives_dates_a_date_input_can_show(): void
    {
        $this->post('/airline-tickets', $this->fullTicket())->assertSessionHasNoErrors();

        $this->get('/airline-tickets/' . AirlineTicket::sole()->id . '/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('ticket.flight_date', '2026-12-15')
                ->where('ticket.issue_date', '2026-09-15')
                ->where('ticket.arrival_date', '2026-12-15'));
    }

    /**
     * Transit is picked from the airport list now, the same as origin and
     * destination, so it arrives as "CODE - Airport Name" and must fit.
     */
    public function test_a_transit_picked_from_the_airport_list_is_kept_whole(): void
    {
        $transit = 'DXB - Dubai International Airport';

        $this->post('/airline-tickets', $this->fullTicket([
            'transits' => [['at' => $transit, 'date' => '2026-12-15', 'time' => '13:00']],
        ]))->assertSessionHasNoErrors();

        $ticket = AirlineTicket::sole();
        $this->assertSame($transit, $ticket->transits[0]['at']);

        $this->resaveUnchanged($ticket)->assertSessionHasNoErrors();
        $this->assertSame($transit, $ticket->refresh()->transits[0]['at'], 'The airport survives an edit.');
    }

    public function test_the_required_fields_alone_are_enough(): void
    {
        $this->post('/airline-tickets', $this->formDefaults([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'RT7654321',
            'airline_name' => 'Biman', 'flight_number' => 'BG147',
            'origin' => 'DAC', 'destination' => 'DXB', 'flight_date' => '2026-12-15',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(1, AirlineTicket::count());
    }

    public function test_a_blank_extra_passenger_row_is_named_readably(): void
    {
        $this->post('/airline-tickets', $this->formDefaults([
            'passenger_name' => 'Ripon Ahmed', 'passport_number' => 'RT1111111',
            'airline_name' => 'Biman', 'flight_number' => 'BG147',
            'origin' => 'DAC', 'destination' => 'DXB', 'flight_date' => '2026-12-15',
            'additional_passengers' => [['passenger_name' => '', 'passport_number' => '', 'ticket_number' => '', 'client_id' => null]],
        ]))->assertSessionHasErrors([
            'additional_passengers.0.passenger_name' => 'The passenger #1 name field is required.',
            'additional_passengers.0.passport_number' => 'The passenger #1 passport number field is required.',
        ]);
    }
}
