<!DOCTYPE html>
<html>
<head>
    <title>Credit Note {{ $creditNote->credit_note_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 11px; margin: 0; padding: 15px; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        h2 { margin: 14px 0 4px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 6px; font-size: 10px; }
        th { background-color: #f3f4f6; text-align: left; }
        .muted { color: #6b7280; font-size: 10px; }
        .right { text-align: right; }
        .summary { width: 55%; margin-top: 10px; margin-left: auto; }
        .summary td { border: none; padding: 3px 0; font-size: 11px; }
        .total td { border-top: 1px solid #111827; font-weight: bold; font-size: 12px; padding-top: 5px; }
        .reason { margin-top: 10px; font-size: 10px; }
        .sign { margin-top: 45px; width: 100%; }
        .sign td { border: none; font-size: 10px; padding-top: 4px; }
        .sign .line { border-top: 1px solid #6b7280; width: 170px; }
    </style>
</head>
<body>
    @include('pdfs.partials.company_header')

    <h1>Credit Note</h1>
    <p class="muted">
        Credit Note No: {{ $creditNote->credit_note_no }} &nbsp;·&nbsp;
        Date: {{ $creditNote->credit_date?->format('d M Y') }} &nbsp;·&nbsp;
        Against Invoice: {{ $creditNote->invoice->invoice_no }}
        ({{ $creditNote->invoice->invoice_date?->format('d M Y') }})
    </p>

    <table>
        <tbody>
            <tr>
                <td width="20%">Issued To</td>
                <td width="30%">{{ $creditNote->invoice->client_name }}</td>
                <td width="20%">Mobile</td>
                <td width="30%">{{ $creditNote->invoice->client_mobile ?: '—' }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Items Credited</h2>
    <table>
        <thead>
            <tr>
                <th width="6%">#</th>
                <th>Description</th>
                <th width="17%" class="right">Billed</th>
                <th width="17%" class="right">Charge Kept</th>
                <th width="17%" class="right">Credited</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($creditNote->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format((float) $item->line_amount, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->charge_amount, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->credit_amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td>Amount Selected</td>
            <td class="right">{{ number_format((float) $creditNote->selected_amount, 2) }}</td>
        </tr>
        <tr>
            <td>Cancellation Charge Retained</td>
            <td class="right">{{ number_format((float) $creditNote->charge_amount, 2) }}</td>
        </tr>
        <tr class="total">
            <td>Total Credited</td>
            <td class="right">{{ number_format((float) $creditNote->total_amount, 2) }}</td>
        </tr>
        <tr>
            <td>Refunded So Far</td>
            <td class="right">{{ number_format((float) $creditNote->refunded_amount, 2) }}</td>
        </tr>
        @if ($creditNote->unrefunded_amount > 0)
            <tr>
                <td>Still To Return</td>
                <td class="right">{{ number_format($creditNote->unrefunded_amount, 2) }}</td>
            </tr>
        @endif
    </table>

    @if ($creditNote->reason)
        <p class="reason"><strong>Reason:</strong> {{ $creditNote->reason }}</p>
    @endif

    <p class="muted" style="margin-top:12px;">
        This credit note reduces the amount payable on invoice {{ $creditNote->invoice->invoice_no }}.
        The invoice itself remains unchanged.
    </p>

    <table class="sign">
        <tr>
            <td width="50%"><div class="line"></div>Received By</td>
            <td width="50%" class="right"><div class="line" style="margin-left:auto;"></div>Authorised Signature</td>
        </tr>
    </table>
</body>
</html>
