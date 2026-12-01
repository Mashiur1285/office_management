<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AirlineTicket;
use App\Models\Client;
use App\Models\CostOfSale;
use App\Models\CreditNote;
use App\Models\HotelBooking;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use App\Models\OtherService;
use App\Models\Payment;
use App\Models\SupplierPayment;
use App\Models\TaxEntry;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use App\Services\ClientAccountSummary;
use App\Services\InvoicePaymentSync;
use App\Services\SalesLedgerPoster;
use App\Services\SupplierLedger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Full-process accounting audit.
 *
 * The providers deliberately keep boundary values and every service module in
 * the matrix. Each provider row is a separate PHPUnit test case, not a loop
 * hidden inside one assertion.
 */
class AccountingFullProcessAuditTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        foreach (['accounting.view', 'accounting.add', 'accounting.update', 'accounting.delete', 'invoice.add', 'invoice.update', 'invoice.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $this->actingAs($user);
        $this->client = Client::create([
            'name' => 'Accounting Audit Client',
            'passport_number' => 'AA1234567',
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    public static function serviceMoneyCases(): array
    {
        $scenarios = [
            'zero' => ['rate' => 0, 'cost' => 0, 'units' => 1, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0],
            'simple-margin' => ['rate' => 1000, 'cost' => 600, 'units' => 1, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0],
            'equal-cost' => ['rate' => 1000, 'cost' => 1000, 'units' => 1, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0],
            'two-units' => ['rate' => 1250.55, 'cost' => 800.25, 'units' => 2, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0],
            'three-units' => ['rate' => 333.33, 'cost' => 111.11, 'units' => 3, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0],
            'charges' => ['rate' => 2000, 'cost' => 1200, 'units' => 1, 'charge' => 100, 'extra' => 50, 'discount' => 0, 'ref' => 0],
            'discount' => ['rate' => 2000, 'cost' => 1200, 'units' => 1, 'charge' => 100, 'extra' => 50, 'discount' => 300, 'ref' => 0],
            'commission' => ['rate' => 3000, 'cost' => 2000, 'units' => 1, 'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 250],
            'fractional' => ['rate' => 999.99, 'cost' => 777.77, 'units' => 1, 'charge' => 12.34, 'extra' => 56.78, 'discount' => 45.67, 'ref' => 8.89],
            'large' => ['rate' => 99999.99, 'cost' => 88888.88, 'units' => 2, 'charge' => 1000, 'extra' => 500, 'discount' => 250, 'ref' => 125],
        ];

        $cases = [];
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            foreach ($scenarios as $name => $scenario) {
                $cases[$kind . '-' . $name] = [$kind, $scenario];
            }
        }

        return $cases;
    }

    #[DataProvider('serviceMoneyCases')]
    public function test_every_service_keeps_total_cost_and_gross_profit_consistent(string $kind, array $scenario): void
    {
        $booking = $this->makeBooking($kind, $scenario);
        $rateDriven = in_array($kind, ['hotel_booking', 'transport', 'tour_packages'], true);
        $units = $rateDriven ? max(1, (int) $scenario['units']) : 1;
        $selling = round((float) $scenario['rate'] * $units, 2);
        $cost = round((float) $scenario['cost'] * $units, 2);
        $total = round($selling + $scenario['charge'] + $scenario['extra'] - $scenario['discount'], 2);

        if ($kind === 'air_ticketing') {
            $total = round((float) $scenario['rate'], 2);
            $cost = round((float) $scenario['cost'], 2);
        }

        $this->assertEqualsWithDelta($total, (float) $booking->total_amount, 0.01);
        $costField = $kind === 'air_ticketing' ? 'cost_amount' : 'purchase_price';
        $this->assertEqualsWithDelta($cost, (float) $booking->{$costField}, 0.01);
        $grossProfit = $kind === 'air_ticketing'
            ? $total - $cost
            : (float) $booking->gross_profit;
        $expectedGrossProfit = $kind === 'air_ticketing'
            ? $total - $cost
            : $total - $cost - (float) $scenario['ref'];
        $this->assertEqualsWithDelta($expectedGrossProfit, $grossProfit, 0.01);
        $this->assertEqualsWithDelta($total, (float) $booking->due_amount, 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function invoiceMathCases(): array
    {
        $quantities = [
            'one-thousand' => [1, 1000],
            'two-1250' => [2, 1250],
            'three-fractional' => [3, 333.33],
            'ten-small' => [10, 99.99],
        ];
        $discounts = [
            'percent' => ['percent', 10],
            'amount' => ['amount', 100],
        ];
        $rates = [0, 5, 15];
        $cases = [];

        foreach (['travel_tourism', 'manpower_exporting', 'student_package', 'other_income'] as $category) {
            foreach ($quantities as $quantityName => [$quantity, $unitPrice]) {
                foreach ($discounts as $discountName => [$discountType, $discountValue]) {
                    foreach ($rates as $vatRate) {
                        $key = implode('-', [$category, $quantityName, $discountName, 'vat' . $vatRate]);
                        $cases[$key] = [$category, $quantity, $unitPrice, $discountType, $discountValue, $vatRate];
                    }
                }
            }
        }

        return $cases;
    }

    #[DataProvider('invoiceMathCases')]
    public function test_invoice_discount_vat_total_and_net_income_are_correct(
        string $category,
        int $quantity,
        float $unitPrice,
        string $discountType,
        float $discountValue,
        float $vatRate
    ): void {
        $this->post('/invoices', $this->invoicePayload([
            'service_category' => $category,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'vat_rate' => $vatRate,
        ]))->assertRedirect();

        $invoice = Invoice::sole();
        $item = InvoiceItem::sole();
        $base = $quantity * $unitPrice;
        $discount = $discountType === 'percent' ? $base * $discountValue / 100 : $discountValue;
        $discount = min($base, max(0, $discount));
        $taxable = max(0, $base - $discount);
        $vat = $taxable * $vatRate / 100;
        $total = $taxable + $vat;

        $this->assertEqualsWithDelta(round($base, 2), (float) $invoice->subtotal, 0.01);
        $this->assertEqualsWithDelta(round($discount, 2), (float) $item->discount_amount, 0.01);
        $this->assertEqualsWithDelta(round($vat, 2), (float) $item->vat_amount, 0.01);
        $this->assertEqualsWithDelta(round($total, 2), (float) $invoice->total_amount, 0.01);
        $this->assertEqualsWithDelta(round($total - $vat, 2), (float) IncomeEntry::sole()->amount, 0.01);
        $this->assertSame(0, CostOfSale::count(), 'Unlinked invoice lines must not invent a supplier cost.');
    }

    /** @return array<string, array<int, mixed>> */
    public static function clientBalanceCases(): array
    {
        $patterns = [
            'nothing' => [0, 0],
            'small-payment' => [1, 0],
            'quarter' => [250, 0],
            'half' => [500, 0],
            'almost-full' => [999.99, 0],
            'full-then-small-refund' => [1000, 0.01],
            'refund-exceeds-payment' => [100, 250],
            'overpaid' => [1250, 0],
        ];
        $cases = [];
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            foreach ($patterns as $name => [$payment, $refund]) {
                $cases[$kind . '-' . $name] = [$kind, $payment, $refund];
            }
        }

        return $cases;
    }

    #[DataProvider('clientBalanceCases')]
    public function test_client_account_balance_never_loses_or_creates_money(string $kind, float $payment, float $refund): void
    {
        $booking = $this->makeBooking($kind, [
            'rate' => 1000,
            'cost' => 500,
            'units' => 1,
            'charge' => 0,
            'extra' => 0,
            'discount' => 0,
            'ref' => 0,
        ]);

        if ($payment > 0) {
            $booking->payments()->create([
                'type' => 'payment', 'amount' => $payment,
                'payment_method' => 'Cash', 'payment_date' => '2026-09-01',
            ]);
        }
        if ($refund > 0) {
            $booking->payments()->create([
                'type' => 'refund', 'amount' => $refund,
                'payment_method' => 'Cash', 'payment_date' => '2026-09-02',
            ]);
        }

        $balance = app(ClientAccountSummary::class)->balanceFor($booking->refresh());
        $netPaid = round(max(0, $payment - $refund), 2);

        $this->assertEqualsWithDelta(1000, $balance['fare'], 0.01);
        $this->assertEqualsWithDelta(1000, $balance['payable'], 0.01);
        $this->assertEqualsWithDelta($netPaid, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(max(0, 1000 - $netPaid), $balance['due'], 0.01);
        $this->assertEqualsWithDelta(max(0, $netPaid - 1000), $balance['credit'], 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function supplierBalanceCases(): array
    {
        $patterns = [
            'zero-cost-zero-paid' => [0, 0],
            'zero-cost-paid' => [0, 10],
            'unpaid' => [500, 0],
            'one' => [500, 1],
            'quarter' => [500, 125],
            'almost-settled' => [500, 499.99],
            'settled' => [500, 500],
            'overpaid-record' => [500, 600],
        ];
        $cases = [];
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            foreach ($patterns as $name => [$cost, $paid]) {
                $cases[$kind . '-' . $name] = [$kind, $cost, $paid];
            }
        }

        return $cases;
    }

    #[DataProvider('supplierBalanceCases')]
    public function test_supplier_ledger_reports_cost_paid_and_remaining_payable(string $kind, float $cost, float $paid): void
    {
        $booking = $this->makeBooking($kind, [
            'rate' => 1000,
            'cost' => $cost,
            'units' => 1,
            'charge' => 0,
            'extra' => 0,
            'discount' => 0,
            'ref' => 0,
        ]);

        if ($paid > 0) {
            SupplierPayment::create([
                'payable_type' => $booking->getMorphClass(),
                'payable_id' => $booking->getKey(),
                'supplier_name' => 'Audit Supplier',
                'amount' => $paid,
                'payment_method' => 'Bank',
                'payment_date' => '2026-09-01',
            ]);
        }

        $actualCost = $kind === 'air_ticketing' ? $cost : $cost;
        $balance = app(SupplierLedger::class)->balanceFor($booking->refresh());

        $this->assertEqualsWithDelta($actualCost, $balance['cost'], 0.01);
        $this->assertEqualsWithDelta($paid, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(max(0, $actualCost - $paid), $balance['payable'], 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function profitFormulaCases(): array
    {
        $scenarios = [
            'all-zero' => [0, 0, 0, 0, 0, 0, 0, 0],
            'sales-only' => [1000, 0, 0, 0, 0, 0, 0, 0],
            'sales-cost' => [1000, 400, 0, 0, 0, 0, 0, 0],
            'operating-base' => [1000, 400, 100, 0, 0, 0, 0, 0],
            'operating-vat' => [1000, 400, 100, 15, 0, 0, 0, 0],
            'operating-tax' => [1000, 400, 100, 15, 25, 0, 0, 0],
            'nonop-income' => [1000, 400, 0, 0, 0, 300, 0, 0],
            'nonop-expense' => [1000, 400, 0, 0, 0, 0, 100, 20],
            'income-expense' => [1000, 400, 0, 0, 0, 300, 100, 20],
            'tax' => [1000, 400, 0, 0, 0, 0, 0, 150],
            'loss' => [500, 1000, 200, 0, 0, 50, 400, 40],
            'fractional' => [999.99, 333.33, 12.34, 5.67, 8.89, 22.22, 11.11, 7.77],
        ];
        $cases = [];
        foreach (['travel_tourism', 'manpower_exporting', 'student_package', 'other_income'] as $category) {
            foreach ($scenarios as $name => $values) {
                $cases[$category . '-' . $name] = array_merge([$category], $values);
            }
        }

        return $cases;
    }

    #[DataProvider('profitFormulaCases')]
    public function test_period_profit_chain_uses_net_sales_and_all_expense_layers(
        string $category,
        float $income,
        float $cost,
        float $operating,
        float $operatingVat,
        float $operatingTax,
        float $nonOperatingIncome,
        float $nonOperatingExpense,
        float $tax
    ): void {
        $period = AccountingPeriod::create([
            'name' => 'September 2026', 'type' => 'monthly',
            'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'status' => 'active',
        ]);

        IncomeEntry::create([
            'accounting_period_id' => $period->id, 'category' => $category,
            'subcategory' => 'Audit sale', 'description' => 'Audit sale',
            'amount' => $income, 'vat_rate' => 15,
        ]);
        if ($cost > 0) {
            CostOfSale::create([
                'accounting_period_id' => $period->id,
                'category' => $category === 'other_income' ? 'travel_tourism' : $category,
                'subcategory' => 'Audit cost', 'description' => 'Audit cost', 'amount' => $cost,
            ]);
        }
        if ($operating > 0 || $operatingVat > 0 || $operatingTax > 0) {
            OperatingExpense::create([
                'accounting_period_id' => $period->id, 'category' => 'general',
                'subcategory' => 'Audit expense', 'description' => 'Audit expense',
                'amount' => $operating, 'vat_amount' => $operatingVat, 'tax_amount' => $operatingTax,
            ]);
        }
        if ($nonOperatingIncome > 0) {
            NonOperatingEntry::create([
                'accounting_period_id' => $period->id, 'type' => 'income',
                'category' => 'gain', 'description' => 'Audit gain', 'amount' => $nonOperatingIncome,
                'tax_rate' => 0, 'tax_amount' => 0,
            ]);
        }
        if ($nonOperatingExpense > 0) {
            NonOperatingEntry::create([
                'accounting_period_id' => $period->id, 'type' => 'expense',
                'category' => 'loss', 'description' => 'Audit loss', 'amount' => $nonOperatingExpense,
                'tax_rate' => 20, 'tax_amount' => $nonOperatingExpense * 0.2,
            ]);
        }
        if ($tax > 0) {
            TaxEntry::create([
                'accounting_period_id' => $period->id, 'tax_type' => 'current',
                'description' => 'Audit tax', 'amount' => $tax,
            ]);
        }

        $period->refresh();
        $operatingProfit = $income - $cost - $operating - $operatingVat - $operatingTax;
        $netNonOperating = $nonOperatingIncome - ($nonOperatingExpense + $nonOperatingExpense * 0.2);

        $this->assertEqualsWithDelta($income, (float) $period->total_income, 0.01);
        $this->assertEqualsWithDelta(round($income * 15 / 100, 2), (float) $period->total_vat, 0.01);
        $this->assertEqualsWithDelta($cost, (float) $period->total_cost_of_sales, 0.01);
        $this->assertEqualsWithDelta($income - $cost, (float) $period->gross_profit, 0.01);
        $this->assertEqualsWithDelta($operatingProfit, (float) $period->operating_profit, 0.01);
        $this->assertEqualsWithDelta($netNonOperating, (float) $period->net_non_operating, 0.01);
        $this->assertEqualsWithDelta($operatingProfit + $netNonOperating, (float) $period->net_profit_before_tax, 0.01);
        $this->assertEqualsWithDelta($operatingProfit + $netNonOperating - $tax, (float) $period->net_profit_after_tax, 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function clientEndpointCases(): array
    {
        $amounts = [1, 250, 500, 750, 999.99, 1000];
        $cases = [];
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            foreach ($amounts as $amount) {
                $cases[$kind . '-collect-' . str_replace('.', '_', (string) $amount)] = [$kind, $amount];
            }
        }

        return $cases;
    }

    #[DataProvider('clientEndpointCases')]
    public function test_client_payment_endpoint_posts_each_service_target_and_updates_due(string $kind, float $amount): void
    {
        $booking = $this->makeBooking($kind, [
            'rate' => 1000, 'cost' => 500, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $targetType = $kind === 'air_ticketing' ? 'air_ticket' : 'service';
        $response = $this->post('/accounting/client-payments', [
            'client_id' => $this->client->id,
            'target_type' => $targetType,
            'target_key' => $kind,
            'target_id' => $booking->id,
            'amount' => $amount,
            'payment_method' => 'Cash',
            'payment_date' => '2026-09-01',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::count());
        $this->assertEqualsWithDelta($amount, (float) Payment::sole()->amount, 0.01);
        $balance = app(ClientAccountSummary::class)->balanceFor($booking->refresh());
        $this->assertEqualsWithDelta($amount, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(1000 - $amount, $balance['due'], 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function supplierEndpointCases(): array
    {
        $amounts = [1, 100, 250, 400, 499.99, 500];
        $cases = [];
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            foreach ($amounts as $amount) {
                $cases[$kind . '-pay-' . str_replace('.', '_', (string) $amount)] = [$kind, $amount];
            }
        }

        return $cases;
    }

    #[DataProvider('supplierEndpointCases')]
    public function test_supplier_payment_endpoint_posts_each_module_and_marks_only_full_settlement(string $kind, float $amount): void
    {
        $booking = $this->makeBooking($kind, [
            'rate' => 1000, 'cost' => 500, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $this->post('/accounting/supplier-payments', [
            'module' => $kind,
            'record_id' => $booking->id,
            'amount' => $amount,
            'payment_method' => 'Bank',
            'payment_date' => '2026-09-01',
            'reference' => 'AUDIT-001',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, SupplierPayment::count());
        $balance = app(SupplierLedger::class)->balanceFor($booking->refresh());
        $this->assertEqualsWithDelta($amount, $balance['paid'], 0.01);
        $this->assertEqualsWithDelta(500 - $amount, $balance['payable'], 0.01);
    }

    /** @return array<string, array<int, mixed>> */
    public static function invoiceValidationCases(): array
    {
        return [
            'missing-client' => ['client_id', null, true],
            'unknown-client' => ['client_id', 999999, false],
            'bad-category' => ['service_category', 'invalid', false],
            'bad-terms-type' => ['terms_type', 'invalid', false],
            'empty-custom-terms' => ['terms_text', '', false, ['terms_type' => 'custom']],
            'missing-items' => ['items', null, true],
            'empty-items' => ['items', [], false],
            'missing-description' => ['items.0.service_description', null, true],
            'blank-description' => ['items.0.service_description', '', false],
            'zero-quantity' => ['items.0.quantity', 0, false],
            'fraction-quantity' => ['items.0.quantity', 1.5, false],
            'missing-unit-price' => ['items.0.unit_price', null, true],
            'negative-unit-price' => ['items.0.unit_price', -1, false],
            'bad-discount-type' => ['items.0.discount_type', 'fixed', false],
            'negative-discount' => ['items.0.discount_value', -1, false],
            'vat-over-100' => ['items.0.vat_rate', 100.01, false],
            'negative-vat' => ['items.0.vat_rate', -0.01, false],
            'bad-source-type' => ['items.0.source_type', 'unknown_model', false],
            'zero-source-id' => ['items.0.source_id', 0, false],
            'negative-source-id' => ['items.0.source_id', -2, false],
            'string-source-id' => ['items.0.source_id', 'abc', false],
            'negative-paid' => ['paid_amount', -1, false],
            'overpaid' => ['paid_amount', 10001, false],
            'bad-client-email' => ['client_email', 'not-an-email', false],
            'long-organization' => ['organization_name', str_repeat('x', 256), false],
            'bad-payment-date' => ['payment_date', 'not-a-date', false],
            'long-payment-method' => ['payment_method', str_repeat('x', 101), false],
            'bad-company-email' => ['company_email', 'bad-email', false],
            'missing-discount-type' => ['items.0.discount_type', null, true],
            'missing-terms-type' => ['terms_type', null, true],
        ];
    }

    #[DataProvider('invoiceValidationCases')]
    public function test_invoice_boundary_input_is_rejected_without_creating_ledger_rows(
        string $path,
        mixed $value,
        bool $remove,
        array $extra = []
    ): void {
        $payload = array_merge($this->invoicePayload(), $extra);
        if ($remove) {
            Arr::forget($payload, $path);
        } else {
            Arr::set($payload, $path, $value);
        }

        $this->post('/invoices', $payload)->assertSessionHasErrors();
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, IncomeEntry::count());
        $this->assertSame(0, CostOfSale::count());
    }

    public function test_full_linked_air_ticket_sale_posts_one_income_and_one_cost_and_is_idempotent(): void
    {
        $ticket = $this->makeBooking('air_ticketing', [
            'rate' => 10000, 'cost' => 7000, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $this->post('/invoices', $this->invoicePayload([
            'service_category' => 'travel_tourism',
            'source_type' => 'airline_ticket',
            'source_id' => $ticket->id,
            'unit_price' => 10000,
            'vat_rate' => 0,
        ]))->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertSame(1, IncomeEntry::count());
        $this->assertSame(1, CostOfSale::count());
        $this->assertEqualsWithDelta(10000, (float) IncomeEntry::sole()->amount, 0.01);
        $this->assertEqualsWithDelta(7000, (float) CostOfSale::sole()->amount, 0.01);

        app(SalesLedgerPoster::class)->post($invoice->fresh('items'));
        $this->assertSame(1, IncomeEntry::count());
        $this->assertSame(1, CostOfSale::count());
    }

    public function test_client_services_feed_contains_all_six_service_accounts_with_consistent_aliases(): void
    {
        foreach (array_keys(ClientAccountSummary::CATEGORIES) as $kind) {
            $this->makeBooking($kind, [
                'rate' => 1000, 'cost' => 500, 'units' => 1,
                'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
            ]);
        }

        $services = $this->getJson('/invoices/client-services/' . $this->client->id)->json('services');
        $this->assertCount(6, $services);
        $this->assertSame(
            collect(array_keys(ClientAccountSummary::CATEGORIES))->sort()->values()->all(),
            collect($services)->pluck('key')->sort()->values()->all()
        );
        $this->assertSame(
            collect($services)->pluck('source_type')->sort()->values()->all(),
            collect(ClientAccountSummary::sourceTypes())->sort()->values()->all()
        );
    }

    public function test_payment_cannot_be_collected_for_another_clients_booking(): void
    {
        $otherClient = Client::create(['name' => 'Other Client', 'passport_number' => 'OO1234567']);
        $booking = $this->makeBooking('air_ticketing', [
            'rate' => 1000, 'cost' => 500, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
            'client_id' => $otherClient->id,
        ]);

        $this->post('/accounting/client-payments', [
            'client_id' => $this->client->id,
            'target_type' => 'air_ticket', 'target_key' => 'air_ticketing',
            'target_id' => $booking->id, 'amount' => 100,
            'payment_method' => 'Cash', 'payment_date' => '2026-09-01',
        ])->assertNotFound();

        $this->assertSame(0, Payment::count());
    }

    public function test_supplier_payment_cannot_exceed_current_payable(): void
    {
        $booking = $this->makeBooking('air_ticketing', [
            'rate' => 1000, 'cost' => 500, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $this->post('/accounting/supplier-payments', [
            'module' => 'air_ticketing', 'record_id' => $booking->id,
            'amount' => 500.02, 'payment_method' => 'Cash', 'payment_date' => '2026-09-01',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(0, SupplierPayment::count());
    }

    public function test_invoice_paid_snapshot_does_not_create_a_fake_cash_payment(): void
    {
        $this->post('/invoices', array_merge($this->invoicePayload(), [
            'paid_amount' => 500,
            'payment_date' => '2026-09-01',
            'payment_method' => 'Cash',
        ]))->assertRedirect();

        $this->assertSame(1, Invoice::count());
        $this->assertSame(0, Payment::count(), 'Invoice form payment is only a snapshot; cash collection belongs in Client Payments.');
    }

    /**
     * Audit invariant: a VAT-inclusive partial bill should apportion supplier
     * cost on the taxable line value, not on customer VAT. This currently
     * exposes the gross-line allocation defect in SalesLedgerPoster.
     */
    public function test_partial_vat_invoice_does_not_allocate_customer_vat_to_supplier_cost(): void
    {
        $ticket = $this->makeBooking('air_ticketing', [
            'rate' => 6000, 'cost' => 5000, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $this->post('/invoices', $this->invoicePayload([
            'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
            'unit_price' => 3000, 'vat_rate' => 15,
        ]))->assertRedirect();

        $this->assertEqualsWithDelta(2500, (float) CostOfSale::sole()->amount, 0.01);
    }

    /**
     * Audit invariant: one booking billed over two invoices cannot make the
     * same payment count in full against both invoices.
     */
    public function test_same_booking_split_across_invoices_cannot_double_count_one_payment(): void
    {
        $ticket = $this->makeBooking('air_ticketing', [
            'rate' => 8000, 'cost' => 5000, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
        ]);

        $this->post('/invoices', $this->invoicePayload([
            'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
            'unit_price' => 4000,
        ]))->assertRedirect();
        $first = Invoice::latest('id')->first();

        $this->post('/invoices', $this->invoicePayload([
            'source_type' => 'airline_ticket', 'source_id' => $ticket->id,
            'unit_price' => 4000,
        ]))->assertRedirect();
        $second = Invoice::latest('id')->first();

        $ticket->payments()->create([
            'type' => 'payment', 'amount' => 6000,
            'payment_method' => 'Cash', 'payment_date' => '2026-09-01',
        ]);
        app(InvoicePaymentSync::class)->sync($first->fresh('items'));
        app(InvoicePaymentSync::class)->sync($second->fresh('items'));

        $this->assertEqualsWithDelta(4000, (float) $first->fresh()->paid_amount, 0.01);
        $this->assertEqualsWithDelta(2000, (float) $second->fresh()->paid_amount, 0.01);
        $this->assertEqualsWithDelta(6000, (float) $first->fresh()->paid_amount + (float) $second->fresh()->paid_amount, 0.01);
    }

    /**
     * The invoice endpoint currently dates every invoice today. This test
     * keeps the audit visible because a user-supplied date must control the
     * accounting period once back-dated invoices are supported.
     */
    public function test_invoice_date_is_taken_from_the_document_when_supplied(): void
    {
        $this->post('/invoices', array_merge($this->invoicePayload(), ['invoice_date' => '2026-01-15']))
            ->assertRedirect();

        $this->assertSame('2026-01-15', Invoice::sole()->invoice_date->format('Y-m-d'));
    }

    /** @param array<string, mixed> $overrides */
    private function makeBooking(string $kind, array $values): Model
    {
        $values = array_merge([
            'rate' => 1000, 'cost' => 500, 'units' => 1,
            'charge' => 0, 'extra' => 0, 'discount' => 0, 'ref' => 0,
            'client_id' => $this->client->id,
        ], $values);

        $common = [
            'client_id' => $values['client_id'],
            'contact_type' => 'self', 'currency' => 'BDT', 'exchange_rate' => 1,
            'created_by' => auth()->id(), 'supplier_name' => 'Audit Supplier',
            'referrer_commission' => $values['ref'],
        ];

        return match ($kind) {
            'air_ticketing' => AirlineTicket::create([
                'client_id' => $values['client_id'], 'passenger_name' => 'Audit Passenger',
                'passport_number' => 'AA1234567', 'airline_name' => 'Audit Air',
                'flight_number' => 'AA101', 'origin' => 'DAC', 'destination' => 'DXB',
                'flight_date' => '2026-12-15', 'status' => 'confirmed',
                'total_amount' => $values['rate'], 'cost_amount' => $values['cost'],
                'supplier_name' => 'Audit Supplier', 'created_by' => auth()->id(),
            ]),
            'visa_processing' => VisaApplication::create($common + [
                'applicant_name' => 'Audit Passenger', 'passport_number' => 'AA1234567',
                'destination_country' => 'Thailand', 'application_date' => '2026-09-01',
                'status' => 'submitted', 'selling_price' => $values['rate'],
                'purchase_price' => $values['cost'], 'service_charge' => $values['charge'],
                'additional_charge' => $values['extra'], 'discount' => $values['discount'],
            ]),
            'hotel_booking' => HotelBooking::create($common + [
                'guest_name' => 'Audit Passenger', 'passport_number' => 'AA1234567',
                'hotel_name' => 'Audit Hotel', 'check_in' => '2026-09-01',
                'check_out' => Carbon::parse('2026-09-01')->addDays(max(1, (int) $values['units']))->toDateString(),
                'no_of_rooms' => 1, 'cost_per_night' => $values['cost'],
                'rate_per_night' => $values['rate'], 'service_charge' => $values['charge'],
                'additional_charge' => $values['extra'], 'discount' => $values['discount'],
                'status' => 'confirmed',
            ]),
            'transport' => TransportBooking::create($common + [
                'passenger_name' => 'Audit Passenger', 'pickup_location' => 'DAC',
                'pickup_date' => '2026-09-01', 'no_of_vehicles' => max(1, (int) $values['units']),
                'no_of_days' => 1, 'cost_per_day' => $values['cost'],
                'rate_per_day' => $values['rate'], 'service_charge' => $values['charge'],
                'additional_charge' => $values['extra'], 'discount' => $values['discount'],
                'status' => 'confirmed',
            ]),
            'tour_packages' => TourPackage::create($common + [
                'lead_traveller_name' => 'Audit Passenger', 'passport_number' => 'AA1234567',
                'package_name' => 'Audit Tour', 'package_type' => 'group_tour',
                'destination_country' => 'Thailand', 'departure_date' => '2026-09-01',
                'return_date' => Carbon::parse('2026-09-01')->addDays(max(0, (int) $values['units'] - 1))->toDateString(),
                'adults' => max(1, (int) $values['units']), 'children' => 0,
                'cost_per_pax' => $values['cost'], 'price_per_pax' => $values['rate'],
                'service_charge' => $values['charge'], 'additional_charge' => $values['extra'],
                'discount' => $values['discount'], 'status' => 'confirmed',
            ]),
            'others' => OtherService::create($common + [
                'service_category' => 'other', 'service_name' => 'Audit Service',
                'customer_name' => 'Audit Passenger', 'passport_number' => 'AA1234567',
                'service_date' => '2026-09-01', 'selling_price' => $values['rate'],
                'purchase_price' => $values['cost'], 'service_charge' => $values['charge'],
                'additional_charge' => $values['extra'], 'discount' => $values['discount'],
                'status' => 'completed',
            ]),
            default => throw new \InvalidArgumentException('Unknown audit service: ' . $kind),
        };
    }

    /** @param array<string, mixed> $overrides */
    private function invoicePayload(array $overrides = []): array
    {
        $item = [
            'source_type' => null,
            'source_id' => null,
            'service_description' => 'Audit service',
            'quantity' => 1,
            'unit_price' => 1000,
            'discount_type' => 'percent',
            'discount_value' => 0,
            'vat_rate' => 0,
        ];

        foreach (['source_type', 'source_id', 'quantity', 'unit_price', 'discount_type', 'discount_value', 'vat_rate'] as $key) {
            if (array_key_exists($key, $overrides)) {
                $item[$key] = $overrides[$key];
            }
        }

        return [
            'client_id' => $this->client->id,
            'service_category' => $overrides['service_category'] ?? 'travel_tourism',
            'service_type' => $overrides['service_type'] ?? 'Audit sale',
            'terms_type' => $overrides['terms_type'] ?? 'default',
            'terms_text' => $overrides['terms_text'] ?? null,
            'items' => array_key_exists('items', $overrides) ? $overrides['items'] : [$item],
        ];
    }
}
