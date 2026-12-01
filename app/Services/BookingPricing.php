<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The booking owns its price. An invoice line that bills a booking only
 * repeats what the booking says, so the money cannot drift between the two
 * screens, and correcting a price is done in one place.
 */
class BookingPricing
{
    public function __construct(
        private readonly ClientAccountSummary $summary,
        private readonly InvoicePaymentSync $paymentSync,
    ) {}

    /**
     * The booking an invoice line points at, if it points at one we know.
     */
    public function resolve(?string $sourceType, int|string|null $sourceId): ?Model
    {
        if (! $sourceType || ! $sourceId || ! in_array($sourceType, ClientAccountSummary::sourceTypes(), true)) {
            return null;
        }

        $class = Relation::getMorphedModel($sourceType) ?? $sourceType;

        return class_exists($class) ? $class::find($sourceId) : null;
    }

    /**
     * The income head a module's sales earn under, so a line arrives in the
     * books already classified.
     */
    public function incomeHeadFor(?string $sourceType): ?string
    {
        if (! $sourceType) {
            return null;
        }

        foreach (ClientAccountSummary::CATEGORIES as $category) {
            if ((new $category['model'])->getMorphClass() === $sourceType) {
                return $category['income_head'];
            }
        }

        return null;
    }

    /**
     * What a line billing this booking must charge: the net fare and the VAT
     * rate the booking carries.
     *
     * @return array{unit_price: float, vat_rate: float}
     */
    public function priceFor(Model $booking): array
    {
        $balance = $this->summary->balanceFor($booking);

        return [
            'unit_price' => round((float) $balance['fare'], 2),
            'vat_rate'   => round((float) $balance['vat_rate'], 2),
        ];
    }

    /**
     * Put the booking's price back onto every invoice line that bills it, and
     * bring those invoices' totals, ledger entries and payments back in step.
     */
    public function syncInvoiceLines(Model $booking, ?float $previousPrice = null): void
    {
        $lines = InvoiceItem::query()
            ->where('source_type', $booking->getMorphClass())
            ->where('source_id', $booking->getKey())
            ->get();

        if ($lines->isEmpty()) {
            return;
        }

        $price = $this->priceFor($booking);

        // A line billing only part of a booking was priced on purpose, so a
        // correction to the booking must not quietly swallow the split.
        if ($previousPrice !== null) {
            $lines = $lines->filter(
                fn (InvoiceItem $line) => abs((float) $line->unit_price - $previousPrice) < 0.01
            );

            if ($lines->isEmpty()) {
                return;
            }
        }

        foreach ($lines as $line) {
            $line->forceFill($price + $this->lineTotals(
                (float) $line->quantity,
                $price['unit_price'],
                (string) $line->discount_type,
                (float) $line->discount_value,
                $price['vat_rate'],
            ))->save();
        }

        foreach (Invoice::query()->whereIn('id', $lines->pluck('invoice_id')->unique())->get() as $invoice) {
            $this->recalculate($invoice);
        }
    }

    /**
     * Add the lines up again and re-post what the invoice means for the books.
     */
    public function recalculate(Invoice $invoice): void
    {
        $invoice->loadMissing('items');

        $subtotal = $discount = $vat = $total = 0.0;

        foreach ($invoice->items as $item) {
            $subtotal += (float) $item->quantity * (float) $item->unit_price;
            $discount += (float) $item->discount_amount;
            $vat      += (float) $item->vat_amount;
            $total    += (float) $item->line_total;
        }

        $invoice->forceFill([
            'subtotal'        => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'vat_amount'      => round($vat, 2),
            'total_amount'    => round($total, 2),
            // The document changed, so a previously rendered copy is stale.
            'pdf_path'        => null,
        ])->save();

        app(SalesLedgerPoster::class)->post($invoice->fresh('items'));
        $this->paymentSync->sync($invoice->fresh('items'));
    }

    /**
     * The money on one line, worked out the same way the invoice form does.
     *
     * @return array{discount_amount: float, vat_amount: float, line_total: float}
     */
    public function lineTotals(float $quantity, float $unitPrice, string $discountType, float $discountValue, float $vatRate): array
    {
        $base = $quantity * $unitPrice;

        $discount = $discountType === 'percent'
            ? ($base * $discountValue) / 100
            : $discountValue;

        $discount = min($base, max(0, $discount));
        $taxable  = max(0, $base - $discount);
        $vat      = ($taxable * $vatRate) / 100;

        return [
            'discount_amount' => round($discount, 2),
            'vat_amount'      => round($vat, 2),
            'line_total'      => round($taxable + $vat, 2),
        ];
    }
}
