<?php

namespace App\Http\Controllers\Accounting;

use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use App\Models\NonOperatingEntry;
use App\Models\OperatingExpense;
use App\Models\TaxEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountingDashboardController extends AccountingController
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

        // Income breakdown by category
        $incomeBreakdown = [
            'travel_tourism' => $incomeEntries->where('category', 'travel_tourism')->sum('amount'),
            'manpower_exporting' => $incomeEntries->where('category', 'manpower_exporting')->sum('amount'),
            'student_package' => $incomeEntries->where('category', 'student_package')->sum('amount'),
            'other_income' => $incomeEntries->where('category', 'other_income')->sum('amount'),
        ];

        // Expense breakdown (Operating Expenses by category)
        $expenseBreakdown = [
            'employee_manpower' => $operatingExpenses->where('category', 'employee_manpower')->sum('amount'),
            'administrative' => $operatingExpenses->where('category', 'administrative')->sum('amount'),
            'selling_marketing' => $operatingExpenses->where('category', 'selling_marketing')->sum('amount'),
            'general' => $operatingExpenses->where('category', 'general')->sum('amount'),
        ];

        $totalIncome = $incomeEntries->sum('amount');
        $totalVat = $incomeEntries->sum('vat_amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $totalOperatingExpenses = $operatingExpenses->sum('amount');
        $totalOperatingExpensesVat = $operatingExpenses->sum('vat_amount');
        $totalOperatingExpensesTax = $operatingExpenses->sum('tax_amount');
        $totalOperatingExpensesWithVatTax = $totalOperatingExpenses + $totalOperatingExpensesVat + $totalOperatingExpensesTax;
        $grossProfit = $totalIncome - $totalCostOfSales;
        $operatingProfit = $grossProfit - $totalOperatingExpensesWithVatTax;
        $nonOperatingIncome = $nonOperatingEntries->where('type', 'income')->sum('amount');
        $nonOperatingExpenses = $nonOperatingEntries
            ->where('type', 'expense')
            ->sum(fn ($entry) => (float) $entry->amount + (float) $entry->tax_amount);
        $netNonOperating = $nonOperatingIncome - $nonOperatingExpenses;
        $netProfitBeforeTax = $operatingProfit + $netNonOperating;
        $totalTax = $taxEntries->sum('amount');
        $netProfitAfterTax = $netProfitBeforeTax - $totalTax;

        // P&L Overview for pie chart
        $plOverview = [
            'revenue' => (float) $totalIncome,
            'cost_of_sales' => (float) $totalCostOfSales,
            'operating_expenses' => (float) $totalOperatingExpensesWithVatTax,
            'tax' => (float) $totalTax,
            'net_profit' => (float) $netProfitAfterTax,
        ];

        return Inertia::render('Accounting/Dashboard', [
            'period' => [
                ...$this->periodPayload($selection),
                'total_income' => (float) $totalIncome,
                'total_vat' => (float) $totalVat,
                'total_cost_of_sales' => (float) $totalCostOfSales,
                'gross_profit' => (float) $grossProfit,
                'total_operating_expenses' => (float) $totalOperatingExpenses,
                'total_operating_expenses_total' => (float) $totalOperatingExpensesWithVatTax,
                'operating_profit' => (float) $operatingProfit,
                'non_operating_income' => (float) $nonOperatingIncome,
                'non_operating_expenses' => (float) $nonOperatingExpenses,
                'net_non_operating' => (float) $netNonOperating,
                'net_profit_before_tax' => (float) $netProfitBeforeTax,
                'total_tax' => (float) $totalTax,
                'net_profit_after_tax' => (float) $netProfitAfterTax,
            ],
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
            'incomeBreakdown' => [
                'travel_tourism' => (float) $incomeBreakdown['travel_tourism'],
                'manpower_exporting' => (float) $incomeBreakdown['manpower_exporting'],
                'student_package' => (float) $incomeBreakdown['student_package'],
                'other_income' => (float) $incomeBreakdown['other_income'],
            ],
            'expenseBreakdown' => [
                'employee_manpower' => (float) $expenseBreakdown['employee_manpower'],
                'administrative' => (float) $expenseBreakdown['administrative'],
                'selling_marketing' => (float) $expenseBreakdown['selling_marketing'],
                'general' => (float) $expenseBreakdown['general'],
            ],
            'plOverview' => $plOverview,
        ]);
    }
}
