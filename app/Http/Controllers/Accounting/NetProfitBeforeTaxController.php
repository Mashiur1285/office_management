<?php

namespace App\Http\Controllers\Accounting;

use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class NetProfitBeforeTaxController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $periods = $selection['periods'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();
        $operatingExpenses = $this->filterBySelection(OperatingExpense::query(), $selection)->get();
        $nonOperatingEntries = $this->filterBySelection(NonOperatingEntry::query(), $selection)->get();

        // Calculate components
        $grossProfit = $incomeEntries->sum('amount') - $costOfSales->sum('amount');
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

        return Inertia::render('Accounting/NetProfitBeforeTax/Index', [
            'period' => $this->periodPayload($selection),
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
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

        $grossProfit = $incomeEntries->sum('amount') - $costOfSales->sum('amount');
        $totalOperatingExpenses = $operatingExpenses->sum('amount');
        $totalOperatingExpensesVat = $operatingExpenses->sum('vat_amount');
        $totalOperatingExpensesTax = $operatingExpenses->sum('tax_amount');
        $totalOperatingExpensesWithVatTax = $totalOperatingExpenses + $totalOperatingExpensesVat + $totalOperatingExpensesTax;
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;
        $netNonOperating = $nonOperatingEntries->where('type', 'income')->sum('amount')
            - $nonOperatingEntries->where('type', 'expense')->sum(fn ($entry) => (float) $entry->amount + (float) $entry->tax_amount);
        $netProfitBeforeTax = $operatingProfit + $netNonOperating;

        if ($request->query('type') === 'pdf') {
            $fileName = "net-profit-before-tax-report-" . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.net_profit_before_tax_report', [
                'period' => $period,
                'grossProfit' => $grossProfit,
                'totalOperatingExpenses' => $totalOperatingExpensesWithVatTax,
                'operatingProfit' => $operatingProfit,
                'netNonOperating' => $netNonOperating,
                'netProfitBeforeTax' => $netProfitBeforeTax,
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');
        
        // Summary
        fputcsv($handle, ['Net Profit Before Tax Calculation Summary']);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, ['Gross Profit', $grossProfit]);
        fputcsv($handle, ['Less: Total Operating Expenses (with VAT & Tax)', $totalOperatingExpensesWithVatTax]);
        fputcsv($handle, ['Operating Profit', $operatingProfit]);
        fputcsv($handle, ['Add/Less: Net Non-Operating Profit/Loss', $netNonOperating]);
        fputcsv($handle, ['Net Profit Before Tax', $netProfitBeforeTax]);

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = "net-profit-before-tax-report-" . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
