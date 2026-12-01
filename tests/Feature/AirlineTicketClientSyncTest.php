<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AirlineTicketClientSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * A valid ticket payload; pass overrides for whatever the test cares about.
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'passenger_name' => 'Hasib Ul Hasan',
            'airline_name'   => 'Biman Bangladesh',
            'flight_number'  => 'BG147',
            'origin'         => 'DAC',
            'destination'    => 'DXB',
            'flight_date'    => '2026-09-15',
            'status'         => 'confirmed',
        ], $overrides);
    }

    public function test_primary_passenger_is_added_to_the_client_list(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number' => 'BX1234567',
            'passenger_phone' => '+8801711111111',
            'passenger_email' => 'hasib@example.com',
        ]))->assertRedirect();

        $client = Client::where('passport_number', 'BX1234567')->first();

        $this->assertNotNull($client, 'The passenger should appear in the client list.');
        $this->assertSame('Hasib Ul Hasan', $client->name);
        $this->assertSame('+8801711111111', $client->mobile);
        $this->assertSame('hasib@example.com', $client->email);
        $this->assertSame('air_ticket', $client->source);

        $this->assertSame($client->id, AirlineTicket::sole()->client_id);
    }

    public function test_every_additional_passenger_under_the_pnr_becomes_a_client(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number'       => 'AA1111111',
            'additional_passengers' => [
                ['passenger_name' => 'Rumana Akter', 'passport_number' => 'BB2222222'],
                ['passenger_name' => 'Tanvir Ahmed', 'passport_number' => 'CC3333333'],
            ],
        ]))->assertRedirect();

        $this->assertSame(3, Client::count());
        $this->assertDatabaseHas('clients', ['name' => 'Rumana Akter', 'passport_number' => 'BB2222222']);
        $this->assertDatabaseHas('clients', ['name' => 'Tanvir Ahmed', 'passport_number' => 'CC3333333']);

        // Each row keeps a link back to its client.
        $ids = collect(AirlineTicket::sole()->additional_passengers)->pluck('client_id');
        $this->assertCount(2, $ids->filter());
    }

    public function test_a_ticket_without_a_passport_number_is_rejected(): void
    {
        $this->post('/airline-tickets', $this->payload())
            ->assertSessionHasErrors('passport_number');

        $this->assertSame(0, AirlineTicket::count());
        $this->assertSame(0, Client::count(), 'A rejected ticket must not leave a client behind.');
    }

    public function test_an_additional_passenger_without_a_passport_number_is_rejected(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number'       => 'AA1111111',
            'additional_passengers' => [
                ['passenger_name' => 'Rumana Akter'],
            ],
        ]))->assertSessionHasErrors('additional_passengers.0.passport_number');

        $this->assertSame(0, AirlineTicket::count());
        $this->assertSame(0, Client::count());
    }

    public function test_a_known_passport_links_to_the_existing_client_instead_of_duplicating(): void
    {
        $existing = Client::create([
            'name'            => 'Md. Mashiur Rahman',
            'passport_number' => 'EX9999999',
            'mobile'          => '+8801700000000',
        ]);

        $this->post('/airline-tickets', $this->payload([
            'passenger_name'  => 'Mashiur R.',
            'passport_number' => 'EX9999999',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame($existing->id, AirlineTicket::sole()->client_id);
    }

    public function test_a_manually_entered_client_is_never_overwritten_by_a_ticket(): void
    {
        $existing = Client::create([
            'name'            => 'Md. Mashiur Rahman',
            'passport_number' => 'EX9999999',
            'mobile'          => '+8801700000000',
        ]);

        $this->post('/airline-tickets', $this->payload([
            'passenger_name'  => 'WRONG NAME',
            'passport_number' => 'EX9999999',
            'passenger_phone' => '+8801799999999',
            'passenger_email' => 'filled@example.com',
        ]))->assertRedirect();

        $existing->refresh();

        $this->assertSame('Md. Mashiur Rahman', $existing->name, 'Manual data must survive.');
        $this->assertSame('+8801700000000', $existing->mobile, 'Manual data must survive.');
        $this->assertSame('filled@example.com', $existing->email, 'A blank field may be filled in.');
    }

    public function test_the_same_passport_twice_on_one_ticket_yields_one_client(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number'       => 'DD4444444',
            'additional_passengers' => [
                ['passenger_name' => 'Hasib Ul Hasan', 'passport_number' => 'DD4444444'],
            ],
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
    }

    public function test_editing_a_ticket_updates_the_auto_created_client(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number' => 'EE5555555',
        ]))->assertRedirect();

        $ticket = AirlineTicket::sole();
        $client = Client::findOrFail($ticket->client_id);

        $this->put("/airline-tickets/{$ticket->id}", $this->payload([
            'passenger_name'  => 'Hasibul Hasan Khan',
            'passport_number' => 'EE5555555',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame('Hasibul Hasan Khan', $client->refresh()->name);
    }

    public function test_removing_a_passenger_from_a_ticket_keeps_their_client(): void
    {
        $this->post('/airline-tickets', $this->payload([
            'passport_number'       => 'FF6666666',
            'additional_passengers' => [
                ['passenger_name' => 'Rumana Akter', 'passport_number' => 'GG7777777'],
            ],
        ]))->assertRedirect();

        $ticket = AirlineTicket::sole();

        $this->put("/airline-tickets/{$ticket->id}", $this->payload([
            'passport_number'       => 'FF6666666',
            'additional_passengers' => [],
        ]))->assertRedirect();

        $this->assertDatabaseHas('clients', ['passport_number' => 'GG7777777']);
    }

    public function test_picking_an_existing_client_adds_nothing_to_the_client_list(): void
    {
        $existing = Client::create([
            'name'            => 'Abdul Kadir',
            'passport_number' => 'KK1234567',
            'mobile'          => '+8801812345678',
            'email'           => 'kadir@example.com',
        ]);

        // What the form sends after the client picker fills the passenger fields.
        $this->post('/airline-tickets', $this->payload([
            'client_id'       => $existing->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'KK1234567',
            'passenger_phone' => '+8801812345678',
            'passenger_email' => 'kadir@example.com',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count(), 'Picking a client must not create a second one.');
        $this->assertSame($existing->id, AirlineTicket::sole()->client_id);

        $existing->refresh();
        $this->assertSame('Abdul Kadir', $existing->name);
        $this->assertSame('KK1234567', $existing->passport_number);
    }

    public function test_many_tickets_for_the_same_client_never_duplicate_them(): void
    {
        $existing = Client::create([
            'name'            => 'Abdul Kadir',
            'passport_number' => 'KK1234567',
        ]);

        foreach (['2026-09-15', '2026-11-02', '2027-01-20'] as $date) {
            $this->post('/airline-tickets', $this->payload([
                'client_id'       => $existing->id,
                'passenger_name'  => 'Abdul Kadir',
                'passport_number' => 'KK1234567',
                'flight_date'     => $date,
            ]))->assertRedirect();
        }

        $this->assertSame(3, AirlineTicket::count());
        $this->assertSame(1, Client::count());
        $this->assertSame([$existing->id, $existing->id, $existing->id], AirlineTicket::pluck('client_id')->all());
    }

    public function test_an_auto_created_client_picked_again_is_reused_not_duplicated(): void
    {
        // First ticket creates the client.
        $this->post('/airline-tickets', $this->payload([
            'passenger_name'  => 'Hasib Ul Hasan',
            'passport_number' => 'LL7654321',
        ]))->assertRedirect();

        $auto = Client::sole();
        $this->assertSame('air_ticket', $auto->source);

        // Second ticket picks that same client from the dropdown.
        $this->post('/airline-tickets', $this->payload([
            'client_id'       => $auto->id,
            'passenger_name'  => 'Hasib Ul Hasan',
            'passport_number' => 'LL7654321',
            'flight_date'     => '2026-12-01',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame(2, AirlineTicket::where('client_id', $auto->id)->count());
    }

    public function test_a_hand_picked_client_is_not_replaced(): void
    {
        $chosen = Client::create([
            'name'            => 'Abdul Kadir',
            'passport_number' => 'HH8888888',
        ]);

        $this->post('/airline-tickets', $this->payload([
            'client_id'       => $chosen->id,
            'passenger_name'  => 'Abdul Kadir',
            'passport_number' => 'ZZ0000000',
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame($chosen->id, AirlineTicket::sole()->client_id);
        $this->assertSame('HH8888888', $chosen->refresh()->passport_number, 'A conflicting passport must not be stolen.');
    }
}
