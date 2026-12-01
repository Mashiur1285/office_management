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

    <h1 class="report-title">Hotel Booking Report</h1>
    <p class="report-meta muted">
        {{ $records->count() }} booking(s)
        @if(!empty($filters['status'])) · Status: {{ \App\Models\HotelBooking::STATUSES[$filters['status']] ?? $filters['status'] }} @endif
        @if(!empty($filters['booking_type'])) · Type: {{ ucfirst($filters['booking_type']) }} @endif
        @if(!empty($filters['search'])) · Search: "{{ $filters['search'] }}" @endif
        · Generated {{ now()->format('d M Y') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th>Ref No</th>
                <th>Guest</th>
                <th>Hotel</th>
                <th>Stay</th>
                <th class="num">Rooms</th>
                <th class="num">Nights</th>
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
                        <strong>{{ $record->guest_name }}</strong>
                        <div class="muted">{{ $record->total_guests }} guest(s)</div>
                    </td>
                    <td>
                        <strong>{{ $record->hotel_name }}</strong>
                        <div class="muted">{{ trim($record->city . ', ' . $record->country, ', ') }}</div>
                        @if($record->confirmation_no)<div class="muted">Conf: {{ $record->confirmation_no }}</div>@endif
                    </td>
                    <td>{{ $fmt($record->check_in) }} &rarr; {{ $fmt($record->check_out) }}</td>
                    <td class="num">{{ $record->no_of_rooms }}</td>
                    <td class="num">{{ $record->nights }}</td>
                    <td>{{ $record->agent?->name ?: ($record->supplier_name ?: '—') }}</td>
                    <td class="num">{{ $money($record->purchase_price) }}</td>
                    <td class="num">{{ $money($record->total_amount) }}</td>
                    <td class="num paid">{{ $money($record->total_paid_amount) }}</td>
                    <td class="num due">{{ $money($record->due_amount) }}</td>
                    <td class="num">{{ $money($record->gross_profit) }}</td>
                    <td class="status">{{ \App\Models\HotelBooking::STATUSES[$record->status] ?? $record->status }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No hotel bookings found.</td></tr>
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
