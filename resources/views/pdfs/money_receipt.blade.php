<!DOCTYPE html>
<html>
<head>
    <title>Money Receipt {{ $invoice->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 11px; margin: 0; padding: 15px; }
        h1 { margin: 0 0 4px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 6px; font-size: 10px; }
        th { background-color: #f3f4f6; text-align: left; font-size: 10px; }
        .muted { color: #6b7280; font-size: 10px; }
        .summary { width: 55%; margin-top: 10px; margin-left: auto; }
        .summary td { border: none; padding: 3px 0; font-size: 11px; }
        .right { text-align: right; }
        .total td { border-top: 1px solid #111827; font-weight: bold; font-size: 12px; padding-top: 5px; }
        .refund { color: #b91c1c; }
        .words { margin-top: 10px; font-size: 10px; font-style: italic; }
        .sign { margin-top: 45px; width: 100%; }
        .sign td { border: none; font-size: 10px; padding-top: 4px; }
        .sign .line { border-top: 1px solid #6b7280; width: 170px; }
        .stamp { margin-top: 12px; display: inline-block; border: 2px solid #047857; color: #047857;
                 padding: 4px 12px; font-weight: bold; font-size: 13px; letter-spacing: 1px; }
    </style>
</head>
<body>
    @include('pdfs.partials.company_header')

    <h1>Money Receipt</h1>
    <p class="muted">
        Receipt No: MR-{{ $invoice->invoice_no }} &nbsp;·&nbsp;
        Issued: {{ now()->format('d M Y') }} &nbsp;·&nbsp;
        Against Invoice: {{ $invoice->invoice_no }}
    </p>

    <table>
        <tbody>
            <tr>
                <td width="20%">Received From</td>
                <td width="30%">{{ $invoice->client_name }}</td>
                <td width="20%">Mobile</td>
                <td width="30%">{{ $invoice->client_mobile ?: '—' }}</td>
            </tr>
            <tr>
                <td>Organization</td>
                <td>{{ $invoice->organization_name ?: '—' }}</td>
                <td>Email</td>
                <td>{{ $invoice->client_email ?: '—' }}</td>
            </tr>
            <tr>
                <td>Against</td>
                <td colspan="3">{{ $invoice->service_type }} — Invoice {{ $invoice->invoice_no }} dated {{ $invoice->invoice_date->format('d M Y') }}</td>
            </tr>
        </tbody>
    </table>

    <h2 style="margin-top:14px; font-size:12px;">Payments Received</h2>

    @if ($payments->isEmpty())
        <p class="muted">No payment has been recorded against this invoice yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th width="6%">#</th>
                    <th width="18%">Date</th>
                    <th>Description</th>
                    <th width="18%">Method</th>
                    <th width="20%" class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $index => $payment)
                    <tr @class(['refund' => $payment->type === 'refund'])>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $payment->payment_date?->format('d M Y') ?? '—' }}</td>
                        <td>
                            {{ $payment->type === 'refund' ? 'Refund issued' : 'Payment received' }}
                            @if ($payment->notes) — {{ $payment->notes }} @endif
                        </td>
                        <td>{{ $payment->payment_method ?: '—' }}</td>
                        <td class="right">
                            {{ number_format((float) $payment->amount, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="summary">
        <tr>
            <td>Invoice Total</td>
            <td class="right">{{ number_format((float) $invoice->total_amount, 2) }}</td>
        </tr>
        <tr class="total">
            <td>Total Received</td>
            <td class="right">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
        </tr>
        <tr>
            <td>Balance Due</td>
            <td class="right">{{ number_format((float) $invoice->due_amount, 2) }}</td>
        </tr>
    </table>

    <p class="words">In words: {{ $amountInWords }}</p>

    @if ($invoice->payment_status === 'paid')
        <div class="stamp">PAID IN FULL</div>
    @endif

    <table class="sign">
        <tr>
            <td width="50%"><div class="line"></div>Received By</td>
            <td width="50%" class="right"><div class="line" style="margin-left:auto;"></div>Authorised Signature</td>
        </tr>
    </table>
</body>
</html>
