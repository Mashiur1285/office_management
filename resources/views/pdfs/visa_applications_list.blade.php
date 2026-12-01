<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    @include('pdfs.partials.service_report_styles')
</head>
<body>
    @include('pdfs.partials.company_header')

    @php
        $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
        $money = fn ($n) => number_format((float) $n, 2);
    @endphp

    <h1 class="report-title">Visa Processing Report</h1>
    <p class="report-meta muted">
        {{ $records->count() }} application(s)
        @if(!empty($filters['status'])) · Status: {{ \App\Models\VisaApplication::STATUSES[$filters['status']] ?? $filters['status'] }} @endif
        @if(!empty($filters['visa_type'])) · Type: {{ \App\Models\VisaApplication::VISA_TYPES[$filters['visa_type']] ?? $filters['visa_type'] }} @endif
        @if(!empty($filters['search'])) · Search: "{{ $filters['search'] }}" @endif
        · Generated {{ now()->format('d M Y') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th>Ref No</th>
                <th>Applicant</th>
                <th>Destination</th>
                <th>Type</th>
                <th>Applied</th>
                <th>Agent / Supplier</th>
                <th>Referrer</th>
                <th class="num">Cost</th>
                <th class="num">Total</th>
                <th class="num">Paid</th>
                <th class="num">Due</th>
                <th class="num">Profit</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->booking_ref }}</td>
                    <td>
                        <strong>{{ $record->applicant_name }}</strong>
                        @if($record->passport_number)<div class="muted">{{ $record->passport_number }}</div>@endif
                    </td>
                    <td>{{ $record->destination_country }}</td>
                    <td>{{ \App\Models\VisaApplication::VISA_TYPES[$record->visa_type] ?? $record->visa_type }}</td>
                    <td>{{ $fmt($record->application_date) }}</td>
                    <td>{{ $record->agent?->name ?: ($record->supplier_name ?: '—') }}</td>
                    <td>
                        {{ $record->referrer_name ?: '—' }}
                        @if((float) $record->referrer_commission > 0)
                            <div class="muted">{{ $money($record->referrer_commission) }} · {{ ucfirst($record->referrer_commission_status) }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $money($record->purchase_price) }}</td>
                    <td class="num">{{ $money($record->total_amount) }}</td>
                    <td class="num paid">{{ $money($record->total_paid_amount) }}</td>
                    <td class="num due">{{ $money($record->due_amount) }}</td>
                    <td class="num">{{ $money($record->gross_profit) }}</td>
                    <td class="status">{{ \App\Models\VisaApplication::STATUSES[$record->status] ?? $record->status }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No visa applications found.</td></tr>
            @endforelse
        </tbody>
        @if($records->count())
            <tfoot>
                <tr>
                    <td colspan="7">Total ({{ $records->count() }})</td>
                    <td class="num">{{ $money($records->sum('purchase_price')) }}</td>
                    <td class="num">{{ $money($records->sum('total_amount')) }}</td>
                    <td class="num">{{ $money($records->sum(fn ($r) => $r->total_paid_amount)) }}</td>
                    <td class="num">{{ $money($records->sum(fn ($r) => $r->due_amount)) }}</td>
                    <td class="num">{{ $money($records->sum(fn ($r) => $r->gross_profit)) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>

    @include('pdfs.partials.report_footer')
</body>
</html>
