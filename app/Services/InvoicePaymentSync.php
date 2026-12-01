<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\CreditNoteItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * An invoice bills bookings, and the money is collected against those
 * bookings. This keeps the invoice's paid/due figures in step with the
 * payments, so an invoice never claims a balance that has since been settled.
 */
class InvoicePaymentSync
{
    /** Refresh every invoice that bills this booking. */
    public function syncForBooking(Model $booking): void
    {
        $this->syncInvoices($this->invoicesForSources([
            [$booking->getMorphClass(), $booking->getKey()],
        ]));
    }

    /**
     * Paid becomes the money collected on the bookings this invoice bills,
     * capped at what it charges for each one. An invoice with no linked
     * booking keeps whatever was typed on the form.
     */
    public function sync(Invoice $invoice): void
    {
        $invoice->loadMissing('items');

        $sources = $invoice->items
            ->filter(fn (InvoiceItem $item) => $item->source_type && $item->source_id)
            ->map(fn (InvoiceItem $item) => [$item->source_type, (int) $item->source_id])
            ->unique(fn (array $pair) => $pair[0] . '#' . $pair[1])
            ->values()
            ->all();

        if ($sources === []) {
            return;
        }

        $this->syncInvoices($this->invoicesForSources($sources));
    }

    /** @param array<int, array{0: string, 1: int|string}> $sources */
    private function invoicesForSources(array $sources): Collection
    {
        if ($sources === []) {
            return new Collection();
        }

        return Invoice::query()
            ->where(function ($query) use ($sources) {
                foreach ($sources as [$type, $id]) {
                    $query->orWhereHas('items', fn ($items) => $items
                        ->where('source_type', $type)
                        ->where('source_id', $id));
                }
            })
            ->with('items')
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();
    }

    private function syncInvoices(Collection $invoices): void
    {
        if ($invoices->isEmpty()) {
            return;
        }

        $items = $invoices->flatMap(fn (Invoice $invoice) => $invoice->items);
        $creditedByItem = $items->isEmpty()
            ? collect()
            : CreditNoteItem::query()
                // flatMap returns a support Collection, not an Eloquent
                // Collection, so use the collection-safe id projection here.
                ->whereIn('invoice_item_id', $items->pluck('id'))
                ->selectRaw('invoice_item_id, SUM(credit_amount) as credited')
                ->groupBy('invoice_item_id')
                ->pluck('credited', 'invoice_item_id');

        $sourceExposure = [];
        $invoiceReceivable = [];
        $allocated = [];

        foreach ($invoices as $invoice) {
            $invoiceReceivable[$invoice->id] = round(max(
                0,
                (float) $invoice->total_amount - (float) $invoice->credited_amount
            ), 2);
            $allocated[$invoice->id] = 0.0;

            foreach ($invoice->items as $item) {
                if (! $item->source_type || ! $item->source_id) {
                    continue;
                }

                $key = $item->source_type . '#' . $item->source_id;
                $exposure = max(
                    0,
                    (float) $item->line_total - (float) ($creditedByItem[$item->id] ?? 0)
                );
                $sourceExposure[$key][$invoice->id] = round(
                    ($sourceExposure[$key][$invoice->id] ?? 0) + $exposure,
                    2
                );
            }
        }

        foreach ($sourceExposure as $key => $invoiceExposures) {
            [$type, $id] = explode('#', $key, 2);
            $remaining = max(0, $this->netPaid($type, (int) $id));

            // Oldest invoice gets the booking's collected money first.
            foreach ($invoices as $invoice) {
                $exposure = (float) ($invoiceExposures[$invoice->id] ?? 0);

                if ($exposure <= 0 || $remaining <= 0) {
                    continue;
                }

                $share = min($remaining, $exposure);
                $allocated[$invoice->id] += $share;
                $remaining -= $share;
            }
        }

        foreach ($invoices as $invoice) {
            $total = $invoiceReceivable[$invoice->id];
            $paid  = round(min($allocated[$invoice->id], $total), 2);
            $due   = round(max(0, $total - $paid), 2);

            $invoice->forceFill([
                'paid_amount'    => $paid,
                'due_amount'     => $due,
                'payment_status' => $this->status($total, $paid),
            ]);

            if (! $invoice->isDirty()) {
                continue;
            }

            if ($invoice->pdf_path) {
                Storage::disk('public')->delete($invoice->pdf_path);
                $invoice->pdf_path = null;
            }

            $invoice->save();
        }
    }

    /** Payments this invoice can show: money received, less anything refunded. */
    public function paymentsForInvoice(Invoice $invoice)
    {
        $invoice->loadMissing('items');

        $sources = $invoice->items
            ->filter(fn (InvoiceItem $item) => $item->source_id)
            ->map(fn (InvoiceItem $item) => [$item->source_type, $item->source_id])
            ->unique(fn (array $pair) => $pair[0] . '#' . $pair[1]);

        if ($sources->isEmpty()) {
            return collect();
        }

        return Payment::query()
            ->where(function ($query) use ($sources) {
                foreach ($sources as [$type, $id]) {
                    $query->orWhere(fn ($q) => $q->where('payable_type', $type)->where('payable_id', $id));
                }
            })
            ->with('creator:id,name')
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();
    }

    private function netPaid(string $type, int $id): float
    {
        $payments = Payment::query()
            ->where('payable_type', $type)
            ->where('payable_id', $id)
            ->get(['type', 'amount']);

        return (float) $payments->where('type', 'payment')->sum('amount')
            - (float) $payments->where('type', 'refund')->sum('amount');
    }

    private function status(float $total, float $paid): string
    {
        return match (true) {
            $paid <= 0 => 'unpaid',
            $paid >= $total => 'paid',
            default => 'partial',
        };
    }
}
