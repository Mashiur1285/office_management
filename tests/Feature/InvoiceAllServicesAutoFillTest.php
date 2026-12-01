<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\HotelBooking;
use App\Models\Invoice;
use App\Models\OtherService;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * One client who buys the whole catalogue: every booking must reach the
 * invoice on its own, with the money already collected against each one
 * counted towards what the invoice says is paid.
 */
class InvoiceAllServicesAutoFillTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.view', 'invoice.update', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Abdul Kadir', 'passport_number' => 'AS1234567']);
    }

    /** Every service the office sells, booked by the one client. */
    private function bookEverything(): array
    {
        $common = [
            'client_id' => $this->client->id, 'contact_type' => 'self', 'currency' => 'BDT',
            'exchange_rate' => 1, 'created_by' => auth()->id(), 'supplier_name' => 'A Supplier',
        ];

        return [
            'air_ticketing' => AirlineTicket::create([
                'client_id' => $this->client->id, 'passenger_name' => 'Abdul Kadir',
                'passport_number' => 'AS1234567', 'airline_name' => 'Biman Bangladesh',
                'flight_number' => 'BG147', 'origin' => 'DAC', 'destination' => 'DXB',
                'flight_date' => '2026-12-15', 'status' => 'confirmed',
                'total_amount' => 45000, 'cost_amount' => 40000, 'created_by' => auth()->id(),
            ]),
            'visa_processing' => VisaApplication::create($common + [
                'applicant_name' => 'Abdul Kadir', 'passport_number' => 'AS1234567',
                'destination_country' => 'Thailand', 'application_date' => '2026-09-01',
                'status' => 'submitted', 'selling_price' => 8000, 'purchase_price' => 6000,
            ]),
            'hotel_booking' => HotelBooking::create($common + [
                'guest_name' => 'Abdul Kadir', 'passport_number' => 'AS1234567',
                'hotel_name' => 'Ambassador', 'check_in' => '2026-12-16', 'check_out' => '2026-12-18',
                'no_of_rooms' => 1, 'cost_per_night' => 2000, 'rate_per_night' => 3000,
                'status' => 'confirmed',
            ]),
            'transport' => TransportBooking::create($common + [
                'passenger_name' => 'Abdul Kadir', 'pickup_location' => 'DAC',
                'pickup_date' => '2026-12-16', 'no_of_vehicles' => 1, 'no_of_days' => 2,
                'cost_per_day' => 1500, 'rate_per_day' => 2500, 'status' => 'confirmed',
            ]),
            'tour_packages' => TourPackage::create($common + [
                'lead_traveller_name' => 'Abdul Kadir', 'passport_number' => 'AS1234567',
                'package_name' => 'Phuket 4D', 'package_type' => 'group_tour',
                'destination_country' => 'Thailand', 'departure_date' => '2026-12-16',
                'return_date' => '2026-12-19', 'adults' => 1, 'children' => 0,
                'cost_per_pax' => 20000, 'price_per_pax' => 30000, 'status' => 'confirmed',
            ]),
            'others' => OtherService::create($common + [
                'service_category' => 'other', 'service_name' => 'Travel Insurance',
                'customer_name' => 'Abdul Kadir', 'passport_number' => 'AS1234567',
                'service_date' => '2026-12-10', 'selling_price' => 5000, 'purchase_price' => 3500,
                'status' => 'completed',
            ]),
        ];
    }

    public function test_every_service_the_client_took_reaches_the_invoice_form(): void
    {
        $this->bookEverything();

        $services = $this->getJson("/invoices/client-services/{$this->client->id}")
            ->assertOk()
            ->json('services');

        $this->assertCount(6, $services, 'All six categories must be offered, not only air tickets.');

        $this->assertEqualsCanonicalizing(
            ['Air Ticketing', 'Visa Processing', 'Hotel Booking', 'Transport', 'Tour Packages', 'Others'],
            array_column($services, 'category_label'),
        );

        foreach ($services as $service) {
            $this->assertGreaterThan(0, $service['total_amount'], "{$service['category_label']} came through with no price.");
            $this->assertFalse($service['is_invoiced'], 'Nothing is billed yet, so every row is free to invoice.');
        }
    }

    public function test_money_already_collected_on_each_booking_is_what_the_invoice_calls_paid(): void
    {
        $bookings = $this->bookEverything();

        // A part payment taken at each counter, before any invoice exists.
        $collected = [
            'air_ticketing' => 20000, 'visa_processing' => 3000, 'hotel_booking' => 2000,
            'transport' => 1000, 'tour_packages' => 10000, 'others' => 5000,
        ];

        foreach ($bookings as $key => $booking) {
            $booking->payments()->save(new Payment([
                'type' => 'payment', 'amount' => $collected[$key],
                'payment_method' => 'cash', 'payment_date' => '2026-09-10',
            ]));
        }

        $services = $this->getJson("/invoices/client-services/{$this->client->id}")
            ->assertOk()
            ->json('services');

        $paidTotal = 0;
        $lines = [];

        foreach ($services as $service) {
            $paidTotal += $service['paid_amount'];
            $lines[] = [
                'source_type' => $service['source_type'],
                'source_id' => $service['source_id'],
                'service_description' => $service['description'],
                'quantity' => 1,
                'unit_price' => $service['unit_price'],
                'discount_type' => 'percent',
                'discount_value' => '',
                'vat_rate' => $service['vat_rate'] ?: '',
            ];
        }

        // This is exactly what the form fills into Paid Amount.
        $this->assertEqualsWithDelta(array_sum($collected), $paidTotal, 0.01);

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'service_category' => 'travel_tourism',
            'service_type' => 'Mixed services', 'terms_type' => 'default',
            'items' => $lines,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertCount(6, $invoice->items, 'Each booking keeps its own line on the invoice.');

        // 45,000 + 8,000 + 6,000 (2 nights) + 5,000 (2 days) + 30,000 + 5,000
        $this->assertEqualsWithDelta(99000, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(array_sum($collected), $invoice->paid_amount, 0.01, 'Counter payments carry into the invoice without being re-entered.');
        $this->assertEqualsWithDelta(99000 - array_sum($collected), $invoice->due_amount, 0.01);
    }

    /** A booking already on an invoice must not quietly join a second one. */
    public function test_a_booking_already_billed_is_left_out_of_the_next_invoice(): void
    {
        $bookings = $this->bookEverything();
        $ticket = $bookings['air_ticketing'];

        $this->post('/invoices', [
            'client_id' => $this->client->id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 45000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();

        $services = collect($this->getJson("/invoices/client-services/{$this->client->id}")->json('services'));

        $billed = $services->firstWhere('category_label', 'Air Ticketing');
        $this->assertTrue($billed['is_invoiced']);
        $this->assertNotEmpty($billed['invoices'][0]['invoice_no'] ?? null, 'The row names the invoice that already bills it.');

        $this->assertCount(5, $services->where('is_invoiced', false), 'The other five are still free to bill.');
    }
}
