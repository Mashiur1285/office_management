<?php

namespace App\Http\Controllers\Accounting;

use App\Services\AccountingPeriodGuard;
use App\Models\Client;
use App\Models\CostOfSale;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Exports\CostOfSalesExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class CostOfSalesController extends AccountingController
{
    public function showCategory(Request $request, $category)
    {
        $selection = $this->accountingPeriodSelection($request);
        $period = $selection['period'];

        // Get cost of sales entries for this category and period
        $entries = $this->filterBySelection(CostOfSale::query(), $selection)
            ->where('category', $category)
            ->with('client:id,name,passport_number')
            ->orderBy('created_at', 'desc')
            ->get();

        // Calculate totals
        $totalAmount = $entries->sum('amount');

        // Group by subcategory and calculate totals
        $costBreakdown = $entries->groupBy('subcategory')
            ->map(fn($items) => $items->sum('amount'));

        $periods = $selection['periods'];

        // Get all clients for selection dropdown
        $clients = Client::select('id', 'name', 'passport_number')
            ->orderBy('name')
            ->get();

        // Get subcategories for this category
        $subcategories = \App\Models\Subcategory::where('type', 'cost_of_sales')
            ->where('category', $category)
            ->orderBy('name')
            ->get();

        // Map category to display name
        $categoryNames = [
            'travel_tourism' => 'Travel & Tourism',
            'manpower_exporting' => 'Manpower Exporting',
            'student_package' => 'Student Package',
            'other_income' => 'Other Income',
        ];

        return Inertia::render('Accounting/CostOfSales/Index', [
            'category' => $category,
            'categoryName' => $categoryNames[$category] ?? $category,
            'period' => $this->periodPayload($selection),
            'periods' => $this->periodsPayload($periods),
            'dateRange' => $selection['dateRange'],
            'entries' => $entries->map(fn($e) => [
                'id' => $e->id,
                'client_id' => $e->client_id,
                'client' => $e->client ? [
                    'id' => $e->client->id,
                    'name' => $e->client->name,
                    'phone_number' => $e->client->passport_number,
                ] : null,
                'subcategory' => $e->subcategory,
                'description' => $e->description,
                'amount' => (float) $e->amount,
                'notes' => $e->notes,
                'created_at' => $e->created_at->format('Y-m-d H:i'),
            ]),
            'totalAmount' => (float) $totalAmount,
            'costBreakdown' => $costBreakdown,
            'clients' => $clients->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'phone_number' => $c->passport_number,
            ]),
            'subcategories' => $subcategories->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'vat_rate' => (float) $s->vat_rate,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'accounting_period_id' => 'required|exists:accounting_periods,id',
            'client_id' => 'required|exists:clients,id',
            'category' => 'required|in:travel_tourism,manpower_exporting,student_package,other_income',
            'subcategory' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        app(AccountingPeriodGuard::class)->assertOpen((int) ($validated['accounting_period_id'] ?? 0));

        CostOfSale::create($validated);

        return redirect()->back()->with('success', 'Cost of sales entry added successfully.');
    }

    public function update(Request $request, CostOfSale $costOfSale)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'subcategory' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        app(AccountingPeriodGuard::class)->assertOpen((int) $costOfSale->accounting_period_id);

        $costOfSale->update($validated);

        return redirect()->back()->with('success', 'Cost of sales entry updated successfully.');
    }

    public function destroy(CostOfSale $costOfSale)
    {
        app(AccountingPeriodGuard::class)->assertOpen((int) $costOfSale->accounting_period_id);

        $costOfSale->delete();

        return redirect()->back()->with('success', 'Cost of sales entry deleted successfully.');
    }

    public function export(Request $request, $category, $type = 'excel')
    {
        $selection = $this->accountingPeriodSelection($request);
        $period = $selection['period'];

        $entries = $this->filterBySelection(CostOfSale::query(), $selection)
            ->where('category', $category)
            ->with('client:id,name,passport_number')
            ->orderBy('created_at', 'desc')
            ->get();

        $fileName = "cost-of-sales-report-{$category}-" . now()->format('Y-m-d');

        if ($type === 'excel') {
            $fileName .= '.xlsx';
            return Excel::download(new CostOfSalesExport($entries), $fileName);
        }

        if ($type === 'pdf') {
            $fileName .= '.pdf';
            $categoryNames = [
                'travel_tourism' => 'Travel & Tourism',
                'manpower_exporting' => 'Manpower Exporting',
                'student_package' => 'Student Package',
                'other_income' => 'Other Income',
            ];
            $categoryName = $categoryNames[$category] ?? $category;

            return Pdf::loadView('pdfs.cost_of_sales_report', [
                'entries' => $entries,
                'period' => $period,
                'categoryName' => $categoryName,
            ])->download($fileName);
        }

        // Default to CSV if type is not supported
        $fileName .= '.csv';
        return Excel::download(new CostOfSalesExport($entries), $fileName, \Maatwebsite\Excel\Excel::CSV);
    }
}
