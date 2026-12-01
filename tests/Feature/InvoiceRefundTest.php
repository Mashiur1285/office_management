<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CostOfSale;
use App\Models\CreditNote;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\OtherService;
use App\Models\Payment;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Money given back after an invoice was issued. The invoice itself is never
 * edited — a credit note records what was returned, line by line.
 */
class InvoiceRefundTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.update', 'invoice.view', 'accounting.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $this->client = Client::create(['name' => 'Maisha Tasnim', 'passport_number' => 'RF1234567']);
    }

    /** Four bookings on one client: 10,000 + 8,000 + 6,000 + 4,000 = 28,000. */
    private function bookings(): array
    {
        $common = ['client_id' => $this->client->id, 'contact_type' => 'self', 'currency' => 'BDT', 'exchange_rate' => 1, 'created_by' => auth()->id()];

        $ticket = AirlineTicket::create([
            'client_id' => $this->client->id, 'passenger_name' => 'Maisha Tasnim', 'passport_number' => 'RF1234567',
            'airline_name' => 'Biman Bangladesh', 'flight_number' => 'BG147', 'origin' => 'DAC', 'destination' => 'DXB',
            'flight_date' => '2026-12-15', 'status' => 'confirmed', 'total_amount' => 10000, 'cost_amount' => 8000,
            'created_by' => auth()->id(),
        ]);

        $visa = VisaApplication::create($common + [
            'applicant_name' => 'Maisha Tasnim', 'passport_number' => 'RF1234567', 'no_of_applicants' => 1,
            'destination_country' => 'Thailand', 'visa_type' => 'tourist', 'entry_type' => 'single',
            'processing_type' => 'normal', 'application_date' => '2026-08-01', 'status' => 'submitted',
            'selling_price' => 8000, 'purchase_price' => 5000,
        ]);

        $other = OtherService::create($common + [
            'service_category' => 'student_counseling', 'service_name' => 'Admission', 'customer_name' => 'Maisha Tasnim',
            'passport_number' => 'RF1234567', 'no_of_persons' => 1, 'service_date' => '2026-08-05',
            'selling_price' => 6000, 'purchase_price' => 3000,
        ]);

        $transport = TransportBooking::create($common + [
            'passenger_name' => 'Maisha Tasnim', 'no_of_passengers' => 2, 'service_type' => 'airport_pickup',
            'transport_type' => 'microbus', 'no_of_vehicles' => 1, 'no_of_days' => 1,
            'pickup_location' => 'DAC', 'pickup_date' => '2026-09-20',
            'rate_per_day' => 4000, 'cost_per_day' => 2500,
        ]);

        return compact('ticket', 'visa', 'other', 'transport');
    }

    /** Invoice all four, then collect the full 28,000 against each booking. */
    private function invoiceAndCollect(array $b): Invoice
    {
        $line = fn (string $alias, $record, float $price, string $label) => [
            'source_type' => $alias, 'source_id' => $record->id, 'service_description' => $label,
            'quantity' => 1, 'unit_price' => $price, 'discount_type' => 'percent',
        ];

        $this->post('/invoices', [
            'client_id' => $this->client->id,
            'service_category' => 'travel_tourism',
            'service_type' => 'Mixed services',
            'terms_type' => 'default',
            'items' => [
                $line('airline_ticket', $b['ticket'], 10000, 'Air Ticket — BG147'),
                $line('visa_application', $b['visa'], 8000, 'Visa Processing — Thailand'),
                $line('other_service', $b['other'], 6000, 'Student counselling'),
                $line('transport_booking', $b['transport'], 4000, 'Airport pickup'),
            ],
        ])->assertRedirect();

        foreach ([[$b['ticket'], 10000], [$b['visa'], 8000], [$b['other'], 6000], [$b['transport'], 4000]] as [$record, $amount]) {
            $record->payments()->create([
                'type' => 'payment', 'amount' => $amount,
                'payment_method' => 'cash', 'payment_date' => '2026-08-20',
            ]);
        }

        $invoice = Invoice::sole();
        app(\App\Services\InvoicePaymentSync::class)->sync($invoice);

        return $invoice->refresh();
    }

    /** Refund the two service lines, keeping 1,000 on the counselling. */
    private function refundTwoLines(Invoice $invoice, array $b, float $refundNow = 9000)
    {
        $items = $invoice->items->keyBy(fn ($item) => $item->source_type . '#' . $item->source_id);

        return $this->post("/invoices/{$invoice->id}/refund", [
            'credit_date' => '2026-09-01',
            'reason'      => 'Customer cancelled counselling and transport',
            'lines'       => [
                ['invoice_item_id' => $items['other_service#' . $b['other']->id]->id, 'amount' => 6000, 'charge' => 1000],
                ['invoice_item_id' => $items['transport_booking#' . $b['transport']->id]->id, 'amount' => 4000, 'charge' => 0],
            ],
            'refund_amount'  => $refundNow,
            'payment_method' => 'Cash',
            'payment_date'   => '2026-09-01',
        ]);
    }

    public function test_two_of_four_lines_can_be_refunded_with_a_cancellation_charge(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->assertEqualsWithDelta(28000, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(28000, $invoice->paid_amount, 0.01);

        $this->refundTwoLines($invoice, $b)->assertRedirect();

        $note = CreditNote::sole();
        $this->assertSame('CN-2026-0001', $note->credit_note_no);
        $this->assertEqualsWithDelta(10000, $note->selected_amount, 0.01);
        $this->assertEqualsWithDelta(1000, $note->charge_amount, 0.01);
        $this->assertEqualsWithDelta(9000, $note->total_amount, 0.01, 'The customer gets back what was selected less the charge.');
        $this->assertEqualsWithDelta(9000, $note->refunded_amount, 0.01);
        $this->assertCount(2, $note->items);

        $invoice->refresh();
        $this->assertEqualsWithDelta(28000, $invoice->total_amount, 0.01, 'The issued invoice is never rewritten.');
        $this->assertEqualsWithDelta(9000, $invoice->credited_amount, 0.01);
        $this->assertEqualsWithDelta(19000, $invoice->net_receivable, 0.01);
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01, 'Paid 28,000, got 9,000 back, owed 19,000 — settled.');
        $this->assertSame('paid', $invoice->payment_status);
    }

    public function test_only_the_refunded_bookings_are_cancelled(): void
    {
        $b = $this->bookings();
        $this->refundTwoLines($this->invoiceAndCollect($b), $b)->assertRedirect();

        $this->assertSame('cancelled', $b['other']->refresh()->status);
        $this->assertSame('cancelled', $b['transport']->refresh()->status);

        $this->assertSame('confirmed', $b['ticket']->refresh()->status, 'The untouched ticket keeps running.');
        $this->assertSame('submitted', $b['visa']->refresh()->status);
    }

    public function test_the_money_goes_back_against_the_bookings_it_came_from(): void
    {
        $b = $this->bookings();
        $this->refundTwoLines($this->invoiceAndCollect($b), $b)->assertRedirect();

        $refundOf = fn ($record) => (float) $record->payments()->where('type', 'refund')->sum('amount');

        $this->assertEqualsWithDelta(5000, $refundOf($b['other']), 0.01, 'Six thousand less the 1,000 kept.');
        $this->assertEqualsWithDelta(4000, $refundOf($b['transport']), 0.01);
        $this->assertEqualsWithDelta(0, $refundOf($b['ticket']), 0.01);
        $this->assertEqualsWithDelta(0, $refundOf($b['visa']), 0.01);
    }

    public function test_the_ledger_reverses_the_revenue_that_was_given_back(): void
    {
        $b = $this->bookings();
        $this->refundTwoLines($this->invoiceAndCollect($b), $b)->assertRedirect();

        // 28,000 booked, 9,000 reversed — the 1,000 kept stays earned.
        $this->assertEqualsWithDelta(19000, IncomeEntry::sum('amount'), 0.01);

        $reversal = IncomeEntry::where('source_type', 'credit_note')->sole();
        $this->assertEqualsWithDelta(-9000, $reversal->amount, 0.01);

        // Supplier cost of the two cancelled bookings comes back out: 3,000 + 2,500.
        $costReversal = CostOfSale::where('source_type', 'credit_note')->sole();
        $this->assertEqualsWithDelta(-5500, $costReversal->amount, 0.01);
        $this->assertEqualsWithDelta(13000, CostOfSale::sum('amount'), 0.01);
    }

    public function test_the_refund_form_offers_each_line_with_what_is_left_on_it(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->get("/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Invoices/Refund')
                ->where('invoice.invoice_no', $invoice->invoice_no)
                ->has('invoice.items', 4)
                ->where('invoice.items.0.refundable', 10000));
    }

    public function test_the_form_shows_what_is_left_after_a_partial_refund(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);
        $this->refundTwoLines($invoice, $b)->assertRedirect();

        $this->get("/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertInertia(function ($page) {
                $items = collect($page->toArray()['props']['invoice']['items']);

                $counselling = $items->firstWhere('service_description', 'Student counselling');
                $this->assertEqualsWithDelta(6000, $counselling['credited'], 0.01);
                $this->assertEqualsWithDelta(0, $counselling['refundable'], 0.01, 'Nothing is left on a line already given back.');

                $ticket = $items->firstWhere('service_description', 'Air Ticket — BG147');
                $this->assertEqualsWithDelta(10000, $ticket['refundable'], 0.01);
            });
    }

    public function test_the_invoice_list_reports_what_has_been_credited(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->get('/invoices')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('invoices.0.credited_amount', 0));

        $this->refundTwoLines($invoice, $b)->assertRedirect();

        $this->get('/invoices')
            ->assertOk()
            ->assertInertia(function ($page) {
                $row = $page->toArray()['props']['invoices'][0];

                $this->assertEqualsWithDelta(28000, $row['total_amount'], 0.01);
                $this->assertEqualsWithDelta(9000, $row['credited_amount'], 0.01);
            });
    }

    public function test_a_ticket_with_no_cancellation_policy_suggests_no_charge(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        // The flight has already departed and no policy was ever recorded.
        $b['ticket']->forceFill(['flight_date' => now()->subDays(3)])->save();

        $this->get("/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertInertia(function ($page) {
                $ticket = collect($page->toArray()['props']['invoice']['items'])
                    ->firstWhere('service_description', 'Air Ticket — BG147');

                $this->assertEqualsWithDelta(0, $ticket['suggested_charge'], 0.01,
                    'An unknown policy must never be read as "keep everything".');
            });
    }

    public function test_a_recorded_policy_is_offered_as_a_suggestion(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $b['ticket']->forceFill([
            'flight_date' => now()->addDays(5),
            'partial_cancellation_percent' => 25,
        ])->save();

        $this->get("/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertInertia(function ($page) {
                $ticket = collect($page->toArray()['props']['invoice']['items'])
                    ->firstWhere('service_description', 'Air Ticket — BG147');

                // A quarter of the 10,000 line.
                $this->assertEqualsWithDelta(2500, $ticket['suggested_charge'], 0.01);
            });
    }

    public function test_a_departed_flight_under_a_no_refund_rule_suggests_the_whole_fare(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $b['ticket']->forceFill([
            'flight_date' => now()->subDay(),
            'no_refund_hours' => 24,
        ])->save();

        $this->get("/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertInertia(function ($page) {
                $ticket = collect($page->toArray()['props']['invoice']['items'])
                    ->firstWhere('service_description', 'Air Ticket — BG147');

                $this->assertEqualsWithDelta(10000, $ticket['suggested_charge'], 0.01);
            });
    }

    public function test_a_credit_note_pdf_is_produced(): void
    {
        $b = $this->bookings();
        $this->refundTwoLines($this->invoiceAndCollect($b), $b)->assertRedirect();

        $response = $this->get('/credit-notes/' . CreditNote::sole()->id . '/pdf');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_a_refund_shows_up_everywhere_the_money_is_reported(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->refundTwoLines($invoice, $b)->assertRedirect();

        // Dashboard sales: 28,000 sold less the 9,000 given back.
        $sales = DB::table('invoices')->selectRaw('COALESCE(SUM(total_amount - credited_amount),0) as net')->value('net');
        $this->assertEqualsWithDelta(19000, $sales, 0.01);

        // Accounting agrees, and the 1,000 charge stays earned.
        $this->assertEqualsWithDelta(19000, IncomeEntry::sum('amount'), 0.01);

        // The money movement itself is on the refund report.
        $this->assertEqualsWithDelta(9000, Payment::where('type', 'refund')->sum('amount'), 0.01);

        // The invoice document is untouched; only the credit is recorded.
        $invoice->refresh();
        $this->assertEqualsWithDelta(28000, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(9000, $invoice->credited_amount, 0.01);
    }

    public function test_a_refunded_booking_is_no_longer_asked_to_pay(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);
        $this->refundTwoLines($invoice, $b)->assertRedirect();

        $summary = app(\App\Services\ClientAccountSummary::class);

        // Transport was refunded in full: nothing is owed on it any more.
        $transport = $summary->balanceFor($b['transport']->refresh());
        $this->assertEqualsWithDelta(0, $transport['payable'], 0.01);
        $this->assertEqualsWithDelta(0, $transport['due'], 0.01);

        // Counselling kept a 1,000 charge, which the customer had already paid.
        $other = $summary->balanceFor($b['other']->refresh());
        $this->assertEqualsWithDelta(1000, $other['payable'], 0.01);
        $this->assertEqualsWithDelta(1000, $other['paid'], 0.01);
        $this->assertEqualsWithDelta(0, $other['due'], 0.01);

        // The untouched ticket still stands at its full value.
        $this->assertEqualsWithDelta(10000, $summary->balanceFor($b['ticket']->refresh())['payable'], 0.01);
    }

    public function test_the_outstanding_dues_report_drops_a_refunded_booking(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);
        $this->refundTwoLines($invoice, $b)->assertRedirect();

        $this->get('/reports/outstanding-dues')
            ->assertOk()
            ->assertInertia(function ($page) use ($b) {
                $accounts = collect($page->toArray()['props']['due_accounts']);

                $this->assertNull(
                    $accounts->firstWhere('record_id', $b['transport']->id),
                    'A fully refunded booking owes nothing, so it leaves the dues report.'
                );
            });
    }

    public function test_a_line_cannot_be_refunded_twice(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->refundTwoLines($invoice, $b)->assertRedirect();
        $this->refundTwoLines($invoice->refresh(), $b, 0)->assertSessionHasErrors();

        $this->assertSame(1, CreditNote::count(), 'The second attempt must not create another credit note.');
        $this->assertEqualsWithDelta(9000, $invoice->refresh()->credited_amount, 0.01);
    }

    public function test_a_credit_can_be_granted_without_returning_the_money_yet(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);

        $this->refundTwoLines($invoice, $b, 0)->assertRedirect();

        $note = CreditNote::sole();
        $this->assertEqualsWithDelta(9000, $note->total_amount, 0.01);
        $this->assertEqualsWithDelta(0, $note->refunded_amount, 0.01);
        $this->assertEqualsWithDelta(9000, $note->unrefunded_amount, 0.01);

        // Nothing was handed over, so the invoice is overpaid by that much.
        $this->assertEqualsWithDelta(19000, $invoice->refresh()->net_receivable, 0.01);
        $this->assertEqualsWithDelta(0, $invoice->due_amount, 0.01);
    }

    public function test_more_cannot_be_refunded_than_was_collected(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);
        $items = $invoice->items->keyBy(fn ($item) => $item->source_type . '#' . $item->source_id);

        $this->post("/invoices/{$invoice->id}/refund", [
            'lines'         => [['invoice_item_id' => $items['other_service#' . $b['other']->id]->id, 'amount' => 6000, 'charge' => 0]],
            'refund_amount' => 50000,
        ])->assertSessionHasErrors('refund_amount');

        $this->assertSame(0, CreditNote::count());
    }

    public function test_a_charge_larger_than_the_line_is_refused(): void
    {
        $b = $this->bookings();
        $invoice = $this->invoiceAndCollect($b);
        $items = $invoice->items->keyBy(fn ($item) => $item->source_type . '#' . $item->source_id);

        $this->post("/invoices/{$invoice->id}/refund", [
            'lines' => [['invoice_item_id' => $items['other_service#' . $b['other']->id]->id, 'amount' => 6000, 'charge' => 9000]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, CreditNote::count());
    }
}
