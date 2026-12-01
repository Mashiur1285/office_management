<?php

namespace Tests\Feature;

use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ServiceModulesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: class-string}> */
    public static function modules(): array
    {
        return [
            'visa'      => ['visas', VisaApplication::class],
            'hotel'     => ['hotel-bookings', HotelBooking::class],
            'transport' => ['transport-bookings', TransportBooking::class],
            'tour'      => ['tour-packages', TourPackage::class],
            'other'     => ['other-services', OtherService::class],
        ];
    }

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'accounting.delete'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        return $user;
    }

    /**
     * Payload that satisfies each module's required fields.
     */
    private function payload(string $slug): array
    {
        $common = [
            'contact_type'  => 'self',
            'currency'      => 'BDT',
            'exchange_rate' => 1,
        ];

        return match ($slug) {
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
        };
    }

    #[DataProvider('modules')]
    public function test_full_crud_and_payment_flow(string $slug, string $modelClass): void
    {
        $this->actingAsUser();

        $this->get("/{$slug}")->assertOk();
        $this->get("/{$slug}/create")->assertOk();

        $this->post("/{$slug}", $this->payload($slug))->assertRedirect();

        $record = $modelClass::firstOrFail();
        $this->assertNotEmpty($record->booking_ref);
        $this->assertGreaterThan(0, (float) $record->total_amount);

        $this->get("/{$slug}/{$record->id}")->assertOk();
        $this->get("/{$slug}/{$record->id}/edit")->assertOk();

        // Partial payment moves the record to "partial"
        $half = round((float) $record->total_amount / 2, 2);
        $this->post("/{$slug}/{$record->id}/payments", [
            'type'           => 'payment',
            'source'         => 'client',
            'amount'         => $half,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-08-06',
        ])->assertRedirect();

        $record->refresh();
        $this->assertSame('partial', $record->payment_status);
        $this->assertEqualsWithDelta($half, $record->due_amount, 0.01);

        // Overpaying is rejected
        $this->post("/{$slug}/{$record->id}/payments", [
            'type'           => 'payment',
            'source'         => 'client',
            'amount'         => $half + 1000,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-08-06',
        ])->assertSessionHasErrors('amount');

        // Settling the balance marks it paid
        $this->post("/{$slug}/{$record->id}/payments", [
            'type'           => 'payment',
            'source'         => 'client',
            'amount'         => $record->due_amount,
            'payment_method' => 'bKash',
            'payment_date'   => '2026-08-07',
        ])->assertRedirect();

        $record->refresh();
        $this->assertSame('paid', $record->payment_status);
        $this->assertEqualsWithDelta(0, $record->due_amount, 0.01);

        // Update keeps the same reference number
        $ref = $record->booking_ref;
        $this->put("/{$slug}/{$record->id}", $this->payload($slug) + ['notes' => 'Updated by test'])
            ->assertRedirect();
        $this->assertSame($ref, $record->refresh()->booking_ref);
        $this->assertSame('Updated by test', $record->notes);

        // Exports
        $this->get("/{$slug}/export/pdf")->assertOk();
        $this->get("/{$slug}/export/excel")->assertOk();

        // Financial history makes deletion unsafe; the record remains intact.
        $this->delete("/{$slug}/{$record->id}")->assertSessionHasErrors('record');
        $this->assertSame(1, $modelClass::count());
        $this->assertSame(2, $record->payments()->count());
    }

    public function test_booking_reference_increments_per_year(): void
    {
        $this->actingAsUser();

        $this->post('/visas', $this->payload('visas'));
        $this->post('/visas', $this->payload('visas'));

        $refs = VisaApplication::orderBy('id')->pluck('booking_ref')->all();
        $year = now()->format('Y');

        $this->assertSame(["VSA-{$year}-0001", "VSA-{$year}-0002"], $refs);
    }

    public function test_attachments_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');
        $this->actingAsUser();

        $this->post('/visas', $this->payload('visas') + [
            'attachments' => [
                UploadedFile::fake()->create('passport.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('bank-statement.pdf', 20, 'application/pdf'),
            ],
        ])->assertRedirect();

        $visa = VisaApplication::firstOrFail();
        $this->assertCount(2, $visa->attachmentPaths());
        foreach ($visa->attachmentPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Removing every file must actually clear them, not fall back to "keep all"
        $paths = $visa->attachmentPaths();
        $this->put("/visas/{$visa->id}", $this->payload('visas') + [
            'removed_attachments' => $paths,
        ])->assertRedirect();

        $this->assertSame([], $visa->refresh()->attachmentPaths());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_refund_entry_reduces_collected_amount(): void
    {
        $this->actingAsUser();

        $this->post('/visas', $this->payload('visas'));
        $visa = VisaApplication::firstOrFail();

        $this->post("/visas/{$visa->id}/payments", [
            'type' => 'payment', 'source' => 'client', 'amount' => 8000,
            'payment_method' => 'Cash', 'payment_date' => '2026-08-06',
        ])->assertRedirect();

        $this->post("/visas/{$visa->id}/payments", [
            'type' => 'refund', 'source' => 'client', 'amount' => 3000,
            'payment_method' => 'Cash', 'payment_date' => '2026-08-08',
        ])->assertRedirect();

        $visa->refresh();
        $this->assertEqualsWithDelta(5000, $visa->total_paid_amount, 0.01);
        $this->assertEqualsWithDelta(3000, (float) $visa->refund_amount, 0.01);
        $this->assertSame('partial', $visa->payment_status);

        // Refunding more than was collected is rejected
        $this->post("/visas/{$visa->id}/payments", [
            'type' => 'refund', 'source' => 'client', 'amount' => 9000,
            'payment_method' => 'Cash', 'payment_date' => '2026-08-08',
        ])->assertSessionHasErrors('amount');
    }
}
