<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Once a month is closed its figures are final.
 *
 * Without this a report signed off in September could quietly change in
 * October, which is the whole reason accounting periods exist.
 */
class AccountingPeriodGuard
{
    /**
     * @param string $field the form field to hang the error on
     */
    public function assertOpen(?int $periodId, string $field = 'accounting_period_id'): void
    {
        if (! $periodId) {
            return;
        }

        $period = AccountingPeriod::find($periodId);

        if (! $period || ! $period->isClosed()) {
            return;
        }

        throw ValidationException::withMessages([
            $field => sprintf(
                '%s is closed. Reopen the period before changing its entries.',
                $period->name
            ),
        ]);
    }

    /**
     * The same check for a document that carries a date rather than a period.
     */
    public function assertDateIsOpen(Carbon|string|null $date, string $field = 'invoice_date'): void
    {
        if (! $date) {
            return;
        }

        $date = $date instanceof Carbon ? $date : Carbon::parse($date);

        $period = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();

        if (! $period || ! $period->isClosed()) {
            return;
        }

        throw ValidationException::withMessages([
            $field => sprintf(
                '%s is closed, so nothing dated %s can be posted to the books. Reopen the period or use a date inside an open one.',
                $period->name,
                $date->format('d M Y')
            ),
        ]);
    }
}
