<!DOCTYPE html>
<html>
<head>
    <title>{{ $reportMeta['title'] }}</title>
    <style>
        body { font-family: sans-serif; font-size: 9px; color: #1f2937; }
        h1 { margin: 8px 0 3px; color: #1d4ed8; font-size: 19px; }
        h2 { margin: 15px 0 6px; color: #374151; font-size: 12px; }
        .subtitle, .meta { color: #6b7280; margin: 0 0 8px; }
        .summary-grid { width: 100%; margin: 10px 0 14px; }
        .summary-grid td { width: 25%; padding: 8px; border: 1px solid #dbeafe; background: #eff6ff; }
        .summary-label { color: #4b5563; font-size: 8px; text-transform: uppercase; }
        .summary-value { color: #111827 !important; font-size: 15px; font-weight: bold; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; color: #4b5563; font-size: 8px; text-transform: uppercase; }
        td { font-size: 8px; }
        .right { text-align: right; }
        td.right.green, td.right.red, td.right.amber { color: #111827; }
        .green { color: #047857; font-weight: bold; }
        .red { color: #be123c; font-weight: bold; }
        .amber { color: #b45309; font-weight: bold; }
        .muted { color: #6b7280; }
        .small { font-size: 7px; color: #6b7280; }
        .section-break { page-break-before: always; }
    </style>
</head>
<body>
    @include('pdfs.partials.company_header')

    <h1>{{ $reportMeta['title'] }}</h1>
    <p class="subtitle">{{ $reportMeta['subtitle'] }}</p>
    <p class="meta">
        @if($reportView === 'dues')
            Outstanding balances as of {{ $report['summary']['as_of'] }}
        @else
            Period:
            @if($filters['from'] && $filters['to'])
                {{ $filters['from'] }} to {{ $filters['to'] }}
            @elseif($filters['from'])
                From {{ $filters['from'] }}
            @elseif($filters['to'])
                Until {{ $filters['to'] }}
            @else
                All time
            @endif
        @endif
    </p>

    <table class="summary-grid">
        <tr>
            @if($reportView === 'dues')
                <td>
                    <div class="summary-label">Outstanding due</div>
                    <div class="summary-value amber">{{ number_format($report['summary']['outstanding_due'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Due clients</div>
                    <div class="summary-value">{{ $report['summary']['due_clients'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Open accounts</div>
                    <div class="summary-value">{{ $report['summary']['due_accounts'] }}</div>
                </td>
            @else
                <td>
                    <div class="summary-label">Total received</div>
                    <div class="summary-value">{{ number_format($report['summary']['total_received'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Refunds</div>
                    <div class="summary-value red">{{ number_format($report['summary']['total_refunded'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Net collection</div>
                    <div class="summary-value green">{{ number_format($report['summary']['net_collection'], 2) }}</div>
                </td>
                <td>
                    @if($reportView === 'services')
                        <div class="summary-label">Outstanding due</div>
                        <div class="summary-value amber">{{ number_format($report['summary']['outstanding_due'], 2) }}</div>
                    @else
                        <div class="summary-label">Entries</div>
                        <div class="summary-value">{{ $report['summary']['transaction_count'] }}</div>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    @if($reportView === 'methods')
        <h2>Collections by payment method</h2>
        <table>
        <thead>
            <tr>
                <th>Method</th>
                <th class="right">Entries</th>
                <th class="right">Received</th>
                <th class="right">Refunds</th>
                <th class="right">Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['method_breakdown'] as $row)
                <tr>
                    <td>{{ $row['method'] }}</td>
                    <td class="right">{{ $row['transaction_count'] }}</td>
                    <td class="right">{{ number_format($row['received'], 2) }}</td>
                    <td class="right red">{{ number_format($row['refunded'], 2) }}</td>
                    <td class="right green">{{ number_format($row['net'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        </table>

        <h2>Collection sources</h2>
        <table>
            <thead>
                <tr>
                    <th>Source</th>
                    <th class="right">Entries</th>
                    <th class="right">Received</th>
                    <th class="right">Refunds</th>
                    <th class="right">Net</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['source_breakdown'] as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="right">{{ $row['transaction_count'] }}</td>
                        <td class="right">{{ number_format($row['received'], 2) }}</td>
                        <td class="right red">{{ number_format($row['refunded'], 2) }}</td>
                        <td class="right green">{{ number_format($row['net'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No collection sources found.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if($reportView === 'services')
        <h2>Service-wise financial summary</h2>
        <table>
        <thead>
            <tr>
                <th>Service</th>
                <th class="right">Entries</th>
                <th class="right">Received</th>
                <th class="right">Refunds</th>
                <th class="right">Net</th>
                <th class="right">Outstanding due</th>
                <th class="right">Open accounts</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['service_breakdown'] as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="right">{{ $row['transaction_count'] }}</td>
                    <td class="right">{{ number_format($row['received'], 2) }}</td>
                    <td class="right red">{{ number_format($row['refunded'], 2) }}</td>
                    <td class="right green">{{ number_format($row['net'], 2) }}</td>
                    <td class="right amber">{{ number_format($row['outstanding_due'], 2) }}</td>
                    <td class="right">{{ $row['due_accounts'] }}</td>
                </tr>
            @endforeach
        </tbody>
        </table>
    @endif

    @if($reportView === 'dues')
    <div>
        <h2>Due by client</h2>
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Mobile</th>
                    <th class="right">Accounts</th>
                    <th class="right">Billed</th>
                    <th class="right">Paid</th>
                    <th class="right">Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['due_clients'] as $row)
                    <tr>
                        <td>{{ $row['client_name'] }}</td>
                        <td>{{ $row['client_mobile'] ?: '-' }}</td>
                        <td class="right">{{ $row['account_count'] }}</td>
                        <td class="right">{{ number_format($row['billed'], 2) }}</td>
                        <td class="right green">{{ number_format($row['paid'], 2) }}</td>
                        <td class="right amber">{{ number_format($row['due'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No outstanding client due.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h2>Outstanding accounts</h2>
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Service</th>
                    <th>Reference</th>
                    <th>Description</th>
                    <th class="right">Total</th>
                    <th class="right">Paid</th>
                    <th class="right">Due</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['due_accounts'] as $row)
                    <tr>
                        <td>{{ $row['client_name'] }}</td>
                        <td>{{ $row['module_label'] }}</td>
                        <td>{{ $row['reference'] }}</td>
                        <td>{{ $row['description'] ?: '-' }}</td>
                        <td class="right">{{ number_format($row['total_amount'], 2) }}</td>
                        <td class="right green">{{ number_format($row['paid_amount'], 2) }}</td>
                        <td class="right amber">{{ number_format($row['due_amount'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">No outstanding account found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    @if($reportView === 'ledger')
    <div>
        <h2>Transaction ledger ({{ count($report['transactions']) }} entries)</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Service</th>
                    <th>Client</th>
                    <th>Reference</th>
                    <th>Source</th>
                    <th>Method</th>
                    <th class="right">Amount</th>
                    <th>Recorded by</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['transactions'] as $row)
                    <tr>
                        <td>{{ $row['payment_date'] ?: '-' }}</td>
                        <td class="{{ $row['type'] === 'refund' ? 'red' : 'green' }}">{{ $row['type_label'] }}</td>
                        <td>{{ $row['module_label'] }}</td>
                        <td>{{ $row['client_name'] }}</td>
                        <td>{{ $row['reference'] }}</td>
                        <td>{{ $row['source_label'] }}</td>
                        <td>{{ $row['payment_method'] }}</td>
                        <td class="right {{ $row['type'] === 'refund' ? 'red' : 'green' }}">{{ $row['type'] === 'refund' ? '' : '+' }}{{ number_format($row['amount'], 2) }}</td>
                        <td>{{ $row['created_by'] }}</td>
                        <td>{{ $row['notes'] ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">No transaction found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    @include('pdfs.partials.report_footer')
</body>
</html>
