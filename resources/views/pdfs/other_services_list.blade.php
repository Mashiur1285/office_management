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

    <h1 class="report-title">Other Services Report</h1>
    <p class="report-meta muted">
        {{ $records->count() }} record(s)
        @if(!empty($filters['category'])) · Category: {{ \App\Models\OtherService::CATEGORIES[$filters['category']] ?? $filters['category'] }} @endif
        @if(!empty($filters['status'])) · Status: {{ \App\Models\OtherService::STATUSES[$filters['status']] ?? $filters['status'] }} @endif
        @if(!empty($filters['search'])) · Search: "{{ $filters['search'] }}" @endif
        · Generated {{ now()->format('d M Y') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th>Ref No</th>
                <th>Category</th>
                <th>Customer</th>
                <th>Service</th>
                <th>Detail</th>
                <th>Service Date</th>
                <th>Agent / Supplier</th>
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
                    <td>{{ \App\Models\OtherService::CATEGORIES[$record->service_category] ?? $record->service_category }}</td>
                    <td>
                        <strong>{{ $record->customer_name }}</strong>
                        @if($record->customer_phone)<div class="muted">{{ $record->customer_phone }}</div>@endif
                    </td>
                    <td>{{ $record->service_name }}</td>
                    <td>
                        @if($record->institution_name)
                            {{ $record->institution_name }}
                            <div class="muted">{{ trim($record->course_name . ' · ' . $record->intake_session, ' ·') }}</div>
                        @elseif($record->employer_name)
                            {{ $record->employer_name }}
                            <div class="muted">{{ trim($record->job_title . ' · ' . $record->destination_country, ' ·') }}</div>
                        @elseif($record->hospital_name)
                            {{ $record->hospital_name }}
                            <div class="muted">{{ $record->treatment_type }}</div>
                        @else
                            {{ $record->destination_country ?: '—' }}
                        @endif
                    </td>
                    <td>{{ $fmt($record->service_date) }}</td>
                    <td>{{ $record->agent?->name ?: ($record->supplier_name ?: '—') }}</td>
                    <td class="num">{{ $money($record->purchase_price) }}</td>
                    <td class="num">{{ $money($record->total_amount) }}</td>
                    <td class="num paid">{{ $money($record->total_paid_amount) }}</td>
                    <td class="num due">{{ $money($record->due_amount) }}</td>
                    <td class="num">{{ $money($record->gross_profit) }}</td>
                    <td class="status">{{ \App\Models\OtherService::STATUSES[$record->status] ?? $record->status }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No service records found.</td></tr>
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
