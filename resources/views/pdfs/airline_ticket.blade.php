<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Itinerary {{ $ticket->pnr ?? $ticket->flight_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #000000; font-size: 13px; line-height: 1.4; }
        table { border-collapse: collapse; }
        .muted { color: #000000; }
        .xs { font-size: 11px; }
        .sm { font-size: 12.5px; }
        .b { font-weight: bold; }
        .up { text-transform: uppercase; }

        .trip-title { font-size: 21px; font-weight: bold; color: #000000; padding: 6px 0 2px; }
        .trip-sub { font-size: 12px; color: #000000; }

        .section { margin-top: 14px; }
        .rule { border-top: 1px solid #d1d5db; margin: 8px 0; }

        .label { font-size: 10.5px; color: #000000; text-transform: uppercase; letter-spacing: 0.5px; }
        .val { font-size: 14px; font-weight: bold; color: #000000; }


        .flight-card { border: 1px solid #cbd5e1; border-radius: 6px; }
        .flight-head { background: #1a3a8f; color: #fff; padding: 8px 12px; }
        .flight-body td { padding: 9px 12px; vertical-align: top; }

        .route-code { font-size: 25px; font-weight: bold; color: #000000; }
        .route-city { font-size: 11px; color: #000000; }
        .arrow { color: #000000; font-size: 18px; padding: 0 8px; }

        .badge { display: inline-block; padding: 3px 9px; border-radius: 10px; font-size: 11px; font-weight: bold; text-transform: capitalize; }
        .b-confirmed { background: #e6f0ff; color: #1a3a8f; }
        .b-rescheduled { background: #fffbeb; color: #b45309; }
        .b-cancelled { background: #fef2f2; color: #b91c1c; }
        .b-flown { background: #f3f4f6; color: #4b5563; }

        table.pax { width: 100%; margin-top: 6px; }
        table.pax th { background: #f3f4f6; text-align: left; padding: 7px 10px; font-size: 10.5px; text-transform: uppercase; color: #000000; border: 1px solid #e5e7eb; }
        table.pax td { padding: 8px 10px; font-size: 13px; border: 1px solid #e5e7eb; }

        .info-note { font-size: 11px; color: #000000; font-style: italic; }

        .agency-name { font-size: 12px; font-weight: bold; color: #000000; text-transform: uppercase; line-height: 1.3; }
        .agency-line { font-size: 10px; color: #000000; text-transform: uppercase; line-height: 1.35; margin-top: 1px; }
    </style>
</head>
<body>
    @php
        $settings = \App\Models\Setting::getSettings();
        $airTicketName = $settings->air_ticket_app_name ?: ($settings->app_name ?? '');
        $airTicketTopGap = (float) ($settings->air_ticket_top_gap ?? 0);
        $airTicketAddress = $settings->air_ticket_company_address ?: $settings->company_address;
        $airTicketPhone = $settings->air_ticket_company_phone ?: $settings->company_phone;
        $airTicketEmail = $settings->air_ticket_company_email ?: $settings->company_email;
        $airTicketCaab = $settings->air_ticket_caab_reg_no ?: $settings->caab_reg_no;
        $airTicketIata = $settings->air_ticket_iata_number ?: $settings->iata_number;
        $airTicketConsultant = $settings->air_ticket_travel_consultant ?: $settings->travel_consultant;
        $airTicketFooterNote = $settings->air_ticket_footer_note;
        $airTicketFooterAddress = $settings->air_ticket_footer_company_address;
        $airTicketFooterPhone = $settings->air_ticket_footer_company_phone;
        $airTicketFooterEmail = $settings->air_ticket_footer_company_email;
        $airTicketFooterCaab = $settings->air_ticket_footer_caab_reg_no;
        $airTicketFooterIata = $settings->air_ticket_footer_iata_number;
        $airTicketFooterConsultant = $settings->air_ticket_footer_travel_consultant;
        $airTicketHeaderLayout = $settings->air_ticket_header_layout ?: 'right';
        $airTicketFooterLayout = $settings->air_ticket_footer_layout ?: 'left';
        $hasAirTicketAgency = $airTicketName || $airTicketAddress || $airTicketPhone || $airTicketEmail || $airTicketCaab || $airTicketIata || $airTicketConsultant;
        $airTicketLogo = ($settings->air_ticket_logo_path && \Storage::disk('public')->exists($settings->air_ticket_logo_path))
            ? storage_path('app/public/' . $settings->air_ticket_logo_path)
            : (($settings->logo_path && \Storage::disk('public')->exists($settings->logo_path))
                ? storage_path('app/public/' . $settings->logo_path)
                : public_path('images/aurora.jpeg'));
        $airTicketHeaderImage = ($settings->air_ticket_header_image_path && \Storage::disk('public')->exists($settings->air_ticket_header_image_path))
            ? storage_path('app/public/' . $settings->air_ticket_header_image_path)
            : null;
        $fmt      = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
        $dayName  = $ticket->flight_date ? strtoupper(\Illuminate\Support\Carbon::parse($ticket->flight_date)->format('l')) : '';
        $depDate  = $ticket->flight_date ? \Illuminate\Support\Carbon::parse($ticket->flight_date)->format('d M Y') : '';
        $arrTitleDate = $ticket->arrival_date
            ? \Illuminate\Support\Carbon::parse($ticket->arrival_date)->format('d M Y')
            : $depDate;

        $passengers = array_merge(
            [[
                'passenger_name'  => $ticket->passenger_name,
                'passport_number' => $ticket->passport_number,
                'ticket_number'   => $ticket->ticket_number,
            ]],
            $ticket->additional_passengers ?? []
        );

        // Duration between departure and arrival (if both times available).
        $duration = null;
        if ($ticket->departure_time && $ticket->arrival_time) {
            try {
                $depDay = $ticket->flight_date ? \Illuminate\Support\Carbon::parse($ticket->flight_date)->format('Y-m-d') : now()->toDateString();
                $arrDay = $ticket->arrival_date
                    ? \Illuminate\Support\Carbon::parse($ticket->arrival_date)->format('Y-m-d')
                    : $depDay;
                $dep = \Illuminate\Support\Carbon::parse($depDay . ' ' . $ticket->departure_time);
                $arr = \Illuminate\Support\Carbon::parse($arrDay . ' ' . $ticket->arrival_time);
                if ($arr->lessThanOrEqualTo($dep)) { $arr->addDay(); }
                $mins = $dep->diffInMinutes($arr);
                $duration = intdiv($mins, 60) . 'hr(s) ' . ($mins % 60) . 'min(s)';
            } catch (\Throwable $e) { $duration = null; }
        }

        // Split "CODE - City name" into code + city if the field uses that pattern.
        $splitLoc = function ($loc) {
            if (! $loc) return ['code' => '—', 'city' => ''];
            if (str_contains($loc, ' - ')) {
                [$code, $city] = explode(' - ', $loc, 2);
                return ['code' => trim($code), 'city' => trim($city)];
            }
            return ['code' => $loc, 'city' => ''];
        };
        $from = $splitLoc($ticket->origin);
        $to   = $splitLoc($ticket->destination);
    @endphp

    @if($airTicketTopGap > 0)
        <style>
            @page { margin-top: {{ $airTicketTopGap }}in; }
        </style>
    @endif

    @if($settings->letterhead_enabled)
        @if($airTicketHeaderImage)
            <div style="border-bottom:2px solid #1a3a8f; padding-bottom:8px; margin-bottom:10px;">
                <img src="{{ $airTicketHeaderImage }}" alt="Air Ticket Letterhead" style="width:100%; max-height:110px; object-fit:contain;" />
            </div>
        @else
            @if($airTicketHeaderLayout === 'center')
                <div style="border-bottom:2px solid #1a3a8f; padding-bottom:8px; margin-bottom:10px; text-align:center;">
                    @if($airTicketLogo)
                        <div style="margin-bottom:6px;">
                            <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:40px; width:auto; max-width:150px; object-fit:contain;" />
                        </div>
                    @endif
                    @if($airTicketName)
                        <div style="font-size:16px; font-weight:800; color:#1a3a8f; letter-spacing:0.03em; text-transform:uppercase;">{{ $airTicketName }}</div>
                    @endif
                    @if($settings->air_ticket_company_tagline)
                        <div style="font-size:8px; color:#64748b; margin-top:2px; letter-spacing:0.05em; text-transform:uppercase;">
                            {{ $settings->air_ticket_company_tagline }}
                        </div>
                    @endif
                </div>
            @else
                <table style="width:100%; border-collapse:collapse; border:none; margin-bottom:10px; padding-bottom:8px; border-bottom:2px solid #1a3a8f;">
                    <tr>
                        @if($airTicketHeaderLayout === 'right')
                            <td style="border:none; vertical-align:middle; text-align:left;">
                                @if($airTicketName)
                                    <div style="font-size:16px; font-weight:800; color:#1a3a8f; letter-spacing:0.03em; text-transform:uppercase;">{{ $airTicketName }}</div>
                                @endif
                                @if($settings->air_ticket_company_tagline)
                                    <div style="font-size:8px; color:#64748b; margin-top:2px; letter-spacing:0.05em; text-transform:uppercase;">
                                        {{ $settings->air_ticket_company_tagline }}
                                    </div>
                                @endif
                            </td>
                            <td style="border:none; width:150px; vertical-align:middle; padding-left:10px; text-align:right;">
                                @if($airTicketLogo)
                                    <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:40px; width:auto; max-width:140px; object-fit:contain; margin-left:auto;" />
                                @endif
                            </td>
                        @else
                            <td style="border:none; width:150px; vertical-align:middle; padding-right:10px;">
                                @if($airTicketLogo)
                                    <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:40px; width:auto; max-width:140px; object-fit:contain;" />
                                @endif
                            </td>
                            <td style="border:none; vertical-align:middle;">
                                @if($airTicketName)
                                    <div style="font-size:16px; font-weight:800; color:#1a3a8f; letter-spacing:0.03em; text-transform:uppercase;">{{ $airTicketName }}</div>
                                @endif
                                @if($settings->air_ticket_company_tagline)
                                    <div style="font-size:8px; color:#64748b; margin-top:2px; letter-spacing:0.05em; text-transform:uppercase;">
                                        {{ $settings->air_ticket_company_tagline }}
                                    </div>
                                @endif
                            </td>
                        @endif
                    </tr>
                </table>
            @endif
        @endif
    @endif

    <!-- Trip title -->
    <div class="trip-title">{{ $depDate }} &nbsp;&#9654;&nbsp; {{ $arrTitleDate }} &nbsp; TRIP TO {{ strtoupper($to['city'] ?: $to['code']) }}</div>

    <!-- Prepared For + agency details -->
    <table style="width:100%; margin-top:6px;">
        <tr>
            <td style="width:{{ $hasAirTicketAgency ? '52%' : '100%' }}; vertical-align:top;">
                <div class="label">Prepared For</div>
                @foreach($passengers as $p)
                    <div class="val" style="margin-top:2px;">{{ strtoupper($p['passenger_name'] ?? '') }}</div>
                @endforeach
            </td>
            @if($hasAirTicketAgency)
                <td style="width:48%; vertical-align:top; padding-left:12px;">
                    @if($airTicketName)
                        <div class="agency-name">{{ strtoupper($airTicketName) }}</div>
                    @endif
                    @if($airTicketAddress)
                        <div class="agency-line">{{ $airTicketAddress }}</div>
                    @endif
                    @if($airTicketPhone)
                        <div class="agency-line">Mobile: {{ $airTicketPhone }}</div>
                    @endif
                    @if($airTicketEmail)
                        <div class="agency-line">Email: {{ $airTicketEmail }}</div>
                    @endif
                    @if($airTicketCaab || $airTicketIata)
                        <div class="agency-line">
                            @if($airTicketCaab)CAAB REG NO : {{ $airTicketCaab }}@endif
                            @if($airTicketCaab && $airTicketIata) &nbsp;|&nbsp; @endif
                            @if($airTicketIata)IATA NUMBER : {{ $airTicketIata }}@endif
                        </div>
                    @endif
                    @if($airTicketConsultant)
                        <div class="agency-line">TRAVEL CONSULTANT {{ strtoupper($airTicketConsultant) }}</div>
                    @endif
                </td>
            @endif
        </tr>
    </table>

    <!-- Reservation codes -->
    <table style="width:100%; margin-top:10px;">
        <tr>
            <td style="width:26%; vertical-align:top;">
                <div class="label">Airline PNR Number</div>
                <div class="val" style="font-family: DejaVu Sans Mono, monospace;">{{ $ticket->pnr ?: '—' }}</div>
            </td>
            <td style="width:26%; vertical-align:top;">
                <div class="label">Reservation / Guest PNR</div>
                <div class="val" style="font-family: DejaVu Sans Mono, monospace;">{{ $ticket->reservation_pnr ?: '—' }}</div>
            </td>
            <td style="width:48%; vertical-align:bottom; text-align:right;">
                @if($ticket->issue_date)
                    <div class="xs">Issue Date: <span class="b">{{ $fmt($ticket->issue_date) }}</span></div>
                @endif
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <!-- Departure line -->
    <table style="width:100%;">
        <tr>
            <td style="vertical-align:middle;">
                <span style="color:#000000; font-size:17px;">&#9992;</span>
                <span class="b up" style="font-size:17px; color:#000000; letter-spacing:0.5px;">Departure:</span>
                <span class="b" style="font-size:17px; color:#000000;">{{ $dayName }} {{ $depDate }}</span>
            </td>
            <td style="text-align:right;">
                <span class="info-note">Please verify flight times prior to departure</span>
            </td>
        </tr>
    </table>

    <!-- Flight cards: one per segment of the journey -->
    @php
        $journey = $ticket->itinerary()->values();
        $legTitle = function (int $index) use ($ticket, $journey) {
            if ($journey->count() < 2) return null;
            if ($ticket->trip_type === 'round_trip') return $index === 0 ? 'OUTBOUND' : 'RETURN';
            return 'FLIGHT ' . ($index + 1);
        };
        $legDuration = function ($leg) {
            if (! $leg->departure_time || ! $leg->arrival_time) return null;
            try {
                $depDay = $leg->departure_date ? $leg->departure_date->format('Y-m-d') : now()->toDateString();
                $arrDay = $leg->arrival_date ? $leg->arrival_date->format('Y-m-d') : $depDay;
                $dep = \Illuminate\Support\Carbon::parse($depDay . ' ' . $leg->departure_time);
                $arr = \Illuminate\Support\Carbon::parse($arrDay . ' ' . $leg->arrival_time);
                if ($arr->lessThanOrEqualTo($dep)) { $arr->addDay(); }
                $mins = (int) $dep->diffInMinutes($arr);
                return intdiv($mins, 60) . 'hr(s) ' . ($mins % 60) . 'min(s)';
            } catch (\Throwable $e) { return null; }
        };
        $hhmm = fn ($t) => $t ? substr((string) $t, 0, 5) : null;
    @endphp

    @foreach($journey as $index => $leg)
        @php
            $legFrom = $splitLoc($leg->origin);
            $legTo   = $splitLoc($leg->destination);
            $title   = $legTitle($index);
        @endphp

        <div class="flight-card section">
            @if($title)
                <div class="xs b up" style="padding:6px 14px 0; color:#1d4ed8; letter-spacing:1px;">{{ $title }}</div>
            @endif
            <table style="width:100%;">
                <tr>
                    <!-- Airline + duration / cabin / status -->
                    <td style="width:30%; vertical-align:top; padding:12px 14px;">
                        <div class="b up" style="font-size:15px; color:#111827; line-height:1.25;">{{ $leg->airline_name ?: $ticket->airline_name }}</div>
                        <div class="b" style="font-size:14px; color:#000000; margin-top:3px;">{{ $leg->flight_number ?: ($index === 0 ? $ticket->flight_number : '') }}</div>

                        <div style="margin-top:14px;">
                            <div class="label">Duration:</div>
                            <div class="sm b">{{ $legDuration($leg) ?: '—' }}</div>
                        </div>
                        <div style="margin-top:9px;">
                            <div class="label">Cabin:</div>
                            <div class="sm b">{{ $leg->ticket_class ?: ($ticket->ticket_class ?: '—') }}</div>
                        </div>
                        <div style="margin-top:9px;">
                            <div class="label">Status:</div>
                            <div style="margin-top:2px;"><span class="badge b-{{ $ticket->status }}">{{ $ticket->status }}</span></div>
                            @if($index === 0 && $ticket->original_flight_date)
                                <div class="xs" style="text-decoration:line-through; color:#ef4444; margin-top:3px;">was {{ $fmt($ticket->original_flight_date) }}</div>
                            @endif
                        </div>
                    </td>

                    <!-- From -->
                    <td style="width:35%; vertical-align:top; padding:12px 14px; border-left:1px solid #e5e7eb;">
                        <div class="route-code">{{ $legFrom['code'] }}</div>
                        @if($legFrom['city'])<div class="route-city">{{ $legFrom['city'] }}</div>@endif

                        <div style="margin-top:14px;">
                            <div class="label">Departing At:</div>
                            <div class="val">{{ $hhmm($leg->departure_time) ?: '—' }}</div>
                        </div>
                        <div class="xs muted" style="margin-top:8px;">{{ $fmt($leg->departure_date) }}</div>
                        @if($leg->departure_terminal)<div class="xs muted" style="margin-top:2px;">Terminal: {{ $leg->departure_terminal }}</div>@endif
                        @if($leg->departure_gate)<div class="xs muted" style="margin-top:2px;">Gate: {{ $leg->departure_gate }}</div>@endif
                    </td>

                    <!-- To -->
                    <td style="width:35%; vertical-align:top; padding:12px 14px; border-left:1px solid #e5e7eb;">
                        <div class="route-code"><span class="arrow" style="padding:0 4px 0 0;">&#9992;</span>{{ $legTo['code'] }}</div>
                        @if($legTo['city'])<div class="route-city">{{ $legTo['city'] }}</div>@endif

                        <div style="margin-top:14px;">
                            <div class="label">Arriving At:</div>
                            <div class="val">{{ $hhmm($leg->arrival_time) ?: '—' }}</div>
                        </div>
                        @if($leg->arrival_date)<div class="xs muted" style="margin-top:8px;">{{ $fmt($leg->arrival_date) }}</div>@endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Transit stops on this flight -->
        @if($leg->has_transit && !empty($leg->transits))
            <div class="section">
                <span class="label" style="color:#b45309;">Transit:</span>
                @foreach($leg->transits as $i => $t)
                    @php
                        $when = function (?string $date, ?string $time) use ($fmt) {
                            return trim(($date ? $fmt($date) : '') . ' ' . ($time ?? ''));
                        };
                        $arrival   = $when($t['arrival_date'] ?? null, $t['arrival_time'] ?? null);
                        $departure = $when($t['departure_date'] ?? null, $t['departure_time'] ?? null);

                        $tExtra = implode(', ', array_filter([
                            $arrival ? 'in ' . $arrival : null,
                            $departure ? 'out ' . $departure : null,
                            !empty($t['layover']) ? 'layover ' . $t['layover'] : null,
                        ]));
                    @endphp
                    <span class="sm">{{ $i + 1 }}. {{ $t['at'] ?? '' }}{{ $tExtra ? " ({$tExtra})" : '' }}</span>
                @endforeach
            </div>
        @endif

        @if($leg->connectionAfter($journey->get($index + 1)))
            <div class="section xs b" style="color:#1d4ed8;">
                {{ $leg->connectionAfter($journey->get($index + 1)) }} in {{ $legTo['code'] }} before the next flight
            </div>
        @endif
    @endforeach

    <!-- Baggage -->
    @if($ticket->hand_luggage_max_weight || $ticket->cabin_luggage_max_weight)
    <div class="section sm">
        @if($ticket->cabin_luggage_max_weight)
            <div><span class="b">Checked Baggage:</span> Max {{ $ticket->cabin_luggage_max_weight }} kg</div>
        @endif
        @if($ticket->hand_luggage_max_weight)
            <div><span class="b">Cabin Baggage:</span> Max {{ $ticket->hand_luggage_max_weight }} kg</div>
        @endif
    </div>
    @endif

    <!-- Passenger / eTicket table -->
    <div class="section">
        <table class="pax">
            <tr>
                <th style="width:50%;">Passenger Name</th>
                <th style="width:25%;">Seats</th>
                <th style="width:25%;">eTicket Receipt(s)</th>
            </tr>
            @foreach($passengers as $p)
                <tr>
                    <td>&raquo; {{ strtoupper($p['passenger_name'] ?? '—') }}</td>
                    <td class="muted">Check-In Required</td>
                    <td style="font-family: DejaVu Sans Mono, monospace;">{{ ($p['ticket_number'] ?? '') ?: '—' }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    @if($ticket->notes)
        <div class="section xs muted"><span class="b">Notes:</span> {{ $ticket->notes }}</div>
    @endif

    @if($settings->letterhead_enabled)
        <div style="width:100%; margin-top:20px; border-top:2px solid #1a3a8f;">
            @if($airTicketFooterNote)
                <div style="padding:6px 0 4px; text-align:center; font-size:10px; color:#6b7280; font-style:italic;">
                    {{ $airTicketFooterNote }}
                </div>
            @endif

            @if($airTicketFooterLayout === 'center')
                <div style="padding-top:6px; text-align:center; font-size:10px; color:#4b5563; line-height:1.45;">
                    @if($airTicketLogo)
                        <div style="margin-bottom:6px;">
                            <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:36px; width:auto; max-width:120px; object-fit:contain; margin:0 auto;" />
                        </div>
                    @endif
                    @if($airTicketName)
                        <div style="font-weight:700; color:#1a3a8f; text-transform:uppercase;">{{ $airTicketName }}</div>
                    @endif
                    @if($airTicketFooterAddress)<div><strong>Address:</strong> {{ $airTicketFooterAddress }}</div>@endif
                    @if($airTicketFooterPhone)<div><strong>Mobile:</strong> {{ $airTicketFooterPhone }}</div>@endif
                    @if($airTicketFooterEmail)<div><strong>Email:</strong> {{ $airTicketFooterEmail }}</div>@endif
                    @if($airTicketFooterCaab || $airTicketFooterIata || $airTicketFooterConsultant)
                        <div>
                            @if($airTicketFooterCaab)<strong>CAAB Reg:</strong> {{ $airTicketFooterCaab }}@endif
                            @if($airTicketFooterIata) | <strong>IATA:</strong> {{ $airTicketFooterIata }}@endif
                            @if($airTicketFooterConsultant) | <strong>Consultant:</strong> {{ $airTicketFooterConsultant }}@endif
                        </div>
                    @endif
                </div>
            @else
                <table style="width:100%; border-collapse:collapse;">
                    <tr>
                        @if($airTicketFooterLayout === 'right')
                            <td style="padding-top:6px; font-size:10px; color:#4b5563; line-height:1.45;">
                                @if($airTicketName)
                                    <div style="font-weight:700; color:#1a3a8f; text-transform:uppercase;">{{ $airTicketName }}</div>
                                @endif
                                @if($airTicketFooterAddress)<div><strong>Address:</strong> {{ $airTicketFooterAddress }}</div>@endif
                                @if($airTicketFooterPhone)<div><strong>Mobile:</strong> {{ $airTicketFooterPhone }}</div>@endif
                                @if($airTicketFooterEmail)<div><strong>Email:</strong> {{ $airTicketFooterEmail }}</div>@endif
                                @if($airTicketFooterCaab || $airTicketFooterIata || $airTicketFooterConsultant)
                                    <div>
                                        @if($airTicketFooterCaab)<strong>CAAB Reg:</strong> {{ $airTicketFooterCaab }}@endif
                                        @if($airTicketFooterIata) | <strong>IATA:</strong> {{ $airTicketFooterIata }}@endif
                                        @if($airTicketFooterConsultant) | <strong>Consultant:</strong> {{ $airTicketFooterConsultant }}@endif
                                    </div>
                                @endif
                            </td>
                            <td style="width:120px; padding-top:6px; padding-left:12px; vertical-align:top; text-align:right;">
                                @if($airTicketLogo)
                                    <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:36px; width:auto; max-width:110px; object-fit:contain; margin-left:auto;" />
                                @endif
                            </td>
                        @else
                            <td style="width:120px; padding-top:6px; padding-right:12px; vertical-align:top;">
                                @if($airTicketLogo)
                                    <img src="{{ $airTicketLogo }}" alt="Logo" style="display:block; height:36px; width:auto; max-width:110px; object-fit:contain;" />
                                @endif
                            </td>
                            <td style="padding-top:6px; font-size:10px; color:#4b5563; line-height:1.45;">
                                @if($airTicketName)
                                    <div style="font-weight:700; color:#1a3a8f; text-transform:uppercase;">{{ $airTicketName }}</div>
                                @endif
                                @if($airTicketFooterAddress)<div><strong>Address:</strong> {{ $airTicketFooterAddress }}</div>@endif
                                @if($airTicketFooterPhone)<div><strong>Mobile:</strong> {{ $airTicketFooterPhone }}</div>@endif
                                @if($airTicketFooterEmail)<div><strong>Email:</strong> {{ $airTicketFooterEmail }}</div>@endif
                                @if($airTicketFooterCaab || $airTicketFooterIata || $airTicketFooterConsultant)
                                    <div>
                                        @if($airTicketFooterCaab)<strong>CAAB Reg:</strong> {{ $airTicketFooterCaab }}@endif
                                        @if($airTicketFooterIata) | <strong>IATA:</strong> {{ $airTicketFooterIata }}@endif
                                        @if($airTicketFooterConsultant) | <strong>Consultant:</strong> {{ $airTicketFooterConsultant }}@endif
                                    </div>
                                @endif
                            </td>
                        @endif
                    </tr>
                </table>
            @endif
        </div>
    @endif
</body>
</html>
