<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\VisaApplication;
use App\Services\ClientAccountSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Visa and the other service modules price the same way an air ticket does:
 * price, cost and VAT are set on the payment screen until an invoice exists.
 */
class ServicePaymentPricingTest extends TestCase
{
    use RefreshDatabase;

    private VisaApplication $visa;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.view', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $client = Client::create(['name' => 'Shifat', 'passport_number' => 'VS1234567']);

        // As the booking form leaves it when no price was typed.
        $this->visa = VisaApplication::create([
            'client_id' => $client->id, 'applicant_name' => 'Shifat', 'passport_number' => 'VS1234567',
            'no_of_applicants' => 1, 'destination_country' => 'Thailand', 'visa_type' => 'tourist',
            'entry_type' => 'single', 'processing_type' => 'normal', 'application_date' => '2026-09-01',
            'status' => 'submitted', 'contact_type' => 'self', 'currency' => 'BDT', 'exchange_rate' => 1,
            'created_by' => $user->id,
        ]);
    }

    private function pay(array $overrides = [])
    {
        return $this->post('/visas/payments', array_merge([
            'record_id'      => $this->visa->id,
            'total_amount'   => 8000,
            'cost_amount'    => 5000,
            'vat_rate'       => 5,
            'amount'         => 4000,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-09-18',
        ], $overrides));
    }

    private function balance(): array
    {
        return app(ClientAccountSummary::class)->balanceFor($this->visa->refresh());
    }

    public function test_price_cost_and_vat_are_set_on_the_payment_screen(): void
    {
        $this->pay()->assertSessionHasNoErrors();

        $this->visa->refresh();
        $this->assertEqualsWithDelta(8000, $this->visa->total_amount, 0.01);
        $this->assertEqualsWithDelta(5000, $this->visa->purchase_price, 0.01);
        $this->assertEqualsWithDelta(5, $this->visa->vat_rate, 0.01);
    }

    /** Staff price a booking and leave the whole amount due, without taking money. */
    public function test_a_price_can_be_saved_with_zero_paid_leaving_the_full_amount_due(): void
    {
        $this->pay(['vat_rate' => 0, 'amount' => 0])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'No payment recorded'));

        $this->assertSame(0, $this->visa->payments()->count(), 'A zero pay must not create a payment row.');
        $this->assertEqualsWithDelta(8000, $this->balance()['due'], 0.01);
    }

    /** The booking picker shows who still owes, so each row carries its due and paid. */
    public function test_the_booking_list_carries_each_bookings_due_and_paid(): void
    {
        $this->pay(['vat_rate' => 0])->assertSessionHasNoErrors();

        $this->get('/visas/payments')
            ->assertOk()
            ->assertInertia(function ($page) {
                $row = collect($page->toArray()['props']['records'])->firstWhere('id', $this->visa->id);

                $this->assertEqualsWithDelta(8000, $row['total_amount'], 0.01);
                $this->assertEqualsWithDelta(4000, $row['paid_amount'], 0.01);
                $this->assertEqualsWithDelta(4000, $row['due_amount'], 0.01);
            });
    }

    public function test_the_price_cannot_drop_below_what_was_already_collected(): void
    {
        $this->pay(['vat_rate' => 0])->assertSessionHasNoErrors();

        $this->pay(['total_amount' => 3000, 'vat_rate' => 0, 'amount' => 0])->assertSessionHasErrors('total_amount');

        $this->assertEqualsWithDelta(8000, $this->visa->refresh()->total_amount, 0.01, 'The rejected price must roll back.');
    }

    public function test_vat_is_owed_on_top_of_the_price(): void
    {
        $this->pay()->assertSessionHasNoErrors();

        $balance = $this->balance();
        $this->assertEqualsWithDelta(400, $balance['vat_amount'], 0.01);
        $this->assertEqualsWithDelta(8400, $balance['payable'], 0.01);
        $this->assertEqualsWithDelta(4400, $balance['due'], 0.01);
    }

    public function test_a_price_less_booking_can_take_its_first_payment(): void
    {
        // Before this the due was 0 and the payment was refused outright.
        $this->pay(['amount' => 8400])->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'fully paid'));
    }

    public function test_more_than_the_price_with_vat_is_refused(): void
    {
        $this->pay(['amount' => 8401])->assertSessionHasErrors('amount');
        $this->assertSame(0, $this->visa->payments()->count());
    }

    public function test_the_payment_page_reports_the_figures(): void
    {
        $this->pay(['amount' => 1000])->assertSessionHasNoErrors();

        $this->get("/visas/payments?record_id={$this->visa->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedRecord.fare_amount', 8000)
                ->where('selectedRecord.vat_rate', 5)
                ->where('selectedRecord.vat_amount', 400)
                ->where('selectedRecord.fare_with_vat', 8400)
                ->where('selectedRecord.due_amount', 7400));
    }

    public function test_the_invoice_is_offered_the_net_price_and_vat_rate(): void
    {
        $this->pay(['amount' => 1000])->assertSessionHasNoErrors();

        $service = collect($this->getJson("/invoices/client-services/{$this->visa->client_id}")->json('services'))
            ->firstWhere('source_type', 'visa_application');

        $this->assertEqualsWithDelta(8000, $service['unit_price'], 0.01);
        $this->assertEqualsWithDelta(5, $service['vat_rate'], 0.01);
    }

    public function test_invoicing_leaves_the_due_unchanged(): void
    {
        $this->pay()->assertSessionHasNoErrors();
        $dueBefore = $this->balance()['due'];

        $this->post('/invoices', [
            'client_id' => $this->visa->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Visa', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'visa_application', 'source_id' => $this->visa->id,
                'service_description' => 'Visa Processing', 'quantity' => 1,
                'unit_price' => 8000, 'discount_type' => 'percent', 'vat_rate' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(8400, Invoice::sole()->total_amount, 0.01);
        $this->assertEqualsWithDelta($dueBefore, $this->balance()['due'], 0.01);
    }

    /**
     * The booking owns its price for good: the invoice only repeats it, so a
     * correction made here reaches the invoice that already bills it.
     */
    public function test_a_price_corrected_after_invoicing_carries_into_the_invoice(): void
    {
        $this->pay(['amount' => 1000])->assertSessionHasNoErrors();

        $this->post('/invoices', [
            'client_id' => $this->visa->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Visa', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'visa_application', 'source_id' => $this->visa->id,
                'service_description' => 'Visa Processing', 'quantity' => 1,
                'unit_price' => 8000, 'discount_type' => 'percent', 'vat_rate' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $this->pay(['total_amount' => 9000, 'vat_rate' => 15, 'amount' => 100])->assertSessionHasNoErrors();

        $this->visa->refresh();
        $this->assertEqualsWithDelta(9000, $this->visa->total_amount, 0.01);
        $this->assertEqualsWithDelta(15, $this->visa->vat_rate, 0.01);

        $line = \App\Models\Invoice::sole()->items->first();
        $this->assertEqualsWithDelta(9000, $line->unit_price, 0.01, 'The invoice line follows the booking.');
        $this->assertEqualsWithDelta(15, $line->vat_rate, 0.01);
    }

    public function test_a_vat_rate_above_a_hundred_percent_is_refused(): void
    {
        $this->pay(['vat_rate' => 150])->assertSessionHasErrors('vat_rate');
    }
}
