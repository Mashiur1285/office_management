<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\User;
use App\Notifications\FlightDateChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Rescheduling moves the whole trip — departure and arrival — and the
 * passenger is told the new times.
 */
class AirlineTicketRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private AirlineTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Notification::fake();

        $this->ticket = AirlineTicket::create([
            'passenger_name' => 'Asif', 'passport_number' => 'RS1234567', 'passenger_email' => 'asi@gmail.com',
            'airline_name' => 'Biman', 'flight_number' => 'BG147', 'origin' => 'SYD', 'destination' => 'BAH',
            'flight_date' => '2026-09-18', 'departure_time' => '22:00', 'arrival_date' => '2026-09-19', 'arrival_time' => '06:30',
            'status' => 'confirmed', 'created_by' => auth()->id(),
        ]);
    }

    private function reschedule(array $overrides = [])
    {
        return $this->post("/airline-tickets/{$this->ticket->id}/reschedule", array_merge([
            'new_flight_date' => '2026-09-25',
            'new_departure_time' => '23:15',
            'new_arrival_time' => '07:45',
            'reason' => 'Airline schedule change',
        ], $overrides));
    }

    private function sentMail(): array
    {
        $viewData = null;

        Notification::assertSentOnDemand(FlightDateChangedNotification::class, function ($notification) use (&$viewData) {
            $viewData = $notification->toMail(null)->viewData;

            return true;
        });

        return $viewData;
    }

    public function test_the_arrival_time_can_be_changed(): void
    {
        $this->reschedule()->assertSessionHasNoErrors();

        $this->ticket->refresh();
        $this->assertSame('23:15', substr((string) $this->ticket->departure_time, 0, 5));
        $this->assertSame('07:45', substr((string) $this->ticket->arrival_time, 0, 5));
    }

    public function test_leaving_the_arrival_time_empty_keeps_the_current_one(): void
    {
        $this->reschedule(['new_arrival_time' => ''])->assertSessionHasNoErrors();

        $this->assertSame('06:30', substr((string) $this->ticket->refresh()->arrival_time, 0, 5));
    }

    public function test_the_arrival_date_moves_with_the_flight(): void
    {
        // An overnight flight: departs the 18th, lands the 19th. Moved a week,
        // it must land on the 26th, not on the old trip's date.
        $this->reschedule()->assertSessionHasNoErrors();

        $this->assertSame('2026-09-26', $this->ticket->refresh()->arrival_date->format('Y-m-d'));
    }

    public function test_a_typed_arrival_date_is_used_as_given(): void
    {
        $this->reschedule(['new_arrival_date' => '2026-09-27'])->assertSessionHasNoErrors();

        $this->assertSame('2026-09-27', $this->ticket->refresh()->arrival_date->format('Y-m-d'));
        $this->assertSame('27 Sep 2026', $this->sentMail()['arrivalDate']);
    }

    public function test_an_arrival_date_can_be_set_on_a_ticket_that_had_none(): void
    {
        $this->ticket->forceFill(['arrival_date' => null])->save();

        $this->reschedule(['new_arrival_date' => '2026-09-26'])->assertSessionHasNoErrors();

        $this->assertSame('2026-09-26', $this->ticket->refresh()->arrival_date->format('Y-m-d'));
    }

    public function test_a_badly_formed_arrival_date_is_refused(): void
    {
        $this->reschedule(['new_arrival_date' => 'not-a-date'])->assertSessionHasErrors('new_arrival_date');
    }

    public function test_the_email_carries_the_new_arrival_time(): void
    {
        $this->reschedule()->assertSessionHasNoErrors();

        $mail = $this->sentMail();

        $this->assertSame('23:15', $mail['departureTime']);
        $this->assertSame('07:45', $mail['arrivalTime']);
        $this->assertSame('26 Sep 2026', $mail['arrivalDate']);
    }

    public function test_the_email_shows_the_arrival_time_even_without_an_arrival_date(): void
    {
        $this->ticket->forceFill(['arrival_date' => null])->save();

        $this->reschedule()->assertSessionHasNoErrors();

        $html = view('emails.notifications.flight_date_changed', $this->sentMail())->render();

        $this->assertStringContainsString('New Arrival', $html);
        $this->assertStringContainsString('07:45', $html);
    }

    public function test_a_badly_formed_arrival_time_is_refused(): void
    {
        $this->reschedule(['new_arrival_time' => '25:99'])->assertSessionHasErrors('new_arrival_time');
    }
}
