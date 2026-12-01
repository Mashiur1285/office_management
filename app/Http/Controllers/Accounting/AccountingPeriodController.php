<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Closing a month freezes its figures, so a report signed off today cannot
 * quietly change tomorrow.
 */
class AccountingPeriodController extends Controller
{
    public function index(): Response
    {
        $periods = AccountingPeriod::query()
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (AccountingPeriod $period) => [
                'id'                 => $period->id,
                'name'               => $period->name,
                'type'               => $period->type,
                'start_date'         => $period->start_date?->format('Y-m-d'),
                'end_date'           => $period->end_date?->format('Y-m-d'),
                'status'             => $period->status,
                'is_closed'          => $period->isClosed(),
                'total_income'       => round((float) $period->total_income, 2),
                'total_cost_of_sales' => round((float) $period->total_cost_of_sales, 2),
                'gross_profit'       => round((float) $period->gross_profit, 2),
                'net_profit_after_tax' => round((float) $period->net_profit_after_tax, 2),
                'entry_count'        => $period->incomeEntries()->count()
                    + $period->costOfSales()->count()
                    + $period->operatingExpenses()->count()
                    + $period->nonOperatingEntries()->count()
                    + $period->taxEntries()->count(),
            ]);

        return Inertia::render('Accounting/Periods/Index', [
            'periods' => $periods,
        ]);
    }

    public function close(AccountingPeriod $period): RedirectResponse
    {
        if ($period->isClosed()) {
            return back()->with('info', $period->name . ' is already closed.');
        }

        $period->forceFill(['status' => 'closed'])->save();

        return back()->with('success', $period->name . ' is closed. Its entries can no longer be changed.');
    }

    public function reopen(Request $request, AccountingPeriod $period): RedirectResponse
    {
        if (! $period->isClosed()) {
            return back()->with('info', $period->name . ' is already open.');
        }

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $period->forceFill(['status' => 'active'])->save();

        return back()->with('success', $period->name . ' has been reopened.');
    }
}
