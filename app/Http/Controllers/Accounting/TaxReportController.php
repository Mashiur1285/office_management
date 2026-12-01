<?php

namespace App\Http\Controllers\Accounting;

use App\Models\AccountingPeriod;
use App\Models\TaxEntry;
use App\Models\TaxPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class TaxReportController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request, true);
        $periods = $selection['visiblePeriods'];

        $reportData = $this->periodReportData($periods, $selection);

        return Inertia::render('Accounting/TaxReport/Index', [
            'periods' => $reportData,
            'dateRange' => $selection['dateRange'],
        ]);
    }

    public function report(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request, true);
        $periods = $selection['visiblePeriods'];
        $reportData = $this->periodReportData($periods, $selection);

        $overallTotalTax = $reportData->sum('total_tax');
        $overallTotalPayments = $reportData->sum('total_payments');
        $overallOutstandingBalance = $overallTotalTax - $overallTotalPayments;

        if ($request->query('type') === 'pdf') {
            $fileName = "tax-report-" . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.tax_overview_report', [
                'periods' => $reportData,
                'overallTotalTax' => $overallTotalTax,
                'overallTotalPayments' => $overallTotalPayments,
                'overallOutstandingBalance' => $overallOutstandingBalance,
                'dateRange' => $selection['dateRange'],
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');

        fputcsv($handle, ['Overall Tax Summary']);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, ['Total Tax (All Periods)', $overallTotalTax]);
        fputcsv($handle, ['Total Payments (All Periods)', $overallTotalPayments]);
        fputcsv($handle, ['Outstanding Balance', $overallOutstandingBalance]);
        fputcsv($handle, []);

        fputcsv($handle, ['Per-Period Tax Summary']);
        fputcsv($handle, ['Period', 'Date Range', 'Total Tax', 'Payments', 'Balance', 'Status']);
        foreach ($reportData as $period) {
            fputcsv($handle, [
                $period['name'],
                $period['start_date'] . ' - ' . $period['end_date'],
                $period['total_tax'],
                $period['total_payments'],
                $period['balance'],
                $period['status'],
            ]);
        }
        fputcsv($handle, []);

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

        $fileName = "tax-report-" . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    private function periodReportData(Collection $periods, array $selection): Collection
    {
        $periodIds = $periods->pluck('id')->all();

        $entriesQuery = TaxEntry::query()->whereIn('accounting_period_id', $periodIds);
        $paymentsQuery = TaxPayment::query()->whereIn('accounting_period_id', $periodIds);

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
            $totalTax = (float) $entriesByPeriod->get($period->id, collect())->sum('amount');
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
                'total_tax' => $totalTax,
                'total_payments' => $totalPayments,
                'balance' => $totalTax - $totalPayments,
                'payments' => $payments->map(fn (TaxPayment $payment) => [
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
