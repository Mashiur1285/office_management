<?php

namespace App\Services;

use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use App\Models\Payment;
use App\Models\SupplierPayment;
use Illuminate\Support\Collection;

/**
 * Where the money actually is.
 *
 * The profit and loss says whether the agency earned; this says whether it
 * holds anything — a business can be profitable and still have no cash.
 *
 * Only flows that record how they were paid can be split by method. Operating
 * and non-operating expenses carry no method, so they are reported separately
 * rather than guessed into a cash or bank column.
 */
class CashBook
{
    /** @return array<string, mixed> */
    public function summary(?string $from = null, ?string $to = null): array
    {
        $collected = $this->sumPayments('payment', $from, $to);
        $refunded  = $this->sumPayments('refund', $from, $to);
        $suppliers = $this->sumSupplierPayments($from, $to);

        $operating    = $this->sumOperatingExpensesPaid($from, $to);
        $nonOperating = $this->sumNonOperatingExpenses($from, $to);

        $inflow  = round($collected, 2);
        $outflow = round($refunded + $suppliers + $operating + $nonOperating, 2);

        return [
            'collected'             => $inflow,
            'refunded'              => round($refunded, 2),
            'paid_to_suppliers'     => round($suppliers, 2),
            'operating_expenses'    => round($operating, 2),
            'non_operating_expenses' => round($nonOperating, 2),
            'total_in'              => $inflow,
            'total_out'             => $outflow,
            'net_position'          => round($inflow - $outflow, 2),
            'untracked_out'         => round($operating + $nonOperating, 2),
        ];
    }

    /**
     * Cash held per payment method, for the flows that record one.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function byMethod(?string $from = null, ?string $to = null): Collection
    {
        $in = Payment::query()
            ->where('type', 'payment')
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->get(['payment_method', 'amount'])
            ->groupBy(fn ($row) => $this->methodLabel($row->payment_method))
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        $refunds = Payment::query()
            ->where('type', 'refund')
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->get(['payment_method', 'amount'])
            ->groupBy(fn ($row) => $this->methodLabel($row->payment_method))
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        $supplier = SupplierPayment::query()
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->get(['payment_method', 'amount'])
            ->groupBy(fn ($row) => $this->methodLabel($row->payment_method))
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        return collect($in->keys())
            ->merge($refunds->keys())
            ->merge($supplier->keys())
            ->unique()
            ->map(function (string $method) use ($in, $refunds, $supplier) {
                $received = round((float) ($in[$method] ?? 0), 2);
                $returned = round((float) ($refunds[$method] ?? 0), 2);
                $paidOut  = round((float) ($supplier[$method] ?? 0), 2);

                return [
                    'method'            => $method,
                    'received'          => $received,
                    'refunded'          => $returned,
                    'paid_to_suppliers' => $paidOut,
                    'balance'           => round($received - $returned - $paidOut, 2),
                ];
            })
            ->sortByDesc('balance')
            ->values();
    }

    /**
     * Every movement of money, newest first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function entries(?string $from = null, ?string $to = null, int $limit = 200): Collection
    {
        $payments = Payment::query()
            ->with(['payable', 'creator:id,name'])
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->latest('payment_date')->latest('id')->limit($limit)->get()
            ->map(fn (Payment $payment) => [
                'date'       => $payment->payment_date?->format('Y-m-d'),
                'direction'  => $payment->type === 'refund' ? 'out' : 'in',
                'label'      => $payment->type === 'refund' ? 'Refund to client' : 'Collected from client',
                'detail'     => $payment->notes ?: class_basename($payment->payable_type ?? ''),
                'method'     => $this->methodLabel($payment->payment_method),
                'amount'     => (float) $payment->amount,
                'created_by' => $payment->creator?->name,
            ]);

        $supplier = SupplierPayment::query()
            ->with('creator:id,name')
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->latest('payment_date')->latest('id')->limit($limit)->get()
            ->map(fn (SupplierPayment $payment) => [
                'date'       => $payment->payment_date?->format('Y-m-d'),
                'direction'  => 'out',
                'label'      => 'Paid to supplier',
                'detail'     => $payment->supplier_name ?: 'Unassigned supplier',
                'method'     => $this->methodLabel($payment->payment_method),
                'amount'     => (float) $payment->amount,
                'created_by' => $payment->creator?->name,
            ]);

        return $payments->merge($supplier)
            ->sortByDesc('date')
            ->take($limit)
            ->values();
    }

    private function sumPayments(string $type, ?string $from, ?string $to): float
    {
        return (float) Payment::query()
            ->where('type', $type)
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->sum('amount');
    }

    private function sumSupplierPayments(?string $from, ?string $to): float
    {
        return (float) SupplierPayment::query()
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->sum('amount');
    }

    private function sumOperatingExpensesPaid(?string $from, ?string $to): float
    {
        return (float) OperatingExpense::query()
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->sum('paid_amount');
    }

    private function sumNonOperatingExpenses(?string $from, ?string $to): float
    {
        return (float) NonOperatingEntry::query()
            ->where('type', 'expense')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->sum('amount');
    }

    private function methodLabel(?string $method): string
    {
        $method = trim((string) $method);

        return $method === '' ? 'Unspecified' : $method;
    }
}
