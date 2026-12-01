<?php

namespace App\Http\Controllers\Services;

use App\Exports\TourPackagesExport;
use App\Models\TourPackage;
use Illuminate\Http\Request;

class TourPackageController extends ServiceModuleController
{
    protected function modelClass(): string
    {
        return TourPackage::class;
    }

    protected function pageFolder(): string
    {
        return 'TourPackages';
    }

    protected function routeBase(): string
    {
        return 'tour-packages';
    }

    protected function label(): string
    {
        return 'Tour package';
    }

    protected function exportClass(): string
    {
        return TourPackagesExport::class;
    }

    protected function listPdfView(): string
    {
        return 'pdfs.tour_packages_list';
    }

    protected function formOptions(): array
    {
        return [
            'statuses'     => TourPackage::STATUSES,
            'packageTypes' => TourPackage::PACKAGE_TYPES,
        ];
    }

    protected function extraFilterKeys(): array
    {
        return ['package_type', 'country'];
    }

    protected function applyExtraFilters($query, Request $request): void
    {
        if ($packageType = $request->input('package_type')) {
            $query->where('package_type', $packageType);
        }

        if ($country = $request->input('country')) {
            $query->where('destination_country', $country);
        }
    }

    protected function moduleRules(): array
    {
        return [
            'lead_traveller_name'    => ['required', 'string', 'max:255'],
            'lead_traveller_phone'   => ['nullable', 'string', 'max:30'],
            'lead_traveller_email'   => ['nullable', 'email', 'max:255'],
            'lead_traveller_address' => ['nullable', 'string', 'max:1000'],
            'passport_number'        => ['required', 'string', 'max:50'],

            'package_name'        => ['required', 'string', 'max:255'],
            'package_code'        => ['nullable', 'string', 'max:60'],
            'package_type'        => ['required', 'in:' . implode(',', array_keys(TourPackage::PACKAGE_TYPES))],
            'destination_country' => ['required', 'string', 'max:100'],
            'destination_cities'  => ['nullable', 'string', 'max:255'],
            'departure_date'      => ['required', 'date'],
            'return_date'         => ['nullable', 'date', 'after_or_equal:departure_date'],

            'adults'   => ['required', 'integer', 'min:1', 'max:1000'],
            'children' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'infants'  => ['nullable', 'integer', 'min:0', 'max:1000'],

            'travellers'                   => ['nullable', 'array'],
            'travellers.*.name'            => ['required', 'string', 'max:255'],
            'travellers.*.passport_number' => ['required', 'string', 'max:50'],
            'travellers.*.date_of_birth'   => ['nullable', 'date'],
            'travellers.*.room_type'       => ['nullable', 'string', 'max:50'],
            'travellers.*.client_id'       => ['nullable', 'integer', 'exists:clients,id'],

            'itinerary'               => ['nullable', 'array'],
            'itinerary.*.day'         => ['nullable', 'integer', 'min:1'],
            'itinerary.*.title'       => ['nullable', 'string', 'max:255'],
            'itinerary.*.description' => ['nullable', 'string', 'max:2000'],

            'inclusions'          => ['nullable', 'string', 'max:2000'],
            'exclusions'          => ['nullable', 'string', 'max:2000'],
            'hotel_details'       => ['nullable', 'string', 'max:255'],
            'room_type'           => ['nullable', 'string', 'max:100'],
            'meal_plan'           => ['nullable', 'string', 'max:20'],
            'transport_details'   => ['nullable', 'string', 'max:255'],
            'visa_included'       => ['boolean'],
            'air_ticket_included' => ['boolean'],
            'insurance_included'  => ['boolean'],
            'tour_guide_name'     => ['nullable', 'string', 'max:255'],
            'tour_guide_phone'    => ['nullable', 'string', 'max:30'],

            'cost_per_pax'  => ['required', 'numeric', 'min:0'],
            'price_per_pax' => ['required', 'numeric', 'min:0'],

            'paid_to_supplier' => ['boolean'],
            'supplier_paid_at' => ['nullable', 'date'],
        ];
    }
}
