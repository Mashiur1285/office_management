<?php

namespace App\Http\Controllers\Accounting;

use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use App\Models\TaxEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class NetProfitAfterTaxController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $periods = $selection['periods'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();
        $operatingExpenses = $this->filterBySelection(OperatingExpense::query(), $selection)->get();
        $nonOperatingEntries = $this->filterBySelection(NonOperatingEntry::query(), $selection)->get();
        $taxEntries = $this->filterBySelection(TaxEntry::query(), $selection)->get();

        // Calculate all P&L components for comprehensive display
        $totalIncome = $incomeEntries->sum('amount');
        $totalVat = $incomeEntries->sum('vat_amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $grossProfit = $totalIncome - $totalCostOfSales;

        $totalOperatingExpenses = $operatingExpenses->sum('amount');
        $totalOperatingExpensesVat = $operatingExpenses->sum('vat_amount');
        $totalOperatingExpensesTax = $operatingExpenses->sum('tax_amount');
        $totalOperatingExpensesWithVatTax = $totalOperatingExpenses + $totalOperatingExpensesVat + $totalOperatingExpensesTax;
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;

        $nonOperatingIncome = $nonOperatingEntries->where('type', 'income')->sum('amount');
        $nonOperatingExpenses = $nonOperatingEntries->where('type', 'expense')
            ->sum(fn ($entry) => (float) $entry->amount + (float) $entry->tax_amount);
        $netNonOperating = $nonOperatingIncome - $nonOperatingExpenses;

        $netProfitBeforeTax = $operatingProfit + $netNonOperating;

        // Tax breakdown
        $currentTax = $taxEntries->where('tax_type', 'current')->sum('amount');
        $deferredTax = $taxEntries->where('tax_type', 'deferred')->sum('amount');
        $totalTax = $taxEntries->sum('amount');

        $netProfitAfterTax = $netProfitBeforeTax - $totalTax;

        return Inertia::render('Accounting/NetProfitAfterTax/Index', [
            'period' => $this->periodPayload($selection),
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
            'totalIncome' => (float) $totalIncome,
            'totalVat' => (float) $totalVat,
            'totalCostOfSales' => (float) $totalCostOfSales,
            'grossProfit' => (float) $grossProfit,
            'totalOperatingExpenses' => (float) $totalOperatingExpenses,
            'totalOperatingExpensesVat' => (float) $totalOperatingExpensesVat,
            'totalOperatingExpensesTax' => (float) $totalOperatingExpensesTax,
            'totalOperatingExpensesWithVatTax' => (float) $totalOperatingExpensesWithVatTax,
            'operatingProfit' => (float) $operatingProfit,
            'nonOperatingIncome' => (float) $nonOperatingIncome,
            'nonOperatingExpenses' => (float) $nonOperatingExpenses,
            'netNonOperating' => (float) $netNonOperating,
            'netProfitBeforeTax' => (float) $netProfitBeforeTax,
            'currentTax' => (float) $currentTax,
            'deferredTax' => (float) $deferredTax,
            'totalTax' => (float) $totalTax,
            'netProfitAfterTax' => (float) $netProfitAfterTax,
        ]);
    }

    public function report(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $period = $selection['period'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();
        $operatingExpenses = $this->filterBySelection(OperatingExpense::query(), $selection)->get();
        $nonOperatingEntries = $this->filterBySelection(NonOperatingEntry::query(), $selection)->get();
        $taxEntries = $this->filterBySelection(TaxEntry::query(), $selection)->get();

        $totalIncome = $incomeEntries->sum('amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $grossProfit = $totalIncome - $totalCostOfSales;
        $totalOperatingExpensesWithVatTax = $operatingExpenses->sum('amount')
            + $operatingExpenses->sum('vat_amount')
            + $operatingExpenses->sum('tax_amount');
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;
        $netNonOperating = $nonOperatingEntries->where('type', 'income')->sum('amount')
            - $nonOperatingEntries->where('type', 'expense')->sum(fn ($entry) => (float) $entry->amount + (float) $entry->tax_amount);
        $netProfitBeforeTax = $operatingProfit + $netNonOperating;
        $totalTax = $taxEntries->sum('amount');
        $netProfitAfterTax = $netProfitBeforeTax - $totalTax;

        if ($request->query('type') === 'pdf') {
            $fileName = "profit-and-loss-report-" . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.net_profit_after_tax_report', [
                'period' => $period,
                'totalIncome' => $totalIncome,
                'totalCostOfSales' => $totalCostOfSales,
                'grossProfit' => $grossProfit,
                'operatingProfit' => $operatingProfit,
                'totalOperatingExpenses' => $totalOperatingExpensesWithVatTax,
                'netNonOperating' => $netNonOperating,
                'netProfitBeforeTax' => $netProfitBeforeTax,
                'totalTax' => $totalTax,
                'netProfitAfterTax' => $netProfitAfterTax,
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');

        fputcsv($handle, ['Profit & Loss Statement for ' . $period->name]);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, []);

        fputcsv($handle, ['Total Income', $totalIncome]);
        fputcsv($handle, ['Less: Cost of Sales', $totalCostOfSales]);
        fputcsv($handle, ['Gross Profit', $grossProfit]);
        fputcsv($handle, []);

        fputcsv($handle, ['Less: Operating Expenses (with VAT & Tax)', $totalOperatingExpensesWithVatTax]);
        fputcsv($handle, ['Operating Profit', $operatingProfit]);
        fputcsv($handle, []);

        fputcsv($handle, ['Add/Less: Net Non-Operating', $netNonOperating]);
        fputcsv($handle, ['Net Profit Before Tax', $netProfitBeforeTax]);
        fputcsv($handle, []);

        fputcsv($handle, ['Less: Total Tax Expenses', $totalTax]);
        fputcsv($handle, ['Net Profit After Tax', $netProfitAfterTax]);

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = "profit-and-loss-report-" . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
