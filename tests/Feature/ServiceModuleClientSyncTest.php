<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every service module registers the people on a booking in the client list,
 * the same way an air ticket does.
 */
class ServiceModuleClientSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /** @return array<string, array{0: string, 1: class-string, 2: string, 3: string}> */
    public static function modules(): array
    {
        return [
            // slug, model, expected client source, primary person's name
            'visa'  => ['visas', VisaApplication::class, 'visa', 'Rahim Uddin'],
            'hotel' => ['hotel-bookings', HotelBooking::class, 'hotel', 'Karim Mia'],
            'tour'  => ['tour-packages', TourPackage::class, 'tour', 'Sultana Begum'],
            'other' => ['other-services', OtherService::class, 'other_service', 'Nadia Islam'],
        ];
    }

    /** @return array<string, array{0: string, 1: string, 2: array<int, array<string, string>>}> */
    public static function repeaters(): array
    {
        return [
            'visa'  => ['visas', 'additional_applicants', [['name' => 'Amina Khatun', 'passport_number' => 'CO1111111']]],
            'hotel' => ['hotel-bookings', 'additional_guests', [['name' => 'Amina Khatun', 'passport_number' => 'CO2222222']]],
            'tour'  => ['tour-packages', 'travellers', [['name' => 'Amina Khatun', 'passport_number' => 'CO3333333']]],
        ];
    }

    private function payload(string $slug, array $overrides = []): array
    {
        $common = ['contact_type' => 'self', 'currency' => 'BDT', 'exchange_rate' => 1];

        $payload = match ($slug) {
            'visas' => $common + [
                'applicant_name'      => 'Rahim Uddin',
                'passport_number'     => 'BX1111111',
                'no_of_applicants'    => 1,
                'destination_country' => 'Thailand',
                'visa_type'           => 'tourist',
                'entry_type'          => 'single',
                'processing_type'     => 'normal',
                'application_date'    => '2026-08-01',
                'purchase_price'      => 5000,
                'selling_price'       => 8000,
                'status'              => 'submitted',
            ],
            'hotel-bookings' => $common + [
                'guest_name'     => 'Karim Mia',
                'passport_number' => 'BX2222222',
                'adults'         => 2,
                'hotel_name'     => 'Ambassador Bangkok',
                'booking_source' => 'agent',
                'booking_type'   => 'tourism',
                'check_in'       => '2026-09-01',
                'check_out'      => '2026-09-04',
                'no_of_rooms'    => 2,
                'meal_plan'      => 'BB',
                'cost_per_night' => 1000,
                'rate_per_night' => 1400,
                'status'         => 'confirmed',
            ],
            'tour-packages' => $common + [
                'lead_traveller_name' => 'Sultana Begum',
                'passport_number'     => 'BX3333333',
                'package_name'        => '7D Umrah Economy',
                'package_type'        => 'umrah',
                'destination_country' => 'Saudi Arabia',
                'departure_date'      => '2026-10-01',
                'return_date'         => '2026-10-07',
                'adults'              => 4,
                'children'            => 2,
                'infants'             => 1,
                'cost_per_pax'        => 150000,
                'price_per_pax'       => 185000,
                'status'              => 'confirmed',
            ],
            'other-services' => $common + [
                'service_category' => 'student_counseling',
                'service_name'     => 'University admission processing',
                'customer_name'    => 'Nadia Islam',
                'passport_number'  => 'BX4444444',
                'no_of_persons'    => 1,
                'service_date'     => '2026-08-05',
                'purchase_price'   => 20000,
                'selling_price'    => 45000,
                'status'           => 'in_progress',
            ],
            'transport-bookings' => $common + [
                'passenger_name'   => 'Jamal Hossain',
                'no_of_passengers' => 4,
                'service_type'     => 'airport_pickup',
                'transport_type'   => 'microbus',
                'no_of_vehicles'   => 2,
                'no_of_days'       => 5,
                'pickup_location'  => 'Dhaka Airport',
                'pickup_date'      => '2026-08-20',
                'cost_per_day'     => 4000,
                'rate_per_day'     => 5500,
                'status'           => 'confirmed',
            ],
        };

        return array_merge($payload, $overrides);
    }

    #[DataProvider('modules')]
    public function test_the_primary_person_is_registered_as_a_client(string $slug, string $modelClass, string $source, string $name): void
    {
        $this->post("/{$slug}", $this->payload($slug))->assertRedirect();

        $client = Client::sole();

        $this->assertSame($name, $client->name);
        $this->assertSame($source, $client->source, 'The client should record which module created it.');
        $this->assertSame($client->id, $modelClass::sole()->client_id);
    }

    #[DataProvider('repeaters')]
    public function test_extra_people_on_a_booking_are_registered_too(string $slug, string $field, array $rows): void
    {
        $this->post("/{$slug}", $this->payload($slug, [$field => $rows]))->assertRedirect();

        $this->assertSame(2, Client::count());
        $this->assertDatabaseHas('clients', [
            'name'            => $rows[0]['name'],
            'passport_number' => $rows[0]['passport_number'],
        ]);
    }

    #[DataProvider('modules')]
    public function test_a_known_passport_links_instead_of_duplicating(string $slug, string $modelClass, string $source, string $name): void
    {
        $existing = Client::create([
            'name'            => 'Already Registered',
            'passport_number' => $this->payload($slug)['passport_number'],
        ]);

        $this->post("/{$slug}", $this->payload($slug))->assertRedirect();

        $this->assertSame(1, Client::count());
        $this->assertSame($existing->id, $modelClass::sole()->client_id);
        $this->assertSame('Already Registered', $existing->refresh()->name, 'Manual data must survive.');
    }

    public function test_a_transport_booking_registers_nobody_because_it_has_no_passport(): void
    {
        $this->post('/transport-bookings', $this->payload('transport-bookings'))->assertRedirect();

        $this->assertSame(1, TransportBooking::count());
        $this->assertSame(0, Client::count());
    }
}
