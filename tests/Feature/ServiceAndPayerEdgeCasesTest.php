<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use App\Services\ClientAccountSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Edge cases where a traveller, a booking and a payer are not the same thing.
 */
class ServiceAndPayerEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function visaPayload(array $overrides = []): array
    {
        return array_merge([
            'contact_type'        => 'self',
            'currency'            => 'BDT',
            'exchange_rate'       => 1,
            'applicant_name'      => 'Rahim Uddin',
            'passport_number'     => 'VS1111111',
            'no_of_applicants'    => 1,
            'destination_country' => 'Thailand',
            'visa_type'           => 'tourist',
            'entry_type'          => 'single',
            'processing_type'     => 'normal',
            'application_date'    => '2026-08-01',
            'purchase_price'      => 5000,
            'selling_price'       => 8000,
            'status'              => 'submitted',
        ], $overrides);
    }

    // ---- Service module registration ------------------------------------

    public function test_a_co_applicant_sharing_the_lead_passport_yields_one_client(): void
    {
        $this->post('/visas', $this->visaPayload([
            'additional_applicants' => [
                ['name' => 'Rahim Uddin', 'passport_number' => 'VS1111111'],
            ],
        ]))->assertRedirect();

        $this->assertSame(1, Client::count());
    }

    public function test_a_visa_without_a_passport_is_rejected(): void
    {
        $payload = $this->visaPayload();
        unset($payload['passport_number']);

        $this->post('/visas', $payload)->assertSessionHasErrors('passport_number');

        $this->assertSame(0, VisaApplication::count());
        $this->assertSame(0, Client::count());
    }

    public function test_a_co_applicant_without_a_passport_is_rejected(): void
    {
        $this->post('/visas', $this->visaPayload([
            'additional_applicants' => [['name' => 'Amina Khatun']],
        ]))->assertSessionHasErrors('additional_applicants.0.passport_number');

        $this->assertSame(0, Client::count());
    }

    public function test_editing_a_visa_registers_a_newly_added_applicant(): void
    {
        $this->post('/visas', $this->visaPayload())->assertRedirect();
        $this->assertSame(1, Client::count());

        $visa = VisaApplication::sole();

        $this->put("/visas/{$visa->id}", $this->visaPayload([
            'additional_applicants' => [
                ['name' => 'Amina Khatun', 'passport_number' => 'VS2222222'],
            ],
        ]))->assertRedirect();

        $this->assertSame(2, Client::count());
        $this->assertDatabaseHas('clients', ['passport_number' => 'VS2222222', 'source' => 'visa']);
    }

    public function test_a_traveller_first_seen_on_a_ticket_is_reused_by_a_later_visa(): void
    {
        $this->post('/airline-tickets', [
            'passenger_name'        => 'Rahim Uddin',
            'passport_number'       => 'VS1111111',
            'airline_name'          => 'Biman Bangladesh',
            'flight_number'         => 'BG147',
            'origin'                => 'DAC',
            'destination'           => 'DXB',
            'flight_date'           => '2026-09-15',
            'status'                => 'confirmed',
        ])->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame('air_ticket', Client::sole()->source);

        $this->post('/visas', $this->visaPayload())->assertRedirect();

        $this->assertSame(1, Client::count(), 'The same passport is the same person across modules.');
    }

    // ---- Who counts as a payer -------------------------------------------

    private function payers(): array
    {
        return app(ClientAccountSummary::class)->payerQuery()->pluck('name')->all();
    }

    public function test_a_traveller_on_two_other_peoples_tickets_is_still_not_a_payer(): void
    {
        $asif   = Client::create(['name' => 'Asif', 'passport_number' => 'PA1111111']);
        $raihan = Client::create(['name' => 'Raihan', 'passport_number' => 'PA2222222', 'source' => 'air_ticket']);

        foreach (['2026-09-15', '2026-10-20'] as $date) {
            AirlineTicket::create([
                'client_id'             => $asif->id,
                'passenger_name'        => 'Asif',
                'passport_number'       => 'PA1111111',
                'additional_passengers' => [['passenger_name' => 'Raihan', 'passport_number' => 'PA2222222', 'client_id' => $raihan->id]],
                'airline_name'          => 'Biman Bangladesh',
                'flight_number'         => 'BG147',
                'origin'                => 'DAC',
                'destination'           => 'DXB',
                'flight_date'           => $date,
                'status'                => 'confirmed',
                'created_by'            => auth()->id(),
            ]);
        }

        $this->assertSame(['Asif'], $this->payers());
    }

    public function test_a_transport_booking_makes_someone_a_payer_even_without_a_passport(): void
    {
        $client = Client::create(['name' => 'Jamal', 'passport_number' => 'PA3333333']);

        TransportBooking::create([
            'client_id'        => $client->id,
            'passenger_name'   => 'Jamal',
            'no_of_passengers' => 4,
            'service_type'     => 'airport_pickup',
            'transport_type'   => 'microbus',
            'no_of_vehicles'   => 1,
            'no_of_days'       => 1,
            'pickup_location'  => 'Dhaka Airport',
            'pickup_date'      => '2026-08-20',
            'contact_type'     => 'self',
            'currency'         => 'BDT',
            'exchange_rate'    => 1,
            'created_by'       => auth()->id(),
        ]);

        $this->assertSame(['Jamal'], $this->payers());
    }

    public function test_money_already_taken_from_someone_makes_them_a_payer(): void
    {
        $client = Client::create(['name' => 'Karim', 'passport_number' => 'PA4444444', 'source' => 'air_ticket']);

        $this->assertSame([], $this->payers());

        $client->payments()->create([
            'type'           => 'payment',
            'amount'         => 500,
            'payment_method' => 'cash',
            'payment_date'   => '2026-08-30',
        ]);

        $this->assertSame(['Karim'], $this->payers());
    }

    public function test_a_client_carrying_a_fee_is_a_payer(): void
    {
        Client::create(['name' => 'Nadia', 'passport_number' => 'PA5555555', 'total_fee' => 1200]);

        $this->assertSame(['Nadia'], $this->payers());
    }
}
