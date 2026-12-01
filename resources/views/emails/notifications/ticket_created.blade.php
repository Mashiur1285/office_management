<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticket Confirmed – {{ $flightNumber }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f0f4f8;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #374151;
            line-height: 1.6;
        }
        table { border-collapse: collapse; }
        .wrapper { width: 100%; background-color: #f0f4f8; padding: 40px 0; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); overflow: hidden; }
        .header { background: linear-gradient(135deg, #166534 0%, #15803d 100%); padding: 32px 40px; text-align: center; }
        .header-badge { display: inline-block; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); border-radius: 30px; padding: 6px 18px; color: #ffffff; font-size: 12px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 16px; }
        .header-icon { display: inline-block; width: 56px; height: 56px; background: rgba(255,255,255,0.15); border-radius: 50%; line-height: 56px; font-size: 28px; margin-bottom: 12px; }
        .header h1 { margin: 0; color: #ffffff; font-size: 22px; font-weight: 700; }
        .header p { margin: 6px 0 0; color: rgba(255,255,255,0.75); font-size: 14px; }
        .content { padding: 32px 40px; }
        .greeting { font-size: 17px; color: #111827; font-weight: 600; margin: 0 0 10px; }
        .intro { font-size: 15px; color: #4b5563; margin: 0 0 28px; }

        .route-banner { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px 24px; margin-bottom: 24px; text-align: center; }
        .route-banner .airline { font-size: 13px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 12px; }
        .city { font-size: 26px; font-weight: 800; color: #111827; letter-spacing: 1px; }
        .route-arrow { margin: 0 16px; color: #9ca3af; font-size: 18px; }
        .flight-no { margin-top: 10px; font-size: 13px; color: #6b7280; font-weight: 500; }

        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9ca3af; margin: 24px 0 8px; }
        .info-row { display: flex; gap: 8px; padding: 10px 0; border-bottom: 1px solid #f3f4f6; font-size: 14px; }
        .info-row:last-child { border-bottom: none; }
        .info-label { width: 150px; color: #6b7280; flex-shrink: 0; }
        .info-value { color: #111827; font-weight: 500; }

        .transit-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 16px; margin-top: 8px; font-size: 13px; }
        .transit-item { padding: 6px 0; border-bottom: 1px dashed #fde68a; }
        .transit-item:last-child { border-bottom: none; }

        .footer { background: #f9fafb; border-top: 1px solid #e5e7eb; padding: 24px 40px; text-align: center; font-size: 13px; color: #9ca3af; }

        @media only screen and (max-width: 620px) {
            .content, .header, .footer { padding-left: 20px; padding-right: 20px; }
            .city { font-size: 20px; }
            .info-label { width: 120px; }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="container">

            <!-- Header -->
            <div class="header">
                <div class="header-badge">✓ &nbsp;Booking Confirmed</div>
                <div class="header-icon">✈</div>
                <h1>Your Ticket is Confirmed</h1>
                <p>{{ config('app.name') }}</p>
            </div>

            <!-- Content -->
            <div class="content">
                <p class="greeting">Dear {{ $passengerName }},</p>
                <p class="intro">Your flight ticket has been successfully booked. Please find your booking details below and keep this email for your records.</p>

                <!-- Route Banner -->
                <div class="route-banner">
                    <div class="airline">{{ $airlineName }}</div>
                    <div>
                        <span class="city">{{ $origin }}</span>
                        <span class="route-arrow">&#9992;</span>
                        <span class="city">{{ $destination }}</span>
                    </div>
                    <div class="flight-no">
                        Flight {{ $flightNumber }}
                        @if($pnr) &nbsp;·&nbsp; Airline PNR: <strong>{{ $pnr }}</strong> @endif
                        @if(!empty($reservationPnr)) &nbsp;·&nbsp; Res PNR: <strong>{{ $reservationPnr }}</strong> @endif
                    </div>
                </div>

                @php
                    // Fall back to the single primary passenger for older payloads.
                    $rows = !empty($passengers) ? $passengers : [[
                        'passenger_name'  => $passengerName,
                        'passport_number' => $passportNumber,
                        'ticket_number'   => $ticketNumber,
                    ]];
                @endphp

                <!-- Passenger Info -->
                <div class="section-title">Passenger Information @if(count($rows) > 1)({{ count($rows) }} passengers)@endif</div>
                <table width="100%" style="border-collapse:collapse; margin-top:6px;">
                    <tr>
                        <th align="left" style="padding:8px 10px; background:#f3f4f6; font-size:11px; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border:1px solid #e5e7eb;">#</th>
                        <th align="left" style="padding:8px 10px; background:#f3f4f6; font-size:11px; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border:1px solid #e5e7eb;">Full Name</th>
                        <th align="left" style="padding:8px 10px; background:#f3f4f6; font-size:11px; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border:1px solid #e5e7eb;">Passport No.</th>
                        <th align="left" style="padding:8px 10px; background:#f3f4f6; font-size:11px; text-transform:uppercase; letter-spacing:0.5px; color:#6b7280; border:1px solid #e5e7eb;">Ticket No.</th>
                    </tr>
                    @foreach($rows as $i => $p)
                    <tr>
                        <td style="padding:8px 10px; font-size:14px; color:#6b7280; border:1px solid #e5e7eb;">{{ $i + 1 }}</td>
                        <td style="padding:8px 10px; font-size:14px; color:#111827; font-weight:600; border:1px solid #e5e7eb;">{{ $p['passenger_name'] ?? '—' }}</td>
                        <td style="padding:8px 10px; font-size:14px; color:#111827; border:1px solid #e5e7eb;">{{ ($p['passport_number'] ?? '') ?: '—' }}</td>
                        <td style="padding:8px 10px; font-size:14px; color:#111827; border:1px solid #e5e7eb;">{{ ($p['ticket_number'] ?? '') ?: '—' }}</td>
                    </tr>
                    @endforeach
                </table>

                <!-- Ticket Info -->
                <div class="section-title">Ticket Details</div>
                <div>
                    @if(!empty($pnr))
                    <div class="info-row">
                        <span class="info-label">Airline PNR</span>
                        <span class="info-value">{{ $pnr }}</span>
                    </div>
                    @endif
                    @if(!empty($reservationPnr))
                    <div class="info-row">
                        <span class="info-label">Reservation / Guest PNR</span>
                        <span class="info-value">{{ $reservationPnr }}</span>
                    </div>
                    @endif
                    @if(!empty($issueDate))
                    <div class="info-row">
                        <span class="info-label">Issue Date</span>
                        <span class="info-value">{{ $issueDate }}</span>
                    </div>
                    @endif
                    <div class="info-row">
                        <span class="info-label">Airline</span>
                        <span class="info-value">{{ $airlineName }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Flight No.</span>
                        <span class="info-value">{{ $flightNumber }}</span>
                    </div>
                </div>

                <!-- Flight Info -->
                <div class="section-title">Flight Information</div>
                @if(!empty($itinerary) && count($itinerary) > 1)
                <div>
                    @foreach($itinerary as $i => $leg)
                    <div class="info-row">
                        <span class="info-label">Flight {{ $i + 1 }}</span>
                        <span class="info-value">
                            {{ $leg['origin'] ?? '' }} &rarr; {{ $leg['destination'] ?? '' }}
                            @if(!empty($leg['flight_number'])) &nbsp;·&nbsp; {{ $leg['flight_number'] }} @endif
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Departs</span>
                        <span class="info-value">{{ $leg['departure_date'] ?? '—' }}@if(!empty($leg['departure_time'])) &nbsp;·&nbsp; {{ $leg['departure_time'] }}@endif</span>
                    </div>
                    @if(!empty($leg['arrival_date']) || !empty($leg['arrival_time']))
                    <div class="info-row">
                        <span class="info-label">Arrives</span>
                        <span class="info-value">{{ $leg['arrival_date'] ?? '' }}@if(!empty($leg['arrival_time'])) &nbsp;·&nbsp; {{ $leg['arrival_time'] }}@endif</span>
                    </div>
                    @endif
                    @foreach($leg['transits'] ?? [] as $stop)
                        @if(!empty($stop['at']))
                        <div class="info-row">
                            <span class="info-label">Via</span>
                            <span class="info-value">{{ $stop['at'] }}@if(!empty($stop['layover'])) &nbsp;·&nbsp; layover {{ $stop['layover'] }}@endif</span>
                        </div>
                        @endif
                    @endforeach
                    @endforeach
                </div>
                @else
                <div>
                    <div class="info-row">
                        <span class="info-label">From</span>
                        <span class="info-value">{{ $origin }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Departure Date</span>
                        <span class="info-value">{{ $flightDate }}@if(!empty($departureTime)) &nbsp;·&nbsp; {{ $departureTime }}@endif</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">To</span>
                        <span class="info-value">{{ $destination }}</span>
                    </div>
                    @if(!empty($arrivalDate))
                    <div class="info-row">
                        <span class="info-label">Arrival Date</span>
                        <span class="info-value">{{ $arrivalDate }}@if(!empty($arrivalTime)) &nbsp;·&nbsp; {{ $arrivalTime }}@endif</span>
                    </div>
                    @endif
                </div>

                @endif

                <!-- Transit Info -->
                @if(empty($itinerary) || count($itinerary) < 2)
                @if(!empty($transits) && count($transits) > 0)
                <div class="section-title">Transit Information</div>
                <div class="transit-box">
                    @foreach($transits as $i => $transit)
                    <div class="transit-item">
                        <strong>Transit {{ $i + 1 }}:</strong> {{ $transit['at'] ?? '—' }}
                        @if(!empty($transit['arrival_date']) || !empty($transit['arrival_time']))
                            &nbsp;·&nbsp; Arrives {{ trim(($transit['arrival_date'] ?? '') . ' ' . ($transit['arrival_time'] ?? '')) }}
                        @endif
                        @if(!empty($transit['departure_date']) || !empty($transit['departure_time']))
                            &nbsp;·&nbsp; Departs {{ trim(($transit['departure_date'] ?? '') . ' ' . ($transit['departure_time'] ?? '')) }}
                        @endif
                        @if(!empty($transit['layover'])) &nbsp;·&nbsp; Layover {{ $transit['layover'] }} @endif
                    </div>
                    @endforeach
                </div>
                @endif
                @endif

            </div>

            <!-- Footer -->
            <div class="footer">
                <p style="margin:0 0 4px;"><strong>{{ config('app.name') }}</strong></p>
                <p style="margin:0;">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
            </div>

        </div>
    </div>
</body>

</html>
