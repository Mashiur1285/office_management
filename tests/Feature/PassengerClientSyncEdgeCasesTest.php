<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The awkward inputs a booking desk actually produces: stray spaces, mixed
 * case, the same person listed twice, a passport that belongs to someone else.
 */
class PassengerClientSyncEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'passenger_name'  => 'Hasib Ul Hasan',
            'passport_number' => 'BX1234567',
            'airline_name'    => 'Biman Bangladesh',
            'flight_number'   => 'BG147',
            'origin'          => 'DAC',
            'destination'     => 'DXB',
            'flight_date'     => '2026-09-15',
            'status'          => 'confirmed',
        ], $overrides);
    }

    public function test_surrounding_whitespace_does_not_create_a_second_client(): void
    {
        Client::create(['name' => 'Hasib Ul Hasan', 'passport_number' => 'BX1234567']);

        $this->post('/airline-tickets', $this->payload([
            'passenger_name'  => '  Hasib Ul Hasan  ',
            'passport_number' => '  BX1234567  ',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
    }

    public function test_a_passport_in_a_different_case_is_the_same_passport(): void
    {
        $existing = Client::create(['name' => 'Hasib Ul Hasan', 'passport_number' => 'BX1234567']);

        $this->post('/airline-tickets', $this->payload(['passport_number' => 'bx1234567']))
            ->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame($existing->id, AirlineTicket::sole()->client_id);
    }

    public function test_the_same_person_listed_as_primary_and_extra_yields_one_client(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'additional_passengers' => [
                ['passenger_name' => 'Hasib Ul Hasan', 'passport_number' => 'BX1234567'],
            ],
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());

        $rows = AirlineTicket::sole()->additional_passengers;
        $this->assertSame(Client::sole()->id, $rows[0]['client_id']);
    }

    public function test_an_empty_extra_passenger_row_is_rejected_rather_than_stored(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'additional_passengers' => [
                ['passenger_name' => '', 'passport_number' => ''],
            ],
        ]))->assertSessionHasErrors(['additional_passengers.0.passenger_name']);

        $this->assertSame(0, AirlineTicket::count());
    }

    public function test_a_whitespace_only_passport_is_rejected(): void
    {
        $this->post('/airline-tickets', $this->payload(['passport_number' => '   ']))
            ->assertSessionHasErrors('passport_number');

        $this->assertSame(0, Client::count());
    }

    public function test_a_name_longer_than_the_column_is_rejected(): void
    {
        $this->post('/airline-tickets', $this->payload(['passenger_name' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('passenger_name');
    }

    public function test_a_bangla_name_is_stored_intact(): void
    {
        $this->post('/airline-tickets', $this->payload(['passenger_name' => 'মোঃ হাসিবুল হাসান']))
            ->assertRedirect();

        $this->assertSame('মোঃ হাসিবুল হাসান', Client::sole()->name);
    }

    public function test_a_full_pnr_registers_every_traveller_once(): void
    {
        $extras = [];
        foreach (range(1, 5) as $i) {
            $extras[] = ['passenger_name' => "Traveller {$i}", 'passport_number' => "EX000000{$i}"];
        }

        $this->post('/airline-tickets', $this->payload(['additional_passengers' => $extras]))
            ->assertRedirect();

        $this->assertSame(6, Client::count(), 'The primary passenger plus five others.');
    }

    public function test_editing_a_ticket_cannot_move_a_passport_onto_another_client(): void
    {
        $other = Client::create(['name' => 'Someone Else', 'passport_number' => 'ZZ9999999']);

        $this->post('/airline-tickets', $this->payload())->assertRedirect();

        $ticket = AirlineTicket::sole();
        $auto   = Client::findOrFail($ticket->client_id);

        // Retype the passport as one that already belongs to another client.
        $this->put("/airline-tickets/{$ticket->id}", $this->payload(['passport_number' => 'ZZ9999999']))
            ->assertRedirect();

        $this->assertSame('BX1234567', $auto->refresh()->passport_number, 'The passport must not be reassigned.');
        $this->assertSame('ZZ9999999', $other->refresh()->passport_number);
        $this->assertSame(2, Client::count());
    }

    public function test_a_client_entered_by_hand_keeps_its_manual_source(): void
    {
        $manual = Client::create(['name' => 'Hasib Ul Hasan', 'passport_number' => 'BX1234567']);

        $this->post('/airline-tickets', $this->payload())->assertRedirect();

        $this->assertSame('manual', $manual->refresh()->source);
    }

    public function test_two_tickets_for_the_same_passport_share_one_client(): void
    {
        $this->post('/airline-tickets', $this->payload())->assertRedirect();
        $this->post('/airline-tickets', $this->payload(['flight_date' => '2026-11-02']))->assertRedirect();

        $this->assertSame(2, AirlineTicket::count());
        $this->assertSame(1, Client::count());
    }
}
