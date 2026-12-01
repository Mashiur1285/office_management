<?php

namespace App\Http\Controllers\Services;

use App\Exports\HotelBookingsExport;
use App\Models\HotelBooking;
use Illuminate\Http\Request;

class HotelBookingController extends ServiceModuleController
{
    protected function modelClass(): string
    {
        return HotelBooking::class;
    }

    protected function pageFolder(): string
    {
        return 'HotelBookings';
    }

    protected function routeBase(): string
    {
        return 'hotel-bookings';
    }

    protected function label(): string
    {
        return 'Hotel booking';
    }

    protected function exportClass(): string
    {
        return HotelBookingsExport::class;
    }

    protected function listPdfView(): string
    {
        return 'pdfs.hotel_bookings_list';
    }

    protected function formOptions(): array
    {
        return [
            'statuses'  => HotelBooking::STATUSES,
            'mealPlans' => HotelBooking::MEAL_PLANS,
            'roomTypes' => HotelBooking::ROOM_TYPES,
        ];
    }

    protected function extraFilterKeys(): array
    {
        return ['booking_type', 'city'];
    }

    protected function applyExtraFilters($query, Request $request): void
    {
        if ($bookingType = $request->input('booking_type')) {
            $query->where('booking_type', $bookingType);
        }

        if ($city = $request->input('city')) {
            $query->where('city', $city);
        }
    }

    protected function moduleRules(): array
    {
        return [
            'guest_name'      => ['required', 'string', 'max:255'],
            'guest_phone'     => ['nullable', 'string', 'max:30'],
            'guest_email'     => ['nullable', 'email', 'max:255'],
            'passport_number' => ['required', 'string', 'max:50'],
            'adults'          => ['required', 'integer', 'min:1', 'max:500'],
            'children'        => ['nullable', 'integer', 'min:0', 'max:500'],

            'additional_guests'                   => ['nullable', 'array'],
            'additional_guests.*.name'            => ['required', 'string', 'max:255'],
            'additional_guests.*.passport_number' => ['required', 'string', 'max:50'],
            'additional_guests.*.client_id'       => ['nullable', 'integer', 'exists:clients,id'],

            'hotel_name'      => ['required', 'string', 'max:255'],
            'hotel_address'   => ['nullable', 'string', 'max:1000'],
            'city'            => ['nullable', 'string', 'max:100'],
            'country'         => ['nullable', 'string', 'max:100'],
            'star_rating'     => ['nullable', 'integer', 'min:1', 'max:7'],
            'confirmation_no' => ['nullable', 'string', 'max:100'],
            'booking_source'  => ['required', 'in:direct,agent,ota,corporate'],
            'booking_type'    => ['required', 'in:tourism,medical,umrah,hajj,corporate,student'],

            'check_in'        => ['required', 'date'],
            'check_out'       => ['required', 'date', 'after:check_in'],
            'room_type'       => ['nullable', 'string', 'max:100'],
            'no_of_rooms'     => ['required', 'integer', 'min:1', 'max:500'],
            'meal_plan'       => ['required', 'in:' . implode(',', array_keys(HotelBooking::MEAL_PLANS))],
            'special_request' => ['nullable', 'string', 'max:1000'],

            'cost_per_night' => ['required', 'numeric', 'min:0'],
            'rate_per_night' => ['required', 'numeric', 'min:0'],

            'paid_to_supplier'        => ['boolean'],
            'supplier_paid_at'        => ['nullable', 'date'],
            'free_cancellation_until' => ['nullable', 'date'],
            'cancellation_policy'     => ['nullable', 'string', 'max:1000'],
        ];
    }
}
