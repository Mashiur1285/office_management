<?php

namespace App\Http\Controllers\Accounting;

use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\OperatingExpense;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class OperatingProfitController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $periods = $selection['periods'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();
        $operatingExpenses = $this->filterBySelection(OperatingExpense::query(), $selection)->get();

        // Calculate totals
        $totalIncome = $incomeEntries->sum('amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $grossProfit = $totalIncome - $totalCostOfSales;
        $totalOperatingExpenses = $operatingExpenses->sum('amount');
        $totalOperatingExpensesVat = $operatingExpenses->sum('vat_amount');
        $totalOperatingExpensesTax = $operatingExpenses->sum('tax_amount');
        $totalOperatingExpensesWithVatTax = $totalOperatingExpenses + $totalOperatingExpensesVat + $totalOperatingExpensesTax;
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;

        // Get operating expenses breakdown by category
        $expensesByCategory = [
            'employee_manpower' => [
                'amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('tax_amount'),
            ],
            'administrative' => [
                'amount' => $operatingExpenses->where('category', 'administrative')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'administrative')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'administrative')->sum('tax_amount'),
            ],
            'selling_marketing' => [
                'amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('tax_amount'),
            ],
            'general' => [
                'amount' => $operatingExpenses->where('category', 'general')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'general')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'general')->sum('tax_amount'),
            ],
        ];

        return Inertia::render('Accounting/OperatingProfit/Index', [
            'period' => $this->periodPayload($selection),
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
            'grossProfit' => (float) $grossProfit,
            'totalOperatingExpenses' => (float) $totalOperatingExpenses,
            'totalOperatingExpensesVat' => (float) $totalOperatingExpensesVat,
            'totalOperatingExpensesTax' => (float) $totalOperatingExpensesTax,
            'totalOperatingExpensesWithVatTax' => (float) $totalOperatingExpensesWithVatTax,
            'operatingProfit' => (float) $operatingProfit,
            'expensesByCategory' => [
                'employee_manpower' => [
                    'amount' => (float) $expensesByCategory['employee_manpower']['amount'],
                    'vat_amount' => (float) $expensesByCategory['employee_manpower']['vat_amount'],
                    'tax_amount' => (float) $expensesByCategory['employee_manpower']['tax_amount'],
                    'total' => (float) ($expensesByCategory['employee_manpower']['amount'] + $expensesByCategory['employee_manpower']['vat_amount'] + $expensesByCategory['employee_manpower']['tax_amount']),
                ],
                'administrative' => [
                    'amount' => (float) $expensesByCategory['administrative']['amount'],
                    'vat_amount' => (float) $expensesByCategory['administrative']['vat_amount'],
                    'tax_amount' => (float) $expensesByCategory['administrative']['tax_amount'],
                    'total' => (float) ($expensesByCategory['administrative']['amount'] + $expensesByCategory['administrative']['vat_amount'] + $expensesByCategory['administrative']['tax_amount']),
                ],
                'selling_marketing' => [
                    'amount' => (float) $expensesByCategory['selling_marketing']['amount'],
                    'vat_amount' => (float) $expensesByCategory['selling_marketing']['vat_amount'],
                    'tax_amount' => (float) $expensesByCategory['selling_marketing']['tax_amount'],
                    'total' => (float) ($expensesByCategory['selling_marketing']['amount'] + $expensesByCategory['selling_marketing']['vat_amount'] + $expensesByCategory['selling_marketing']['tax_amount']),
                ],
                'general' => [
                    'amount' => (float) $expensesByCategory['general']['amount'],
                    'vat_amount' => (float) $expensesByCategory['general']['vat_amount'],
                    'tax_amount' => (float) $expensesByCategory['general']['tax_amount'],
                    'total' => (float) ($expensesByCategory['general']['amount'] + $expensesByCategory['general']['vat_amount'] + $expensesByCategory['general']['tax_amount']),
                ],
            ],
        ]);
    }

    public function report(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $period = $selection['period'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();
        $operatingExpenses = $this->filterBySelection(OperatingExpense::query(), $selection)->get();

        $grossProfit = $incomeEntries->sum('amount') - $costOfSales->sum('amount');
        $totalOperatingExpenses = $operatingExpenses->sum('amount');
        $totalOperatingExpensesVat = $operatingExpenses->sum('vat_amount');
        $totalOperatingExpensesTax = $operatingExpenses->sum('tax_amount');
        $totalOperatingExpensesWithVatTax = $totalOperatingExpenses + $totalOperatingExpensesVat + $totalOperatingExpensesTax;
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;
        $operatingMargin = $grossProfit > 0 ? (($operatingProfit / $grossProfit) * 100) : 0;

        $expensesByCategory = [
            'employee_manpower' => [
                'amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'employee_manpower')->sum('tax_amount'),
            ],
            'administrative' => [
                'amount' => $operatingExpenses->where('category', 'administrative')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'administrative')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'administrative')->sum('tax_amount'),
            ],
            'selling_marketing' => [
                'amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'selling_marketing')->sum('tax_amount'),
            ],
            'general' => [
                'amount' => $operatingExpenses->where('category', 'general')->sum('amount'),
                'vat_amount' => $operatingExpenses->where('category', 'general')->sum('vat_amount'),
                'tax_amount' => $operatingExpenses->where('category', 'general')->sum('tax_amount'),
            ],
        ];

        $categories = [
            'employee_manpower' => 'Employee & Manpower',
            'administrative' => 'Administrative',
            'selling_marketing' => 'Selling & Marketing',
            'general' => 'General',
        ];

        if ($request->query('type') === 'pdf') {
            $fileName = 'operating-profit-report-' . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.operating_profit_report', [
                'period' => $period,
                'grossProfit' => $grossProfit,
                'totalOperatingExpenses' => $totalOperatingExpenses,
                'totalOperatingExpensesVat' => $totalOperatingExpensesVat,
                'totalOperatingExpensesTax' => $totalOperatingExpensesTax,
                'totalOperatingExpensesWithVatTax' => $totalOperatingExpensesWithVatTax,
                'operatingProfit' => $operatingProfit,
                'operatingMargin' => $operatingMargin,
                'categories' => $categories,
                'expensesByCategory' => $expensesByCategory,
            ])->download($fileName);
        }

        $handle = fopen('php://memory', 'w');

        fputcsv($handle, ['Operating Profit Summary']);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, ['Gross Profit', $grossProfit]);
        fputcsv($handle, ['Operating Expenses', $totalOperatingExpenses]);
        fputcsv($handle, ['Operating Expenses VAT', $totalOperatingExpensesVat]);
        fputcsv($handle, ['Operating Expenses Tax', $totalOperatingExpensesTax]);
        fputcsv($handle, ['Operating Expenses Total', $totalOperatingExpensesWithVatTax]);
        fputcsv($handle, ['Operating Profit', $operatingProfit]);
        fputcsv($handle, ['Operating Margin', number_format($operatingMargin, 2) . '%']);
        fputcsv($handle, []);

        fputcsv($handle, ['Operating Expenses Breakdown']);
        fputcsv($handle, ['Category', 'Amount', 'VAT', 'Tax', 'Total']);

        foreach ($categories as $key => $name) {
            $amount = $expensesByCategory[$key]['amount'] ?? 0;
            $vatAmount = $expensesByCategory[$key]['vat_amount'] ?? 0;
            $taxAmount = $expensesByCategory[$key]['tax_amount'] ?? 0;
            $total = $amount + $vatAmount + $taxAmount;

            fputcsv($handle, [$name, $amount, $vatAmount, $taxAmount, $total]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = 'operating-profit-report-' . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
