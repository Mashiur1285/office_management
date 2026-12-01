<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CreditNoteController extends Controller
{
    /**
     * The refund form: every line of the invoice with whatever is still left
     * to give back on it.
     */
    public function create(Invoice $invoice)
    {
        $invoice->load(['client', 'items']);

        $credited = CreditNoteItem::query()
            ->whereIn('invoice_item_id', $invoice->items->modelKeys())
            ->groupBy('invoice_item_id')
            ->selectRaw('invoice_item_id, SUM(line_amount) as credited')
            ->pluck('credited', 'invoice_item_id');

        return Inertia::render('Invoices/Refund', [
            'invoice' => [
                'id'              => $invoice->id,
                'invoice_no'      => $invoice->invoice_no,
                'invoice_date'    => $invoice->invoice_date?->format('Y-m-d'),
                'client_name'     => $invoice->client_name,
                'total_amount'    => (float) $invoice->total_amount,
                'credited_amount' => (float) $invoice->credited_amount,
                'paid_amount'     => (float) $invoice->paid_amount,
                'due_amount'      => (float) $invoice->due_amount,
                'items'           => $invoice->items->map(fn ($item) => [
                    'id'                  => $item->id,
                    'service_description' => $item->service_description,
                    'line_total'           => (float) $item->line_total,
                    'credited'             => (float) ($credited[$item->id] ?? 0),
                    'refundable'           => round((float) $item->line_total - (float) ($credited[$item->id] ?? 0), 2),
                    'suggested_charge'     => $this->suggestedCharge($item),
                ])->values(),
            ],
            'creditNotes' => $invoice->creditNotes()->with('items')->get()->map(fn ($note) => [
                'id'              => $note->id,
                'credit_note_no'  => $note->credit_note_no,
                'credit_date'     => $note->credit_date?->format('Y-m-d'),
                'total_amount'    => (float) $note->total_amount,
                'charge_amount'   => (float) $note->charge_amount,
                'refunded_amount' => (float) $note->refunded_amount,
                'reason'          => $note->reason,
            ]),
        ]);
    }

    public function store(Request $request, Invoice $invoice, CreditNoteService $service)
    {
        $data = $request->validate([
            'credit_date'             => ['nullable', 'date'],
            'reason'                  => ['nullable', 'string', 'max:1000'],
            'lines'                   => ['required', 'array', 'min:1'],
            'lines.*.invoice_item_id' => ['required', 'integer'],
            'lines.*.amount'          => ['required', 'numeric', 'min:0'],
            'lines.*.charge'          => ['nullable', 'numeric', 'min:0'],
            'refund_amount'           => ['nullable', 'numeric', 'min:0'],
            'payment_method'          => ['nullable', 'string', 'max:50'],
            'payment_date'            => ['nullable', 'date'],
        ]);

        $creditNote = $service->issue($invoice, $data);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', sprintf(
                '%s issued for %s.%s',
                $creditNote->credit_note_no,
                number_format((float) $creditNote->total_amount, 2),
                (float) $creditNote->refunded_amount > 0
                    ? ' ' . number_format((float) $creditNote->refunded_amount, 2) . ' returned to the customer.'
                    : ' No money has been returned yet.'
            ));
    }

    public function download(Request $request, CreditNote $creditNote)
    {
        $creditNote->load(['items', 'invoice', 'client']);

        $pdf = Pdf::loadView('pdfs.credit_note', ['creditNote' => $creditNote])->setPaper('A4');
        $fileName = $creditNote->credit_note_no . '.pdf';

        return $request->query('action') === 'download'
            ? $pdf->download($fileName)
            : $pdf->stream($fileName);
    }

    /**
     * What the ticket's own cancellation policy implies, offered as a hint
     * only — the operator still types the charge.
     *
     * A ticket with no policy recorded suggests nothing: not knowing the terms
     * is not the same as the fare being non-refundable.
     */
    private function suggestedCharge($item): float
    {
        if ($item->source_type !== 'airline_ticket' || ! $item->source) {
            return 0.0;
        }

        $ticket = $item->source;

        $hasPolicy = $ticket->no_refund_hours
            || $ticket->free_cancellation_days
            || $ticket->partial_cancellation_percent;

        if (! $hasPolicy || ! $ticket->flight_date) {
            return 0.0;
        }

        $hoursLeft = now()->diffInHours($ticket->flight_date, false);
        $line      = (float) $item->line_total;

        if ($ticket->no_refund_hours && $hoursLeft <= (int) $ticket->no_refund_hours) {
            return round($line, 2);
        }

        if ($ticket->free_cancellation_days && $hoursLeft / 24 >= (int) $ticket->free_cancellation_days) {
            return 0.0;
        }

        if ($ticket->partial_cancellation_percent) {
            return round($line * (float) $ticket->partial_cancellation_percent / 100, 2);
        }

        return 0.0;
    }
}
