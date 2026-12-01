<?php

namespace Tests\Feature;

use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\User;
use App\Services\ClientAccountSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The ticket form carries no price or cost, so the payment screen is where an
 * uninvoiced ticket gets them. Once invoiced, the invoice owns the figures.
 */
class AirlineTicketPaymentPricingTest extends TestCase
{
    use RefreshDatabase;

    private AirlineTicket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['invoice.add', 'invoice.update', 'invoice.view', 'accounting.view', 'accounting.add'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);

        $client = Client::create(['name' => 'Shifat', 'passport_number' => 'SH1234567']);

        // As the ticket form leaves it: no price, no cost.
        $this->ticket = AirlineTicket::create([
            'client_id' => $client->id, 'passenger_name' => 'Shifat', 'passport_number' => 'SH1234567',
            'airline_name' => 'Air Arabia', 'flight_number' => 'G9-101', 'origin' => 'SYD', 'destination' => 'BAH',
            'flight_date' => '2026-09-18', 'status' => 'confirmed', 'created_by' => $user->id,
        ]);
    }

    private function pay(array $overrides = [])
    {
        return $this->post('/airline-tickets/payments', array_merge([
            'airline_ticket_id' => $this->ticket->id,
            'total_amount'      => 10000,
            'cost_amount'       => 7000,
            'amount'            => 4000,
            'payment_method'    => 'Cash',
            'payment_date'      => '2026-09-16',
        ], $overrides));
    }

    public function test_price_and_cost_are_set_on_the_payment_screen(): void
    {
        $this->pay()->assertSessionHasNoErrors();

        $this->ticket->refresh();
        $this->assertEqualsWithDelta(10000, $this->ticket->total_amount, 0.01);
        $this->assertEqualsWithDelta(7000, $this->ticket->cost_amount, 0.01);

        $balance = app(ClientAccountSummary::class)->balanceFor($this->ticket);
        $this->assertEqualsWithDelta(4000, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(6000, $balance['due'], 0.01, 'The new price counts straight away.');
    }

    public function test_a_price_less_ticket_can_take_its_first_payment_in_the_same_step(): void
    {
        // Before this, due was 0 and the payment was refused outright.
        $this->pay(['amount' => 10000])->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'fully paid'));
    }

    /**
     * A ticket nobody has priced yet owes 0 because it has no price, not
     * because it was settled. Saying "already paid" there sends the user
     * looking for a payment that does not exist.
     */
    public function test_an_unpriced_ticket_is_told_to_set_a_price_not_that_it_is_paid(): void
    {
        $this->pay(['total_amount' => null, 'cost_amount' => null, 'amount' => 5000])
            ->assertSessionHas('errors', function ($errors) {
                $message = $errors->first('amount');

                $this->assertStringContainsString('Set the ticket price first', $message);
                $this->assertStringNotContainsString('no due amount left', $message);

                return true;
            });
    }

    /** The payment page must not look settled before a price exists. */
    public function test_a_fresh_ticket_reports_nothing_billed_and_nothing_paid(): void
    {
        $this->get("/airline-tickets/payments?ticket_id={$this->ticket->id}")
            ->assertOk()
            ->assertInertia(function ($page) {
                $page->where('selectedTicket.invoiced_amount', null);

                $ticket = $page->toArray()['props']['selectedTicket'];
                foreach (['credited_amount', 'paid_amount', 'fare_amount'] as $field) {
                    $this->assertEqualsWithDelta(0, $ticket[$field], 0.01, "{$field} should be zero on a fresh ticket.");
                }
            });
    }

    /** Staff price a ticket and leave the whole amount due, without taking money. */
    public function test_a_price_can_be_saved_with_zero_paid_leaving_the_full_amount_due(): void
    {
        $this->pay(['total_amount' => 5000, 'amount' => 0])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'No payment recorded'));

        $this->ticket->refresh();
        $this->assertEqualsWithDelta(5000, $this->ticket->total_amount, 0.01);
        $this->assertSame(0, $this->ticket->payments()->count(), 'A zero pay must not create a payment row.');

        $balance = app(ClientAccountSummary::class)->balanceFor($this->ticket);
        $this->assertEqualsWithDelta(5000, $balance['due'], 0.01);
    }

    public function test_zero_paid_with_no_price_asks_for_one_or_the_other(): void
    {
        $this->pay(['total_amount' => '', 'cost_amount' => '', 'amount' => 0])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, $this->ticket->payments()->count());
    }

    public function test_the_price_cannot_drop_below_what_was_already_collected(): void
    {
        $this->pay(['total_amount' => 10000, 'amount' => 4000])->assertSessionHasNoErrors();

        $this->pay(['total_amount' => 3000, 'amount' => 0])->assertSessionHasErrors('total_amount');

        $this->assertEqualsWithDelta(10000, $this->ticket->refresh()->total_amount, 0.01, 'The rejected price must roll back.');
    }

    /** The ticket picker shows who still owes, so each row carries its due and paid. */
    public function test_the_ticket_list_carries_each_tickets_due_and_paid(): void
    {
        $this->pay()->assertSessionHasNoErrors();

        $this->get('/airline-tickets/payments')
            ->assertOk()
            ->assertInertia(function ($page) {
                $row = collect($page->toArray()['props']['tickets'])->firstWhere('id', $this->ticket->id);

                $this->assertEqualsWithDelta(10000, $row['payable_amount'], 0.01);
                $this->assertEqualsWithDelta(4000, $row['paid_amount'], 0.01);
                $this->assertEqualsWithDelta(6000, $row['due_amount'], 0.01);
                $this->assertFalse($row['is_invoiced']);
            });
    }

    public function test_the_payment_still_cannot_exceed_the_new_price(): void
    {
        $this->pay(['amount' => 12000])->assertSessionHasErrors('amount');
        $this->assertSame(0, $this->ticket->payments()->count());
    }

    public function test_price_can_be_corrected_on_a_later_payment_until_invoiced(): void
    {
        $this->pay()->assertSessionHasNoErrors();
        $this->pay(['total_amount' => 12000, 'amount' => 1000])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(12000, $this->ticket->refresh()->total_amount, 0.01);
    }

    /**
     * The ticket owns its price for good: the invoice only repeats it, so a
     * correction made here reaches the invoice that already bills it.
     */
    public function test_a_price_corrected_after_invoicing_carries_into_the_invoice(): void
    {
        $this->pay()->assertSessionHasNoErrors();

        $this->post('/invoices', [
            'client_id' => $this->ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $this->ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 10000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();

        $this->pay(['total_amount' => 12000, 'cost_amount' => 8000, 'amount' => 1000])->assertSessionHasNoErrors();

        $this->ticket->refresh();
        $this->assertEqualsWithDelta(12000, $this->ticket->total_amount, 0.01);
        $this->assertEqualsWithDelta(8000, $this->ticket->cost_amount, 0.01);

        $invoice = \App\Models\Invoice::sole();
        $this->assertEqualsWithDelta(12000, $invoice->items->first()->unit_price, 0.01, 'The invoice line follows the ticket.');
        $this->assertEqualsWithDelta(12000, $invoice->total_amount, 0.01, 'And so does what the customer owes.');
    }

    private function ticketForm(array $overrides = []): array
    {
        return array_merge([
            'passenger_name' => 'Rafi', 'passport_number' => 'RF7654321',
            'airline_name' => 'Air Arabia', 'flight_number' => 'G9-102',
            'origin' => 'DAC', 'destination' => 'SHJ', 'flight_date' => '2026-10-01',
            'status' => 'confirmed', 'total_amount' => '15000',
        ], $overrides);
    }

    public function test_a_price_entered_on_the_ticket_is_waiting_on_the_payment_screen(): void
    {
        $this->post('/airline-tickets', $this->ticketForm())->assertSessionHasNoErrors();
        $ticket = AirlineTicket::where('passport_number', 'RF7654321')->sole();

        $this->assertEqualsWithDelta(15000, $ticket->total_amount, 0.01);

        $this->get("/airline-tickets/payments?ticket_id={$ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedTicket.fare_amount', 15000)
                ->where('selectedTicket.due_amount', 15000));
    }

    public function test_the_ticket_price_can_be_changed_until_invoiced(): void
    {
        $this->post('/airline-tickets', $this->ticketForm())->assertSessionHasNoErrors();
        $ticket = AirlineTicket::where('passport_number', 'RF7654321')->sole();

        $this->put("/airline-tickets/{$ticket->id}", $this->ticketForm(['total_amount' => '16000']))
            ->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(16000, $ticket->refresh()->total_amount, 0.01);

        $this->get("/airline-tickets/{$ticket->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('priceLockedBy', null));
    }

    public function test_after_invoicing_the_ticket_form_cannot_change_the_price(): void
    {
        $this->post('/airline-tickets', $this->ticketForm())->assertSessionHasNoErrors();
        $ticket = AirlineTicket::where('passport_number', 'RF7654321')->sole();

        $this->post('/invoices', [
            'client_id' => $ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 15000, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();

        $this->get("/airline-tickets/{$ticket->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('priceLockedBy', fn ($no) => str_starts_with((string) $no, 'INV-')));

        $this->put("/airline-tickets/{$ticket->id}", $this->ticketForm(['total_amount' => '99999']))
            ->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(15000, $ticket->refresh()->total_amount, 0.01, 'The invoice owns the price now.');
    }

    public function test_vat_is_added_on_top_of_the_price_and_owed_by_the_customer(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 5000])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(5, $this->ticket->refresh()->vat_rate, 0.01);

        $balance = app(ClientAccountSummary::class)->balanceFor($this->ticket);
        $this->assertEqualsWithDelta(500, $balance['vat_amount'], 0.01);
        $this->assertEqualsWithDelta(10500, $balance['payable'], 0.01);
        $this->assertEqualsWithDelta(5500, $balance['due'], 0.01);
    }

    public function test_the_full_amount_with_vat_can_be_collected_but_no_more(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 10501])->assertSessionHasErrors('amount');
        $this->pay(['vat_rate' => 5, 'amount' => 10500])->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'fully paid'));
    }

    public function test_the_payment_page_reports_the_vat_figures(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 1000])->assertSessionHasNoErrors();

        $this->get("/airline-tickets/payments?ticket_id={$this->ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedTicket.vat_rate', 5)
                ->where('selectedTicket.vat_amount', 500)
                ->where('selectedTicket.fare_with_vat', 10500)
                ->where('selectedTicket.due_amount', 9500));
    }

    public function test_the_invoice_is_offered_the_net_price_and_vat_rate_so_vat_is_not_counted_twice(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 1000])->assertSessionHasNoErrors();

        $service = collect($this->getJson("/invoices/client-services/{$this->ticket->client_id}")->json('services'))
            ->firstWhere('source_type', 'airline_ticket');

        $this->assertEqualsWithDelta(10000, $service['unit_price'], 0.01);
        $this->assertEqualsWithDelta(5, $service['vat_rate'], 0.01);
    }

    public function test_invoicing_with_the_carried_vat_leaves_the_due_unchanged(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 5000])->assertSessionHasNoErrors();
        $dueBefore = app(ClientAccountSummary::class)->balanceFor($this->ticket->refresh())['due'];

        // What the invoice form sends after auto-filling the line.
        $this->post('/invoices', [
            'client_id' => $this->ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $this->ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 10000, 'discount_type' => 'percent', 'vat_rate' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $invoice = \App\Models\Invoice::sole();
        $this->assertEqualsWithDelta(10500, $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(500, $invoice->vat_amount, 0.01);

        $after = app(ClientAccountSummary::class)->balanceFor($this->ticket->refresh());
        $this->assertEqualsWithDelta($dueBefore, $after['due'], 0.01, 'Invoicing must not change what the customer owes.');
        $this->assertEqualsWithDelta(0, $after['discount'], 0.01, 'VAT on the invoice is not a discount or a surcharge.');
    }

    public function test_a_vat_rate_corrected_after_invoicing_carries_into_the_invoice(): void
    {
        $this->pay(['vat_rate' => 5, 'amount' => 1000])->assertSessionHasNoErrors();

        $this->post('/invoices', [
            'client_id' => $this->ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $this->ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => 10000, 'discount_type' => 'percent', 'vat_rate' => 5,
            ]],
        ])->assertSessionHasNoErrors();

        $this->pay(['vat_rate' => 15, 'amount' => 100])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(15, $this->ticket->refresh()->vat_rate, 0.01);
        $this->assertEqualsWithDelta(
            15,
            \App\Models\Invoice::sole()->items->first()->vat_rate,
            0.01,
            'The invoice carries the corrected rate.'
        );
    }

    public function test_a_vat_rate_above_a_hundred_percent_is_refused(): void
    {
        $this->pay(['vat_rate' => 150])->assertSessionHasErrors('vat_rate');
    }

    private function invoiceTicket(float $unitPrice): void
    {
        $this->post('/invoices', [
            'client_id' => $this->ticket->client_id, 'service_category' => 'travel_tourism',
            'service_type' => 'Air Ticket', 'terms_type' => 'default',
            'items' => [[
                'source_type' => 'airline_ticket', 'source_id' => $this->ticket->id,
                'service_description' => 'Air Ticketing', 'quantity' => 1,
                'unit_price' => $unitPrice, 'discount_type' => 'percent',
            ]],
        ])->assertSessionHasNoErrors();
    }

    public function test_an_invoice_that_bills_nothing_leaves_nothing_to_collect(): void
    {
        $this->pay(['amount' => 1000])->assertSessionHasNoErrors();
        $this->invoiceTicket(0);

        $balance = app(ClientAccountSummary::class)->balanceFor($this->ticket->refresh());
        $this->assertEqualsWithDelta(0, $balance['payable'], 0.01);
        $this->assertEqualsWithDelta(0, $balance['due'], 0.01);

        // The page must be able to say why, rather than showing a bare zero.
        $this->get("/airline-tickets/payments?ticket_id={$this->ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedTicket.fare_amount', 10000)
                ->where('selectedTicket.invoiced_amount', 0)
                ->where('selectedTicket.credited_amount', 0)
                ->where('selectedTicket.due_amount', 0));
    }

    public function test_a_fully_credited_invoice_reports_what_was_given_back(): void
    {
        $this->pay(['amount' => 10000])->assertSessionHasNoErrors();
        $this->invoiceTicket(10000);

        $invoice = \App\Models\Invoice::sole();
        $this->post("/invoices/{$invoice->id}/refund", [
            'lines' => [['invoice_item_id' => $invoice->items->first()->id, 'amount' => 10000, 'charge' => 0]],
            'refund_amount' => 10000,
            'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();

        $this->get("/airline-tickets/payments?ticket_id={$this->ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedTicket.credited_amount', 10000)
                ->where('selectedTicket.due_amount', 0));
    }

    public function test_a_refunded_ticket_refuses_payment_and_names_the_reason(): void
    {
        $this->pay(['amount' => 10000])->assertSessionHasNoErrors();
        $this->invoiceTicket(10000);

        $invoice = \App\Models\Invoice::sole();
        $this->post("/invoices/{$invoice->id}/refund", [
            'lines' => [['invoice_item_id' => $invoice->items->first()->id, 'amount' => 10000, 'charge' => 0]],
            'refund_amount' => 10000,
            'payment_method' => 'Cash',
        ])->assertSessionHasNoErrors();

        $this->pay(['amount' => 5000])->assertSessionHas('errors', function ($errors) use ($invoice) {
            $message = $errors->first('amount');

            $this->assertStringContainsString($invoice->invoice_no, $message);
            $this->assertStringContainsString('credited back', $message);

            return true;
        });

        $this->assertEqualsWithDelta(0, app(ClientAccountSummary::class)->balanceFor($this->ticket->refresh())['due'], 0.01);
    }

    public function test_the_page_tells_the_form_whether_pricing_is_locked(): void
    {
        $this->get("/airline-tickets/payments?ticket_id={$this->ticket->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('selectedTicket.invoiced_amount', null));
    }
}
