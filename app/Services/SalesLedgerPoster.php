<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\CostOfSale;
use App\Models\CreditNote;
use App\Models\IncomeEntry;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Posts a sale into the accounting ledger.
 *
 * Revenue is recognised when the invoice is raised (accrual), not when the
 * cash arrives, so Income, Cost of Sales and therefore Gross Profit all land
 * in the period the sale was made. Entries point back at their invoice, so
 * re-saving it replaces them rather than posting the sale twice.
 */
class SalesLedgerPoster
{
    /** Cost of sales has no category of its own; it follows the invoice. */
    private const COST_CATEGORIES = ['travel_tourism', 'manpower_exporting', 'student_package', 'other_income'];

    public function post(Invoice $invoice): void
    {
        $invoice->loadMissing('items');

        $this->clear($invoice);

        $period = $this->periodFor($invoice->invoice_date);

        $this->postIncome($invoice, $period);
        $this->postCostOfSales($invoice, $period);
    }

    /** Remove whatever this invoice posted before, so a re-save is not a second sale. */
    public function clear(Invoice $invoice): void
    {
        $this->clearSource($invoice);
    }

    /**
     * Reverse a sale that was given back.
     *
     * The reversal lands in the period the credit note was issued, not the
     * period of the original invoice — the books for a closed month do not
     * change because a customer cancelled later.
     */
    public function postCreditNote(CreditNote $creditNote): void
    {
        $creditNote->loadMissing(['items.invoiceItem', 'invoice']);

        $this->clearSource($creditNote);

        $invoice = $creditNote->invoice;
        $period  = $this->periodFor($creditNote->credit_date);

        $net = 0.0;
        $vat = 0.0;

        foreach ($creditNote->items as $item) {
            // Line totals carry VAT, so unwind it at that line's own rate.
            $rate  = (float) ($item->invoiceItem?->vat_rate ?? 0);
            $gross = (float) $item->credit_amount;
            $taxable = $rate > 0 ? $gross / (1 + $rate / 100) : $gross;

            $net += $taxable;
            $vat += $gross - $taxable;
        }

        $net = round($net, 2);
        $vat = round($vat, 2);

        if ($net > 0 || $vat > 0) {
            IncomeEntry::create([
                'accounting_period_id' => $period->id,
                'client_id'            => $creditNote->client_id,
                'source_type'          => $creditNote->getMorphClass(),
                'source_id'            => $creditNote->getKey(),
                'category'             => $invoice->service_category,
                'subcategory'          => $invoice->service_type ?: 'Sales',
                'description'          => 'Credit note ' . $creditNote->credit_note_no . ' against invoice ' . $invoice->invoice_no,
                'amount'               => -$net,
                'vat_rate'             => $net > 0 ? round($vat / $net * 100, 2) : 0,
                'notes'                => 'Posted automatically from credit note ' . $creditNote->credit_note_no . '.',
            ]);
        }

        $cost = $this->costOfBookingsCredited($creditNote);

        if ($cost > 0) {
            CostOfSale::create([
                'accounting_period_id' => $period->id,
                'client_id'            => $creditNote->client_id,
                'source_type'          => $creditNote->getMorphClass(),
                'source_id'            => $creditNote->getKey(),
                'category'             => in_array($invoice->service_category, self::COST_CATEGORIES, true)
                    ? $invoice->service_category
                    : 'travel_tourism',
                'subcategory'          => $invoice->service_type ?: 'Cost of sales',
                'description'          => 'Cost reversed by credit note ' . $creditNote->credit_note_no,
                'amount'               => -$cost,
                'notes'                => 'Posted automatically from credit note ' . $creditNote->credit_note_no . '.',
            ]);
        }
    }

    /**
     * The supplier cost of the cancelled part of each booking. Assumes the
     * supplier gives back its share; when they keep a cancellation fee, adjust
     * the booking's cost so the margin stays true.
     */
    private function costOfBookingsCredited(CreditNote $creditNote): float
    {
        $total = 0.0;

        foreach ($creditNote->items as $item) {
            if (! $item->source_type || ! $item->source_id) {
                continue;
            }

            $booking = $this->findBooking($item->source_type, (int) $item->source_id);

            if (! $booking) {
                continue;
            }

            $cost  = round((float) ($booking->{$this->costFieldFor($item->source_type)} ?? 0), 2);
            $sells = round((float) ($booking->total_amount ?? 0), 2);
            $rate  = (float) ($item->invoiceItem?->vat_rate ?? 0);
            $taxableLine = $rate > 0
                ? (float) $item->line_amount / (1 + $rate / 100)
                : (float) $item->line_amount;
            $share = $sells > 0 ? min(1, $taxableLine / $sells) : 1;

            $total += $cost * $share;
        }

        return round($total, 2);
    }

    private function clearSource(Model $source): void
    {
        foreach ([IncomeEntry::class, CostOfSale::class] as $model) {
            $model::query()
                ->where('source_type', $source->getMorphClass())
                ->where('source_id', $source->getKey())
                ->delete();
        }
    }

    /**
     * One entry per income head, not one per invoice: a bill covering a ticket
     * and a visa earns under two heads, and the profit and loss must show it
     * that way.
     */
    private function postIncome(Invoice $invoice, AccountingPeriod $period): void
    {
        foreach ($this->byIncomeHead($invoice) as $head => $lines) {
            $vat = round((float) $lines->sum('vat_amount'), 2);
            $net = round((float) $lines->sum('line_total') - $vat, 2);

            if ($net <= 0 && $vat <= 0) {
                continue;
            }

            IncomeEntry::create([
                'accounting_period_id' => $period->id,
                'client_id'            => $invoice->client_id,
                'source_type'          => $invoice->getMorphClass(),
                'source_id'            => $invoice->getKey(),
                'category'             => $this->categoryForHead($head, $invoice),
                'subcategory'          => $head,
                'description'          => 'Invoice ' . $invoice->invoice_no,
                // Revenue is recorded net of VAT; the rate reproduces the invoice's VAT.
                'amount'               => $net,
                'vat_rate'             => $net > 0 ? round($vat / $net * 100, 2) : 0,
                'notes'                => 'Posted automatically from invoice ' . $invoice->invoice_no . '.',
            ]);
        }
    }

    /**
     * The invoice's lines grouped by the head they earn under, falling back to
     * whatever the invoice itself names.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, InvoiceItem>>
     */
    private function byIncomeHead(Invoice $invoice): \Illuminate\Support\Collection
    {
        // A line nobody classified earns under a plain catch-all rather than
        // under the invoice's label, which now only summarises the lines.
        return $invoice->items->groupBy(fn (InvoiceItem $item) => $item->subcategory ?: 'Sales');
    }

    /**
     * A head belongs to a category of its own — travel, manpower, student or
     * other income — and the entry follows the head, not the invoice.
     */
    private function categoryForHead(string $head, Invoice $invoice): string
    {
        $category = \App\Models\Subcategory::query()
            ->where('type', 'income')
            ->where('name', $head)
            ->value('category');

        return $category ?: $invoice->service_category;
    }

    /**
     * Cost follows its sale: what was paid for the tickets sits under the
     * ticket head, what was paid for the visas under the visa head, so gross
     * profit can be read one service at a time.
     */
    private function postCostOfSales(Invoice $invoice, AccountingPeriod $period): void
    {
        foreach ($this->byIncomeHead($invoice) as $head => $lines) {
            $cost = $this->costOfBookingsBilled($invoice, $lines);

            if ($cost <= 0) {
                continue;
            }

            $category = $this->categoryForHead($head, $invoice);

            CostOfSale::create([
                'accounting_period_id' => $period->id,
                'client_id'            => $invoice->client_id,
                'source_type'          => $invoice->getMorphClass(),
                'source_id'            => $invoice->getKey(),
                'category'             => in_array($category, self::COST_CATEGORIES, true)
                    ? $category
                    : 'travel_tourism',
                'subcategory'          => $head,
                'description'          => 'Cost of bookings billed on invoice ' . $invoice->invoice_no,
                'amount'               => $cost,
                'notes'                => 'Posted automatically from invoice ' . $invoice->invoice_no . '.',
            ]);
        }
    }

    /**
     * What the agency paid its suppliers for the bookings this invoice bills.
     * A line that bills only part of a booking carries only that share of the
     * cost, so margin stays honest on a split bill.
     */
    private function costOfBookingsBilled(Invoice $invoice, ?\Illuminate\Support\Collection $lines = null): float
    {
        $charged = ($lines ?? $invoice->items)
            ->filter(fn (InvoiceItem $item) => $item->source_id)
            ->groupBy(fn (InvoiceItem $item) => $item->source_type . '#' . $item->source_id)
            ->map(fn ($lines) => (float) $lines->sum(
                fn (InvoiceItem $item) => max(0, (float) $item->line_total - (float) $item->vat_amount)
            ));

        $total = 0.0;

        foreach ($charged as $key => $chargedAmount) {
            [$type, $id] = explode('#', $key);

            $booking = $this->findBooking($type, (int) $id);

            if (! $booking) {
                continue;
            }

            $costField = $this->costFieldFor($type);
            $cost      = round((float) ($booking->{$costField} ?? 0), 2);
            $sells     = round((float) ($booking->total_amount ?? 0), 2);

            $share = $sells > 0 ? min(1, $chargedAmount / $sells) : 1;

            $total += $cost * $share;
        }

        return round($total, 2);
    }

    private function findBooking(string $morphAlias, int $id)
    {
        foreach (ClientAccountSummary::CATEGORIES as $category) {
            $modelClass = $category['model'];

            if ((new $modelClass)->getMorphClass() === $morphAlias) {
                return $modelClass::find($id);
            }
        }

        return null;
    }

    private function costFieldFor(string $morphAlias): string
    {
        foreach (ClientAccountSummary::CATEGORIES as $category) {
            $modelClass = $category['model'];

            if ((new $modelClass)->getMorphClass() === $morphAlias) {
                return $category['cost'];
            }
        }

        return 'purchase_price';
    }

    /**
     * The monthly period covering this date, created on demand — a sale must
     * never fail to post because nobody opened the month first.
     */
    public function periodFor(Carbon|string $date): AccountingPeriod
    {
        $date = $date instanceof Carbon ? $date : Carbon::parse($date);

        $start = $date->copy()->startOfMonth();
        $end   = $date->copy()->endOfMonth();

        $period = AccountingPeriod::firstOrCreate(
            ['type' => 'monthly', 'start_date' => $start->toDateString()],
            [
                'name'     => $start->format('F Y'),
                'end_date' => $end->toDateString(),
                'status'   => 'active',
            ]
        );

        // Signed-off books do not change because a document was dated into them.
        if ($period->isClosed()) {
            throw ValidationException::withMessages([
                'invoice_date' => sprintf(
                    '%s is closed, so nothing dated %s can be posted. Reopen the period, or date this inside an open one.',
                    $period->name,
                    $date->format('d M Y')
                ),
            ]);
        }

        return $period;
    }
}
