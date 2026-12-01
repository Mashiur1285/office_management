<?php

namespace App\Http\Controllers\Services;

use App\Exports\TransportBookingsExport;
use App\Models\TransportBooking;
use Illuminate\Http\Request;

class TransportBookingController extends ServiceModuleController
{
    protected function modelClass(): string
    {
        return TransportBooking::class;
    }

    protected function pageFolder(): string
    {
        return 'TransportBookings';
    }

    protected function routeBase(): string
    {
        return 'transport-bookings';
    }

    protected function label(): string
    {
        return 'Transport booking';
    }

    protected function exportClass(): string
    {
        return TransportBookingsExport::class;
    }

    protected function listPdfView(): string
    {
        return 'pdfs.transport_bookings_list';
    }

    protected function formOptions(): array
    {
        return [
            'statuses'       => TransportBooking::STATUSES,
            'serviceTypes'   => TransportBooking::SERVICE_TYPES,
            'transportTypes' => TransportBooking::TRANSPORT_TYPES,
        ];
    }

    protected function extraFilterKeys(): array
    {
        return ['service_type', 'transport_type'];
    }

    protected function applyExtraFilters($query, Request $request): void
    {
        if ($serviceType = $request->input('service_type')) {
            $query->where('service_type', $serviceType);
        }

        if ($transportType = $request->input('transport_type')) {
            $query->where('transport_type', $transportType);
        }
    }

    protected function moduleRules(): array
    {
        return [
            'passenger_name'   => ['required', 'string', 'max:255'],
            'passenger_phone'  => ['nullable', 'string', 'max:30'],
            'passenger_email'  => ['nullable', 'email', 'max:255'],
            'no_of_passengers' => ['required', 'integer', 'min:1', 'max:500'],
            'luggage_count'    => ['nullable', 'integer', 'min:0', 'max:500'],

            'service_type'   => ['required', 'in:' . implode(',', array_keys(TransportBooking::SERVICE_TYPES))],
            'transport_type' => ['required', 'in:' . implode(',', array_keys(TransportBooking::TRANSPORT_TYPES))],
            'vehicle_model'  => ['nullable', 'string', 'max:100'],
            'vehicle_number' => ['nullable', 'string', 'max:50'],
            'no_of_vehicles' => ['required', 'integer', 'min:1', 'max:200'],
            'no_of_days'     => ['required', 'integer', 'min:1', 'max:365'],
            'with_driver'    => ['boolean'],
            'fuel_included'  => ['boolean'],
            'driver_name'    => ['nullable', 'string', 'max:255'],
            'driver_phone'   => ['nullable', 'string', 'max:30'],

            'pickup_location'  => ['required', 'string', 'max:255'],
            'dropoff_location' => ['nullable', 'string', 'max:255'],
            'pickup_date'      => ['required', 'date'],
            'pickup_time'      => ['nullable', 'string', 'max:10'],
            'return_date'      => ['nullable', 'date', 'after_or_equal:pickup_date'],
            'return_time'      => ['nullable', 'string', 'max:10'],
            'flight_number'    => ['nullable', 'string', 'max:20'],
            'route_notes'      => ['nullable', 'string', 'max:1000'],

            'cost_per_day' => ['required', 'numeric', 'min:0'],
            'rate_per_day' => ['required', 'numeric', 'min:0'],

            'paid_to_supplier' => ['boolean'],
            'supplier_paid_at' => ['nullable', 'date'],
        ];
    }
}
