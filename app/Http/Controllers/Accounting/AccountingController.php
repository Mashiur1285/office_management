<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

abstract class AccountingController extends Controller
{
    /**
     * Resolve the date picker selection and the accounting periods it covers.
     *
     * Accounting entries are linked to periods, so a custom range includes
     * every period that overlaps the selected dates. Existing period links are
     * kept intact; this only changes which records are read.
     */
    protected function accountingPeriodSelection(?Request $request = null, bool $allPeriods = false): array
    {
        $request ??= request();

        $periods = AccountingPeriod::query()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $today = now()->startOfDay();
        $currentPeriod = $periods->first(fn (AccountingPeriod $period) =>
            $period->start_date->copy()->startOfDay()->lte($today)
            && $period->end_date->copy()->endOfDay()->gte($today)
        );

        if (!$currentPeriod) {
            $currentMonth = now();
            $currentPeriod = AccountingPeriod::firstOrCreate(
                [
                    'start_date' => $currentMonth->copy()->startOfMonth()->toDateString(),
                    'end_date' => $currentMonth->copy()->endOfMonth()->toDateString(),
                ],
                [
                    'name' => $currentMonth->format('F Y'),
                    'type' => 'monthly',
                    'status' => 'draft',
                ],
            );

            $periods = $periods
                ->push($currentPeriod)
                ->sortByDesc(fn (AccountingPeriod $period) => $period->start_date->timestamp)
                ->values();
        }

        /*
         * The calendar period containing today is the default. This keeps an
         * older active period from becoming the visible default just because
         * it happens to be the latest record in the database.
         */
        [$requestedStart, $requestedEnd, $hasDateRange] = $this->parseDateRange($request);

        if ($allPeriods) {
            $visiblePeriods = $hasDateRange
                ? $periods->filter(fn (AccountingPeriod $period) => $this->periodOverlaps($period, $requestedStart, $requestedEnd))->values()
                : $periods;

            return [
                'period' => null,
                'periods' => $periods,
                'visiblePeriods' => $visiblePeriods,
                'periodIds' => $visiblePeriods->pluck('id')->all(),
                'startDate' => $requestedStart,
                'endDate' => $requestedEnd,
                'hasDateRange' => $hasDateRange,
                'isCustom' => $hasDateRange,
                'dateRange' => [
                    'start_date' => $requestedStart?->format('Y-m-d'),
                    'end_date' => $requestedEnd?->format('Y-m-d'),
                    'label' => $hasDateRange
                        ? $this->rangeLabel($requestedStart, $requestedEnd)
                        : 'All periods',
                    'mode' => 'all',
                    'is_custom' => $hasDateRange,
                ],
            ];
        }

        $defaultPeriod = $currentPeriod
            ?? $periods->first(fn (AccountingPeriod $period) => in_array($period->status, ['active', 'draft'], true))
            ?? $periods->first();

        $periodFromQuery = null;
        if ($request->filled('period_id') && ctype_digit((string) $request->query('period_id'))) {
            $periodFromQuery = $periods->firstWhere('id', (int) $request->query('period_id'));
        }

        if (!$hasDateRange) {
            $selectedPeriod = $periodFromQuery ?? $defaultPeriod;
            $requestedStart = $selectedPeriod->start_date->copy()->startOfDay();
            $requestedEnd = $selectedPeriod->end_date->copy()->endOfDay();
            $periodIds = [$selectedPeriod->id];
            $isCustom = false;
        } else {
            $selectedPeriod = $periods->first(fn (AccountingPeriod $period) =>
                $period->start_date->format('Y-m-d') === $requestedStart->format('Y-m-d')
                && $period->end_date->format('Y-m-d') === $requestedEnd->format('Y-m-d')
            );

            $overlappingPeriods = $periods
                ->filter(fn (AccountingPeriod $period) => $this->periodOverlaps($period, $requestedStart, $requestedEnd))
                ->values();

            $selectedPeriod ??= $overlappingPeriods->first() ?? $periodFromQuery ?? $defaultPeriod;
            $periodIds = $overlappingPeriods->pluck('id')->all();
            $isCustom = !$periods->contains(fn (AccountingPeriod $period) =>
                $period->start_date->format('Y-m-d') === $requestedStart->format('Y-m-d')
                && $period->end_date->format('Y-m-d') === $requestedEnd->format('Y-m-d')
            );
        }

        return [
            'period' => $selectedPeriod,
            'periods' => $periods,
            'visiblePeriods' => $periods,
            'periodIds' => $periodIds,
            'startDate' => $requestedStart,
            'endDate' => $requestedEnd,
            'hasDateRange' => true,
            'isCustom' => $isCustom,
            'dateRange' => [
                'start_date' => $requestedStart->format('Y-m-d'),
                'end_date' => $requestedEnd->format('Y-m-d'),
                'label' => $isCustom
                    ? $this->rangeLabel($requestedStart, $requestedEnd)
                    : $selectedPeriod->name,
                'mode' => 'period',
                'is_custom' => $isCustom,
            ],
        ];
    }

    protected function periodPayload(array $selection): array
    {
        $period = $selection['period'];

        return [
            'id' => $period?->id,
            'name' => $selection['isCustom']
                ? $selection['dateRange']['label']
                : $period?->name,
            'type' => $selection['isCustom'] ? 'custom' : $period?->type,
            'status' => $period?->status,
            'start_date' => $selection['startDate']?->format('Y-m-d'),
            'end_date' => $selection['endDate']?->format('Y-m-d'),
        ];
    }

    protected function periodsPayload(Collection $periods): Collection
    {
        return $periods->map(fn (AccountingPeriod $period) => [
            'id' => $period->id,
            'name' => $period->name,
            'type' => $period->type,
            'status' => $period->status,
            'start_date' => $period->start_date->format('Y-m-d'),
            'end_date' => $period->end_date->format('Y-m-d'),
        ])->values();
    }

    protected function filterByPeriodIds(Builder $query, array $periodIds): Builder
    {
        return $query->whereIn('accounting_period_id', $periodIds);
    }

    protected function filterBySelection(Builder $query, array $selection, string $dateColumn = 'created_at'): Builder
    {
        $query = $this->filterByPeriodIds($query, $selection['periodIds']);

        if ($selection['isCustom']) {
            $query->whereBetween($dateColumn, [
                $selection['startDate']->copy()->startOfDay(),
                $selection['endDate']->copy()->endOfDay(),
            ]);
        }

        return $query;
    }

    private function parseDateRange(Request $request): array
    {
        $startValue = $request->query('start_date');
        $endValue = $request->query('end_date');

        if (!is_string($startValue) || !is_string($endValue) || $startValue === '' || $endValue === '') {
            return [null, null, false];
        }

        try {
            $start = Carbon::createFromFormat('!Y-m-d', (string) $startValue);
            $end = Carbon::createFromFormat('!Y-m-d', (string) $endValue);
        } catch (\Throwable) {
            return [null, null, false];
        }

        if (!$start || !$end || $start->format('Y-m-d') !== $startValue || $end->format('Y-m-d') !== $endValue) {
            return [null, null, false];
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start->startOfDay(), $end->endOfDay(), true];
    }

    private function periodOverlaps(AccountingPeriod $period, Carbon $start, Carbon $end): bool
    {
        return $period->start_date->startOfDay()->lte($end)
            && $period->end_date->endOfDay()->gte($start);
    }

    private function rangeLabel(Carbon $start, Carbon $end): string
    {
        return $start->isSameDay($end)
            ? $start->format('M j, Y')
            : $start->format('M j, Y') . ' – ' . $end->format('M j, Y');
    }
}
