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

    <h1 class="report-title">Transport Booking Report</h1>
    <p class="report-meta muted">
        {{ $records->count() }} booking(s)
        @if(!empty($filters['status'])) · Status: {{ \App\Models\TransportBooking::STATUSES[$filters['status']] ?? $filters['status'] }} @endif
        @if(!empty($filters['service_type'])) · Service: {{ \App\Models\TransportBooking::SERVICE_TYPES[$filters['service_type']] ?? $filters['service_type'] }} @endif
        @if(!empty($filters['search'])) · Search: "{{ $filters['search'] }}" @endif
        · Generated {{ now()->format('d M Y') }}
    </p>

    <table class="data">
        <thead>
            <tr>
                <th>Ref No</th>
                <th>Passenger</th>
                <th>Service</th>
                <th>Vehicle</th>
                <th>Route</th>
                <th>Pickup</th>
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
                        <strong>{{ $record->passenger_name }}</strong>
                        <div class="muted">{{ $record->no_of_passengers }} pax</div>
                    </td>
                    <td>{{ \App\Models\TransportBooking::SERVICE_TYPES[$record->service_type] ?? $record->service_type }}</td>
                    <td>
                        {{ \App\Models\TransportBooking::TRANSPORT_TYPES[$record->transport_type] ?? $record->transport_type }}
                        <div class="muted">{{ $record->no_of_vehicles }} veh × {{ $record->no_of_days }} day(s)</div>
                        @if($record->vehicle_number)<div class="muted">{{ $record->vehicle_number }}</div>@endif
                    </td>
                    <td>{{ $record->pickup_location }} @if($record->dropoff_location) &rarr; {{ $record->dropoff_location }} @endif</td>
                    <td>
                        {{ $fmt($record->pickup_date) }}
                        @if($record->pickup_time)<div class="muted">{{ $record->pickup_time }}</div>@endif
                    </td>
                    <td>{{ $record->agent?->name ?: ($record->supplier_name ?: '—') }}</td>
                    <td class="num">{{ $money($record->purchase_price) }}</td>
                    <td class="num">{{ $money($record->total_amount) }}</td>
                    <td class="num paid">{{ $money($record->total_paid_amount) }}</td>
                    <td class="num due">{{ $money($record->due_amount) }}</td>
                    <td class="num">{{ $money($record->gross_profit) }}</td>
                    <td class="status">{{ \App\Models\TransportBooking::STATUSES[$record->status] ?? $record->status }}</td>
                </tr>
            @empty
                <tr><td colspan="13" style="text-align:center;">No transport bookings found.</td></tr>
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
