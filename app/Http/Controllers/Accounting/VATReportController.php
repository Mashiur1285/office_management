<?php

namespace App\Http\Controllers\Accounting;

use App\Models\AccountingPeriod;
use App\Models\IncomeEntry;
use App\Models\VATPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class VATReportController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request, true);
        $periods = $selection['visiblePeriods'];

        $reportData = $this->periodReportData($periods, $selection);

        return Inertia::render('Accounting/VATReport/Index', [
            'periods' => $reportData,
            'dateRange' => $selection['dateRange'],
        ]);
    }

    public function report(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request, true);
        $periods = $selection['visiblePeriods'];
        $reportData = $this->periodReportData($periods, $selection);

        $overallTotalVat = $reportData->sum('total_vat');
        $overallTotalPayments = $reportData->sum('total_payments');
        $overallOutstandingBalance = $overallTotalVat - $overallTotalPayments;

        if ($request->query('type') === 'pdf') {
            $fileName = "vat-report-" . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.vat_report', [
                'periods' => $reportData,
                'overallTotalVat' => $overallTotalVat,
                'overallTotalPayments' => $overallTotalPayments,
                'overallOutstandingBalance' => $overallOutstandingBalance,
                'dateRange' => $selection['dateRange'],
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');

        // Overall Summary
        fputcsv($handle, ['Overall VAT Summary']);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, ['Total VAT (All Periods)', $overallTotalVat]);
        fputcsv($handle, ['Total Payments (All Periods)', $overallTotalPayments]);
        fputcsv($handle, ['Outstanding Balance', $overallOutstandingBalance]);
        fputcsv($handle, []);

        // Per-Period VAT Summary
        fputcsv($handle, ['Per-Period VAT Summary']);
        fputcsv($handle, ['Period', 'Date Range', 'Total VAT', 'Payments', 'Balance', 'Status']);
        foreach ($reportData as $period) {
            fputcsv($handle, [
                $period['name'],
                $period['start_date'] . ' - ' . $period['end_date'],
                $period['total_vat'],
                $period['total_payments'],
                $period['balance'],
                $period['status'],
            ]);
        }
        fputcsv($handle, []);

        // Detailed Payment History for each period
        fputcsv($handle, ['Detailed Payment History']);
        foreach ($reportData as $period) {
            if (count($period['payments']) > 0) {
                fputcsv($handle, ['Payments for Period: ' . $period['name']]);
                fputcsv($handle, ['Date', 'Amount', 'Chalan Number', 'Notes']);
                foreach ($period['payments'] as $payment) {
                    fputcsv($handle, [
                        $payment['payment_date'],
                        $payment['payment_amount'],
                        $payment['chalan_number'],
                        $payment['notes'],
                    ]);
                }
                fputcsv($handle, []);
            }
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = "vat-report-" . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function periodReportData(Collection $periods, array $selection): Collection
    {
        $periodIds = $periods->pluck('id')->all();

        $entriesQuery = IncomeEntry::query()->whereIn('accounting_period_id', $periodIds);
        $paymentsQuery = VATPayment::query()->whereIn('accounting_period_id', $periodIds);

        if ($selection['isCustom']) {
            $range = [
                $selection['startDate']->copy()->startOfDay(),
                $selection['endDate']->copy()->endOfDay(),
            ];
            $entriesQuery->whereBetween('created_at', $range);
            $paymentsQuery->whereBetween('payment_date', $range);
        }

        $entriesByPeriod = $entriesQuery->get()->groupBy('accounting_period_id');
        $paymentsByPeriod = $paymentsQuery->latest()->get()->groupBy('accounting_period_id');

        return $periods->map(function (AccountingPeriod $period) use ($entriesByPeriod, $paymentsByPeriod, $selection) {
            $payments = $paymentsByPeriod->get($period->id, collect());
            $totalVat = (float) $entriesByPeriod->get($period->id, collect())->sum('vat_amount');
            $totalPayments = (float) $payments->sum('payment_amount');
            $displayStart = $period->start_date->copy();
            $displayEnd = $period->end_date->copy();

            if ($selection['isCustom']) {
                if ($selection['startDate']->gt($displayStart)) {
                    $displayStart = $selection['startDate']->copy();
                }
                if ($selection['endDate']->lt($displayEnd)) {
                    $displayEnd = $selection['endDate']->copy();
                }
            }

            return [
                'id' => $period->id,
                'name' => $period->name,
                'type' => $period->type,
                'start_date' => $displayStart->format('Y-m-d'),
                'end_date' => $displayEnd->format('Y-m-d'),
                'status' => $period->status,
                'total_vat' => $totalVat,
                'total_payments' => $totalPayments,
                'balance' => $totalVat - $totalPayments,
                'payments' => $payments->map(fn (VATPayment $payment) => [
                    'id' => $payment->id,
                    'payment_amount' => (float) $payment->payment_amount,
                    'chalan_number' => $payment->chalan_number,
                    'chalan_slip' => $payment->chalan_slip,
                    'payment_date' => $payment->payment_date?->format('Y-m-d'),
                    'notes' => $payment->notes,
                ])->values()->all(),
            ];
        })->values();
    }
}
