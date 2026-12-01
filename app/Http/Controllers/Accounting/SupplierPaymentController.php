<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\SupplierPayment;
use App\Services\ClientAccountSummary;
use App\Services\SupplierLedger;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Accounts payable: what is owed to suppliers, and recording what is paid.
 */
class SupplierPaymentController extends Controller
{
    public function __construct(private readonly SupplierLedger $ledger)
    {
    }

    public function index(Request $request): Response
    {
        $bookings = $this->ledger->openBookings(
            $request->input('module') ?: null,
            $request->input('supplier') ?: null
        );

        $showSettled = $request->boolean('show_settled');
        $visible     = $showSettled ? $bookings : $bookings->where('is_settled', false)->values();

        return Inertia::render('Accounting/SupplierPayments/Index', [
            'bookings'  => $visible,
            'suppliers' => $this->ledger->bySupplier($bookings),
            'summary'   => [
                'total_cost'    => round((float) $bookings->sum('cost_amount'), 2),
                'total_paid'    => round((float) $bookings->sum('paid_amount'), 2),
                'total_payable' => round((float) $bookings->sum('payable_amount'), 2),
                'open_count'    => $bookings->where('is_settled', false)->count(),
            ],
            'recentPayments' => SupplierPayment::query()
                ->with('creator:id,name')
                ->latest('payment_date')
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(fn (SupplierPayment $payment) => [
                    'id'             => $payment->id,
                    'supplier_name'  => $payment->supplier_name,
                    'amount'         => (float) $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'payment_date'   => $payment->payment_date?->format('Y-m-d'),
                    'reference'      => $payment->reference,
                    'created_by'     => $payment->creator?->name,
                ]),
            'filters' => [
                'module'       => $request->input('module'),
                'supplier'     => $request->input('supplier'),
                'show_settled' => $showSettled,
            ],
            'moduleOptions' => collect(ClientAccountSummary::CATEGORIES)
                ->map(fn (array $category, string $key) => ['value' => $key, 'label' => $category['label']])
                ->values()
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'module'         => ['required', 'string'],
            'record_id'      => ['required', 'integer'],
            'amount'         => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'payment_date'   => ['required', 'date'],
            'reference'      => ['nullable', 'string', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $category = ClientAccountSummary::CATEGORIES[$data['module']] ?? null;
        abort_unless($category, 404);

        $amount  = (float) $data['amount'];

        $booking = DB::transaction(function () use ($category, $data, $amount) {
            $booking = $category['model']::query()->lockForUpdate()->findOrFail($data['record_id']);
            $balance = $this->ledger->balanceFor($booking);

            if ($balance['payable'] <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This booking is already settled with the supplier.',
                ]);
            }

            if (round($amount, 2) > round((float) $balance['payable'], 2)) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'Only %s is still owed on this booking.',
                        number_format($balance['payable'], 2)
                    ),
                ]);
            }

            SupplierPayment::create([
                'payable_type'   => $booking->getMorphClass(),
                'payable_id'     => $booking->getKey(),
                'supplier_name'  => trim((string) $booking->supplier_name) ?: null,
                'amount'         => $amount,
                'payment_method' => $data['payment_method'],
                'payment_date'   => $data['payment_date'],
                'reference'      => $data['reference'] ?? null,
                'notes'          => $data['notes'] ?? null,
                'created_by'     => Auth::id(),
            ]);

            $this->markSettled($booking, $data['payment_date']);

            return $booking;
        });

        $left = $this->ledger->balanceFor($booking->refresh())['payable'];

        return back()->with('success', sprintf(
            '%s paid to %s. %s',
            number_format($amount, 2),
            $booking->supplier_name ?: 'the supplier',
            $left > 0
                ? number_format($left, 2) . ' still owed on this booking.'
                : 'This booking is now fully settled.'
        ));
    }

    public function destroy(SupplierPayment $supplierPayment): RedirectResponse
    {
        $modelClass = Relation::getMorphedModel($supplierPayment->payable_type);
        $booking    = $modelClass ? $modelClass::find($supplierPayment->payable_id) : null;

        $supplierPayment->delete();

        if ($booking) {
            $this->markSettled($booking->refresh(), null);
        }

        return back()->with('success', 'Supplier payment removed.');
    }

    /** Keep the booking's own settled flags in step with the payments. */
    private function markSettled($booking, ?string $paidOn): void
    {
        if (! in_array('paid_to_supplier', $booking->getFillable(), true)) {
            return;
        }

        $settled = $this->ledger->balanceFor($booking)['payable'] <= 0.01;

        $booking->forceFill([
            'paid_to_supplier' => $settled,
            'supplier_paid_at' => $settled ? ($paidOn ?? $booking->supplier_paid_at) : null,
        ])->save();
    }
}
