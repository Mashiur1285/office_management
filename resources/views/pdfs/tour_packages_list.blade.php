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

    <h1 class="report-title">Tour Package Report</h1>
    <p class="report-meta muted">
        {{ $records->count() }} booking(s)
        @if(!empty($filters['status'])) · Status: {{ \App\Models\TourPackage::STATUSES[$filters['status']] ?? $filters['status'] }} @endif
        @if(!empty($filters['package_type'])) · Type: {{ \App\Models\TourPackage::PACKAGE_TYPES[$filters['package_type']] ?? $filters['package_type'] }} @endif
        @if(!empty($filters['search'])) · Search: "{{ $filters['search'] }}" @endif
        · Generated {{ now()->format('d M Y') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th>Ref No</th>
                <th>Lead Traveller</th>
                <th>Package</th>
                <th>Destination</th>
                <th>Travel Dates</th>
                <th class="num">Pax</th>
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
                    <td>
                        <strong>{{ $record->lead_traveller_name }}</strong>
                        @if($record->lead_traveller_phone)<div class="muted">{{ $record->lead_traveller_phone }}</div>@endif
                    </td>
                    <td>
                        <strong>{{ $record->package_name }}</strong>
                        <div class="muted">{{ \App\Models\TourPackage::PACKAGE_TYPES[$record->package_type] ?? $record->package_type }}</div>
                    </td>
                    <td>
                        {{ $record->destination_country }}
                        @if($record->destination_cities)<div class="muted">{{ $record->destination_cities }}</div>@endif
                    </td>
                    <td>
                        {{ $fmt($record->departure_date) }} &rarr; {{ $fmt($record->return_date) }}
                        <div class="muted">{{ $record->duration_days }}D / {{ $record->duration_nights }}N</div>
                    </td>
                    <td class="num">{{ $record->total_pax }}</td>
                    <td>{{ $record->agent?->name ?: ($record->supplier_name ?: '—') }}</td>
                    <td class="num">{{ $money($record->purchase_price) }}</td>
                    <td class="num">{{ $money($record->total_amount) }}</td>
                    <td class="num paid">{{ $money($record->total_paid_amount) }}</td>
                    <td class="num due">{{ $money($record->due_amount) }}</td>
                    <td class="num">{{ $money($record->gross_profit) }}</td>
                    <td class="status">{{ \App\Models\TourPackage::STATUSES[$record->status] ?? $record->status }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No tour packages found.</td></tr>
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
