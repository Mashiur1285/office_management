<?php

namespace App\Http\Controllers\Accounting;

use App\Models\CostOfSale;
use App\Models\IncomeEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class GrossProfitController extends AccountingController
{
    public function index(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $periods = $selection['periods'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();

        // Calculate totals
        $totalIncome = $incomeEntries->sum('amount');
        $totalVat = $incomeEntries->sum('vat_amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $grossProfit = $totalIncome - $totalCostOfSales;

        // Get income breakdown by category
        $incomeByCategory = [
            'travel_tourism' => $incomeEntries->where('category', 'travel_tourism')->sum('amount'),
            'manpower_exporting' => $incomeEntries->where('category', 'manpower_exporting')->sum('amount'),
            'student_package' => $incomeEntries->where('category', 'student_package')->sum('amount'),
            'other_income' => $incomeEntries->where('category', 'other_income')->sum('amount'),
        ];

        // Get cost of sales breakdown by category
        $costsByCategory = [
            'travel_tourism' => $costOfSales->where('category', 'travel_tourism')->sum('amount'),
            'manpower_exporting' => $costOfSales->where('category', 'manpower_exporting')->sum('amount'),
            'student_package' => $costOfSales->where('category', 'student_package')->sum('amount'),
            'other_income' => $costOfSales->where('category', 'other_income')->sum('amount'),
        ];

        return Inertia::render('Accounting/GrossProfit/Index', [
            'period' => $this->periodPayload($selection),
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
            'totalIncome' => (float) $totalIncome,
            'totalVat' => (float) $totalVat,
            'totalCostOfSales' => (float) $totalCostOfSales,
            'grossProfit' => (float) $grossProfit,
            'incomeByCategory' => [
                'travel_tourism' => (float) $incomeByCategory['travel_tourism'],
                'manpower_exporting' => (float) $incomeByCategory['manpower_exporting'],
                'student_package' => (float) $incomeByCategory['student_package'],
                'other_income' => (float) $incomeByCategory['other_income'],
            ],
            'costsByCategory' => [
                'travel_tourism' => (float) $costsByCategory['travel_tourism'],
                'manpower_exporting' => (float) $costsByCategory['manpower_exporting'],
                'student_package' => (float) $costsByCategory['student_package'],
                'other_income' => (float) $costsByCategory['other_income'],
            ],
        ]);
    }

    public function report(Request $request)
    {
        $selection = $this->accountingPeriodSelection($request);
        $period = $selection['period'];
        $incomeEntries = $this->filterBySelection(IncomeEntry::query(), $selection)->get();
        $costOfSales = $this->filterBySelection(CostOfSale::query(), $selection)->get();

        $totalIncome = $incomeEntries->sum('amount');
        $totalCostOfSales = $costOfSales->sum('amount');
        $grossProfit = $totalIncome - $totalCostOfSales;
        $grossMarginPercentage = $totalIncome > 0 ? (($grossProfit / $totalIncome) * 100) : 0;

        $incomeByCategory = [
            'travel_tourism' => $incomeEntries->where('category', 'travel_tourism')->sum('amount'),
            'manpower_exporting' => $incomeEntries->where('category', 'manpower_exporting')->sum('amount'),
            'student_package' => $incomeEntries->where('category', 'student_package')->sum('amount'),
            'other_income' => $incomeEntries->where('category', 'other_income')->sum('amount'),
        ];

        $costsByCategory = [
            'travel_tourism' => $costOfSales->where('category', 'travel_tourism')->sum('amount'),
            'manpower_exporting' => $costOfSales->where('category', 'manpower_exporting')->sum('amount'),
            'student_package' => $costOfSales->where('category', 'student_package')->sum('amount'),
            'other_income' => $costOfSales->where('category', 'other_income')->sum('amount'),
        ];

        $handle = fopen('php://memory', 'w');

        // Summary
        fputcsv($handle, ['Overall Summary']);
        fputcsv($handle, ['Metric', 'Amount']);
        fputcsv($handle, ['Total Income', $totalIncome]);
        fputcsv($handle, ['Total Cost of Sales', $totalCostOfSales]);
        fputcsv($handle, ['Gross Profit', $grossProfit]);
        fputcsv($handle, ['Gross Margin', number_format($grossMarginPercentage, 2) . '%']);
        fputcsv($handle, []); // Spacer

        // Breakdown
        fputcsv($handle, ['Breakdown by Category']);
        fputcsv($handle, ['Category', 'Income', 'Costs', 'Profit', 'Margin (%)']);

        $categories = [
            'travel_tourism' => 'Travel & Tourism',
            'manpower_exporting' => 'Manpower Exporting',
            'student_package' => 'Student Package',
            'other_income' => 'Other Income',
        ];

        if ($request->query('type') === 'pdf') {
            $fileName = "gross-profit-report-" . now()->format('Y-m-d') . '.pdf';

            return Pdf::loadView('pdfs.gross_profit_report', [
                'period' => $period,
                'totalIncome' => $totalIncome,
                'totalCostOfSales' => $totalCostOfSales,
                'grossProfit' => $grossProfit,
                'grossMarginPercentage' => $grossMarginPercentage,
                'categories' => $categories,
                'incomeByCategory' => $incomeByCategory,
                'costsByCategory' => $costsByCategory,
            ])->download($fileName);
        }

        foreach ($categories as $key => $name) {
            $income = $incomeByCategory[$key] ?? 0;
            $cost = $costsByCategory[$key] ?? 0;
            $profit = $income - $cost;
            $margin = $income > 0 ? (($profit / $income) * 100) : 0;

            fputcsv($handle, [
                $name,
                $income,
                $cost,
                $profit,
                number_format($margin, 2) . '%'
            ]);
        }
        
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        $fileName = "gross-profit-report-" . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
