<?php

namespace App\Http\Controllers\Services;

use App\Http\Controllers\Controller;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\Payment;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\BookingPricing;
use App\Services\ClientAccountSummary;
use App\Services\InvoicePaymentSync;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One ledger endpoint for every service module. The module slug in the URL is
 * mapped to its model so a single form component can be reused everywhere.
 */
class ServicePaymentController extends Controller
{
    private const MODULES = [
        'visas'              => VisaApplication::class,
        'hotel-bookings'     => HotelBooking::class,
        'transport-bookings' => TransportBooking::class,
        'tour-packages'      => TourPackage::class,
        'other-services'     => OtherService::class,
    ];

    private const LABELS = [
        'visas'              => 'Visa Processing',
        'hotel-bookings'     => 'Hotel Booking',
        'transport-bookings' => 'Transport',
        'tour-packages'      => 'Tour Packages',
        'other-services'     => 'Others',
    ];

    public function index(Request $request): Response
    {
        $module = $this->moduleFromRoute($request);
        $modelClass = $this->modelClassFor($module);

        $models = $modelClass::query()
            ->with(['client:id,name', 'payments.creator'])
            ->latest()
            ->get();

        // Due and paid for every booking at once, so the picker can show who still owes.
        $balances = app(ClientAccountSummary::class)->balancesFor($models);

        $records = $models
            ->map(fn (Model $record) => $this->recordSummary($record, $module, $balances[$record->getKey()]))
            ->values();

        $selectedRecordId = $request->integer('record_id');
        $selectedRecord = null;

        if ($selectedRecordId) {
            $record = $modelClass::query()
                ->with(['client', 'payments.creator'])
                ->find($selectedRecordId);

            if ($record) {
                $selectedRecord = $this->selectedRecordPayload($record, $module);
            }
        }

        return Inertia::render('Services/Payments', [
            'module' => [
                'slug' => $module,
                'label' => self::LABELS[$module],
            ],
            'records' => $records,
            'selectedRecord' => $selectedRecord,
            'selectedRecordId' => $selectedRecordId,
        ]);
    }

    public function storeFromIndex(Request $request): RedirectResponse
    {
        $module = $this->moduleFromRoute($request);
        $modelClass = $this->modelClassFor($module);

        $data = $request->validate([
            'record_id'      => ['required', 'integer'],
            // Kept nullable for older clients, but never trusted for the
            // ledger: pricing is read from the locked booking record.
            'total_amount'   => ['nullable', 'numeric', 'min:0'],
            'cost_amount'    => ['nullable', 'numeric', 'min:0'],
            'vat_rate'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            // 0 saves the price only and leaves the full amount due.
            'amount'         => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date'  => ['required', 'date'],
            'notes'         => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = (float) ($data['amount'] ?? 0);

        $record = DB::transaction(function () use ($modelClass, $data, $amount) {
            $record = $modelClass::query()
                ->with('payments')
                ->lockForUpdate()
                ->findOrFail($data['record_id']);

            $balance = app(ClientAccountSummary::class)->balanceFor($record);

            // The booking owns its price, cost and VAT, before and after
            // invoicing; an invoice that bills it follows the correction made
            // here. Saved quietly because the module's own rate pricing would
            // otherwise recompute the total.
            $pricing = [];

            if (($data['total_amount'] ?? null) !== null && $data['total_amount'] !== '') {
                $total = (float) $data['total_amount'];
                $pricing['total_amount']  = $total;
                $pricing['selling_price'] = max(0, $total
                    - (float) $record->service_charge
                    - (float) $record->additional_charge
                    + (float) $record->discount);
            }

            if (($data['cost_amount'] ?? null) !== null && $data['cost_amount'] !== '') {
                $pricing['purchase_price'] = (float) $data['cost_amount'];
            }

            if (($data['vat_rate'] ?? null) !== null && $data['vat_rate'] !== '') {
                $pricing['vat_rate'] = (float) $data['vat_rate'];
            }

            if ($amount <= 0 && $pricing === []) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter the amount being paid, or set the price.',
                ]);
            }

            if ($pricing !== []) {
                $creditBefore = $balance['credit'];

                $record->forceFill($pricing)->saveQuietly();
                app(BookingPricing::class)->syncInvoiceLines($record, (float) $balance['fare']);
                $balance = app(ClientAccountSummary::class)->balanceFor($record->refresh()->load('payments'));

                // A price below what was already collected would leave the
                // customer overpaid; refunds go through a credit note instead.
                if ($balance['credit'] > $creditBefore) {
                    throw ValidationException::withMessages([
                        'total_amount' => 'Price cannot be lower than the '
                            . number_format($balance['paid'], 2) . ' already collected.',
                    ]);
                }
            }

            // No money taken: the price is saved and the full amount stays due.
            if ($amount <= 0) {
                $record->refresh()->syncPaymentStatus();
                app(InvoicePaymentSync::class)->syncForBooking($record);

                return $record;
            }

            // A discount given on the invoice is a discount on what is owed.
            $payable = $balance['payable'];
            $paidAmount = $balance['paid'];
            $due = max(0, $payable - $paidAmount);

            if ($due <= 0) {
                if ($balance['credited'] > 0) {
                    $message = 'Invoice ' . $balance['invoice_no'] . ' was credited back to the customer, so nothing can be collected on this booking.';
                } elseif ($payable <= 0 && $paidAmount <= 0) {
                    // Nothing was ever billed — the booking simply has no price yet.
                    $message = 'Set the price first — this booking has nothing to collect against.';
                } else {
                    $message = 'This booking is already fully paid.';
                }

                throw ValidationException::withMessages(['amount' => $message]);
            }

            if (round($amount, 2) > round($due, 2)) {
                throw ValidationException::withMessages([
                    'amount' => 'Amount exceeds the outstanding due of ' . number_format($due, 2) . '.',
                ]);
            }

            $record->payments()->create([
                'type' => 'payment',
                'source' => 'client',
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $record->refresh()->syncPaymentStatus();

            app(InvoicePaymentSync::class)->syncForBooking($record);

            return $record;
        });

        $left = app(ClientAccountSummary::class)->balanceFor($record->refresh())['due'];

        if ($amount <= 0) {
            return redirect()
                ->route($module . '.payments.index', ['record_id' => $record->id])
                ->with('success', sprintf('Price saved. No payment recorded — %s is due.', number_format($left, 2)));
        }

        return redirect()
            ->route($module . '.payments.index', ['record_id' => $record->id])
            ->with('success', sprintf(
                '%s received. %s',
                number_format($amount, 2),
                $left > 0
                    ? number_format($left, 2) . ' still due on this booking.'
                    : 'This booking is now fully paid.'
            ));
    }

    public function store(Request $request, string $record): RedirectResponse
    {
        $data = $request->validate([
            'type'           => ['required', 'in:payment,refund'],
            'source'         => ['required', 'in:client,agent'],
            'agent_id'       => ['nullable', 'exists:agents,id'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date'   => ['required', 'date'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $record = DB::transaction(function () use ($request, $record, $data) {
            $record = $this->resolveRecord($request, $record);
            $record = $record->newQuery()
                ->with('payments')
                ->lockForUpdate()
                ->findOrFail($record->getKey());

            // A client payment can never exceed what is still owed; refunds
            // can never exceed what has actually been collected.
            if ($data['type'] === 'payment' && $data['source'] === 'client') {
                $due = app(ClientAccountSummary::class)->balanceFor($record)['due'];

                if ($due <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'This booking is already fully paid.',
                    ]);
                }

                if (round((float) $data['amount'], 2) > round((float) $due, 2)) {
                    throw ValidationException::withMessages([
                        'amount' => 'Amount exceeds the outstanding due of ' . number_format($due, 2) . '.',
                    ]);
                }
            }

            if ($data['type'] === 'refund') {
                $collected = app(ClientAccountSummary::class)->balanceFor($record)['paid'];

                if (round((float) $data['amount'], 2) > round((float) $collected, 2)) {
                    throw ValidationException::withMessages([
                        'amount' => 'Refund cannot exceed the collected amount of ' . number_format($collected, 2) . '.',
                    ]);
                }
            }

            $record->payments()->create($data + ['created_by' => Auth::id()]);

            if ($data['type'] === 'refund') {
                $record->forceFill([
                    'refund_amount' => (float) $record->refund_amount + (float) $data['amount'],
                    'refund_status' => 'refunded',
                ])->save();
            }

            $record->refresh()->syncPaymentStatus();
            app(InvoicePaymentSync::class)->syncForBooking($record);

            return $record;
        });

        return back()->with('success', ucfirst($data['type']) . ' recorded successfully.');
    }

    public function destroy(Request $request, string $record, Payment $payment): RedirectResponse
    {
        $record = $this->resolveRecord($request, $record);

        abort_unless(
            $payment->payable_type === $record->getMorphClass() && (int) $payment->payable_id === $record->getKey(),
            404
        );

        if ($payment->type === 'refund') {
            $record->forceFill([
                'refund_amount' => max(0, (float) $record->refund_amount - (float) $payment->amount),
            ])->save();
        }

        $payment->delete();

        $record->refresh()->syncPaymentStatus();

        app(InvoicePaymentSync::class)->syncForBooking($record);

        return back()->with('success', 'Payment entry removed.');
    }

    private function resolveRecord(Request $request, string $record)
    {
        $modelClass = $this->modelClassFor($this->moduleFromRoute($request));

        return $modelClass::findOrFail($record);
    }

    private function moduleFromRoute(Request $request): string
    {
        $route = $request->route();
        $module = is_object($route) ? ($route->defaults['service_module'] ?? null) : null;

        if (! is_string($module) || ! isset(self::MODULES[$module])) {
            if (is_object($route) && is_array($route->parameters ?? null)) {
                $module = $route->parameter('service_module');
            }
        }

        if (! is_string($module) || ! isset(self::MODULES[$module])) {
            $routeName = is_object($route) ? $route->getName() : null;
            $module = Str::before((string) $routeName, '.payments');
        }

        if (! isset(self::MODULES[$module])) {
            $path = trim($request->path(), '/');

            foreach (array_keys(self::MODULES) as $candidate) {
                if ($path === "{$candidate}/payments" || Str::startsWith($path, "{$candidate}/")) {
                    $module = $candidate;
                    break;
                }
            }
        }

        return isset(self::MODULES[$module]) ? $module : abort(404);
    }

    /** @return class-string<Model> */
    private function modelClassFor(string $module): string
    {
        return self::MODULES[$module] ?? abort(404);
    }

    private function recordSummary(Model $record, string $module, ?array $balance = null): array
    {
        $balance ??= app(ClientAccountSummary::class)->balanceFor($record);
        $paidAmount = $balance['paid'];
        $totalAmount = $balance['payable'];
        $costAmount = round((float) $record->purchase_price, 2);

        return [
            'id' => $record->id,
            'booking_ref' => $record->booking_ref,
            'display_name' => $this->recordName($record, $module),
            'detail' => $this->recordDetail($record, $module),
            'client_name' => $record->client?->name,
            'currency' => $record->currency ?: 'BDT',
            'total_amount' => $totalAmount,
            'fare_amount' => $balance['fare'],
            'vat_rate' => $balance['vat_rate'],
            'vat_amount' => $balance['vat_amount'],
            'fare_with_vat' => $balance['fare_with_vat'],
            'invoiced_amount' => $balance['invoiced'],
            'discount_amount' => $balance['discount'],
            'invoice_no' => $balance['invoice_no'],
            'cost_amount' => $costAmount,
            'paid_amount' => $paidAmount,
            'due_amount' => $balance['due'],
            'credit_amount' => $balance['credit'],
            'credited_amount' => $balance['credited'],
            'status' => $record->status,
            'payment_status' => $record->payment_status,
            'payment_count' => $record->relationLoaded('payments') ? $record->payments->count() : 0,
        ];
    }

    private function selectedRecordPayload(Model $record, string $module): array
    {
        return array_merge(
            $this->recordSummary($record, $module),
            ['payment_history' => $this->paymentHistory($record)],
        );
    }

    private function paymentHistory(Model $record): array
    {
        $totalAmount = app(ClientAccountSummary::class)->balanceFor($record)['payable'];
        $runningPaid = 0.0;

        return $record->payments
            ->sortBy(fn (Payment $payment) => [
                $payment->payment_date?->format('Y-m-d') ?? '',
                $payment->id,
            ])
            ->values()
            ->map(function (Payment $payment, int $index) use (&$runningPaid, $totalAmount) {
                $previousDue = max(0, $totalAmount - $runningPaid);
                $amount = (float) $payment->amount;

                if ($payment->type === 'refund') {
                    $runningPaid -= $amount;
                } else {
                    $runningPaid += $amount;
                }

                return [
                    'id' => $payment->id,
                    'sequence' => $index + 1,
                    'type' => $payment->type,
                    'source' => $payment->source,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                    'amount' => $amount,
                    'payment_method' => $payment->payment_method,
                    'notes' => $payment->notes,
                    'created_by' => $payment->creator?->name,
                    'previous_due' => round($previousDue, 2),
                    'remaining_due' => round(max(0, $totalAmount - $runningPaid), 2),
                ];
            })
            ->all();
    }

    private function recordName(Model $record, string $module): string
    {
        return match ($module) {
            'visas' => (string) ($record->applicant_name ?: 'Visa Applicant'),
            'hotel-bookings' => (string) ($record->guest_name ?: 'Hotel Guest'),
            'transport-bookings' => (string) ($record->passenger_name ?: 'Transport Passenger'),
            'tour-packages' => (string) ($record->lead_traveller_name ?: 'Tour Traveller'),
            'other-services' => trim((string) ($record->customer_name ?: 'Customer') . ($record->service_name ? ' · ' . $record->service_name : '')),
            default => 'Service Booking',
        };
    }

    private function recordDetail(Model $record, string $module): string
    {
        return match ($module) {
            'visas' => implode(' · ', array_filter([$record->destination_country, $record->visa_type])),
            'hotel-bookings' => implode(' · ', array_filter([$record->hotel_name, $record->city, $record->country])),
            'transport-bookings' => implode(' → ', array_filter([$record->pickup_location, $record->dropoff_location])),
            'tour-packages' => implode(' · ', array_filter([$record->package_name, $record->destination_country])),
            'other-services' => (string) ($record->service_category ?: 'Other service'),
            default => '',
        };
    }
}
