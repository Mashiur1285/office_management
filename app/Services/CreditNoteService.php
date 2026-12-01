<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives money back against an issued invoice.
 *
 * An invoice that has been sent is never edited or deleted to reduce it — a
 * credit note records what was given back, line by line, and the original
 * stands as the document the customer received.
 */
class CreditNoteService
{
    public function __construct(
        private readonly InvoicePaymentSync $paymentSync,
        private readonly SalesLedgerPoster $ledger,
    ) {
    }

    /**
     * @param array{credit_date?: string, reason?: string, lines: array<int, array{invoice_item_id: int, amount: float|string, charge?: float|string}>, refund_amount?: float|string, payment_method?: string, payment_date?: string} $data
     */
    public function issue(Invoice $invoice, array $data): CreditNote
    {
        return DB::transaction(function () use ($invoice, $data) {
            // Serialize credit notes for this invoice so two requests cannot
            // both approve the same remaining invoice line.
            $invoice = Invoice::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            // Line the invoice up with the money actually collected, and keep that
            // figure: crediting the invoice lowers its paid amount, so reading it
            // afterwards would say nothing had ever been collected.
            $this->paymentSync->sync($invoice);
            $collected = (float) $invoice->refresh()->paid_amount;

            $lines = $this->resolveLines($invoice, $data['lines'] ?? []);

            $selected = round(array_sum(array_column($lines, 'line_amount')), 2);
            $charge   = round(array_sum(array_column($lines, 'charge_amount')), 2);
            $credit   = round(array_sum(array_column($lines, 'credit_amount')), 2);
            $creditDate = Carbon::parse($data['credit_date'] ?? now()->toDateString());

            if ($credit <= 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Nothing is left to give back once the cancellation charges are taken off.',
                ]);
            }

            $creditNote = CreditNote::create([
                ...$this->nextNumber($creditDate),
                'credit_date'     => $creditDate->toDateString(),
                'invoice_id'      => $invoice->id,
                'client_id'       => $invoice->client_id,
                'reason'          => $data['reason'] ?? null,
                'selected_amount' => $selected,
                'charge_amount'   => $charge,
                'total_amount'    => $credit,
                'refunded_amount' => 0,
                'created_by'      => Auth::id(),
            ]);

            foreach ($lines as $line) {
                CreditNoteItem::create($line + ['credit_note_id' => $creditNote->id]);
            }

            $invoice->forceFill([
                'credited_amount' => round((float) $invoice->credited_amount + $credit, 2),
            ])->save();

            $this->refund($creditNote->refresh(), $invoice, (float) ($data['refund_amount'] ?? 0), $data, $collected);
            $this->cancelFullyCreditedBookings($invoice, $creditNote);

            $this->ledger->postCreditNote($creditNote);
            $this->paymentSync->sync($invoice->refresh());

            return $creditNote->refresh();
        });
    }

    /**
     * Turn the picked invoice lines into credit lines, refusing anything that
     * was already given back.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resolveLines(Invoice $invoice, array $requested): array
    {
        if ($requested === []) {
            throw ValidationException::withMessages([
                'lines' => 'Pick at least one line to refund.',
            ]);
        }

        $alreadyCredited = CreditNoteItem::query()
            ->whereIn('invoice_item_id', $invoice->items->modelKeys())
            ->groupBy('invoice_item_id')
            ->selectRaw('invoice_item_id, SUM(line_amount) as credited')
            ->pluck('credited', 'invoice_item_id');
        $requestedAmounts = [];

        $lines = [];

        foreach ($requested as $index => $row) {
            $item = $invoice->items->firstWhere('id', (int) ($row['invoice_item_id'] ?? 0));

            if (! $item) {
                throw ValidationException::withMessages([
                    "lines.{$index}.invoice_item_id" => 'That line is not on this invoice.',
                ]);
            }

            $amount = round((float) ($row['amount'] ?? 0), 2);
            $chargeAmount = round((float) ($row['charge'] ?? 0), 2);

            if ($amount <= 0) {
                continue;
            }

            $remaining = round(
                (float) $item->line_total
                - (float) ($alreadyCredited[$item->id] ?? 0)
                - (float) ($requestedAmounts[$item->id] ?? 0),
                2
            );

            if (round($amount, 2) > round($remaining, 2)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.amount" => sprintf(
                        'Only %s is left to refund on "%s".',
                        number_format($remaining, 2),
                        $item->service_description
                    ),
                ]);
            }

            if (round($chargeAmount, 2) > round($amount, 2)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.charge" => 'The cancellation charge cannot exceed the amount being refunded.',
                ]);
            }

            $requestedAmounts[$item->id] = ($requestedAmounts[$item->id] ?? 0) + $amount;

            $lines[] = [
                'invoice_item_id' => $item->id,
                'source_type'     => $item->source_type,
                'source_id'       => $item->source_id,
                'description'     => $item->service_description,
                'line_amount'     => $amount,
                'charge_amount'   => $chargeAmount,
                'credit_amount'   => round($amount - $chargeAmount, 2),
            ];
        }

        return $lines;
    }

    /**
     * Hand the money back, spread across the bookings being credited so each
     * one's own ledger stays truthful. A line with no booking behind it is
     * refunded against the client's own account.
     */
    private function refund(CreditNote $creditNote, Invoice $invoice, float $amount, array $data, float $collected): void
    {
        if ($amount <= 0) {
            return;
        }

        if (round($amount, 2) > round($collected, 2)) {
            throw ValidationException::withMessages([
                'refund_amount' => sprintf(
                    'Only %s has been collected on this invoice, so no more than that can be returned.',
                    number_format($collected, 2)
                ),
            ]);
        }

        if (round($amount, 2) > round((float) $creditNote->total_amount, 2)) {
            throw ValidationException::withMessages([
                'refund_amount' => sprintf(
                    'The refund cannot exceed the credit of %s.',
                    number_format((float) $creditNote->total_amount, 2)
                ),
            ]);
        }

        $items = $creditNote->items;
        $total = (float) $creditNote->total_amount;
        $spent = 0.0;
        $last  = $items->count() - 1;

        foreach ($items->values() as $index => $item) {
            // The final line absorbs the rounding so the parts sum exactly.
            $share = $index === $last
                ? round($amount - $spent, 2)
                : round($amount * ((float) $item->credit_amount / $total), 2);

            if ($share <= 0) {
                continue;
            }

            $spent += $share;

            $this->payableFor($item, $invoice)->payments()->create([
                'type'           => 'refund',
                'source'         => 'client',
                'amount'         => $share,
                'payment_method' => $data['payment_method'] ?? null,
                'payment_date'   => $data['payment_date'] ?? ($data['credit_date'] ?? now()->toDateString()),
                'notes'          => 'Refund against ' . $creditNote->credit_note_no . ' (invoice ' . $invoice->invoice_no . ').',
                'created_by'     => Auth::id(),
            ]);
        }

        $creditNote->forceFill(['refunded_amount' => round($amount, 2)])->save();
    }

    private function payableFor(CreditNoteItem $item, Invoice $invoice): Model
    {
        $booking = $this->bookingFor($item);

        return $booking ?? Client::findOrFail($invoice->client_id);
    }

    private function bookingFor(CreditNoteItem $item): ?Model
    {
        if (! $item->source_type || ! $item->source_id) {
            return null;
        }

        $modelClass = Relation::getMorphedModel($item->source_type);

        return $modelClass ? $modelClass::find($item->source_id) : null;
    }

    /**
     * A booking whose whole invoiced value has been given back is no longer a
     * live booking, so it stops counting as one.
     */
    private function cancelFullyCreditedBookings(Invoice $invoice, CreditNote $creditNote): void
    {
        foreach ($creditNote->items as $item) {
            $booking = $this->bookingFor($item);

            if (! $booking) {
                continue;
            }

            $billed = (float) InvoiceItem::query()
                ->where('source_type', $item->source_type)
                ->where('source_id', $item->source_id)
                ->sum('line_total');

            // A cancellation charge reduces the cash returned, but it does
            // not mean the service is still active. Use the selected line
            // amount to decide whether the complete booking was cancelled.
            $selected = (float) CreditNoteItem::query()
                ->where('source_type', $item->source_type)
                ->where('source_id', $item->source_id)
                ->sum('line_amount');

            if ($billed <= 0 || $selected + 0.01 < $billed) {
                continue;
            }

            if (in_array('status', $booking->getFillable(), true)) {
                $booking->forceFill(['status' => 'cancelled'])->save();
            }
        }
    }

    /** @return array{credit_note_no: string, credit_note_year: int, sequence: int} */
    private function nextNumber(?Carbon $date = null): array
    {
        $year = ($date ?? Carbon::now())->year;

        $sequence = (int) CreditNote::where('credit_note_year', $year)
            ->lockForUpdate()
            ->max('sequence') + 1;

        return [
            'credit_note_no'   => sprintf('CN-%d-%04d', $year, $sequence),
            'credit_note_year' => $year,
            'sequence'         => $sequence,
        ];
    }
}
