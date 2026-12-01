<?php

namespace App\Http\Controllers\Services;

use App\Exports\OtherServicesExport;
use App\Models\OtherService;
use Illuminate\Http\Request;

class OtherServiceController extends ServiceModuleController
{
    protected function modelClass(): string
    {
        return OtherService::class;
    }

    protected function pageFolder(): string
    {
        return 'OtherServices';
    }

    protected function routeBase(): string
    {
        return 'other-services';
    }

    protected function label(): string
    {
        return 'Service record';
    }

    protected function exportClass(): string
    {
        return OtherServicesExport::class;
    }

    protected function listPdfView(): string
    {
        return 'pdfs.other_services_list';
    }

    protected function formOptions(): array
    {
        return [
            'statuses'    => OtherService::STATUSES,
            'categories'  => OtherService::CATEGORIES,
            'studyLevels' => OtherService::STUDY_LEVELS,
        ];
    }

    protected function extraFilterKeys(): array
    {
        return ['category'];
    }

    protected function applyExtraFilters($query, Request $request): void
    {
        if ($category = $request->input('category')) {
            $query->where('service_category', $category);
        }
    }

    protected function moduleRules(): array
    {
        return [
            'service_category' => ['required', 'in:' . implode(',', array_keys(OtherService::CATEGORIES))],
            'service_name'     => ['required', 'string', 'max:255'],
            'description'      => ['nullable', 'string', 'max:2000'],

            'customer_name'    => ['required', 'string', 'max:255'],
            'customer_phone'   => ['nullable', 'string', 'max:30'],
            'customer_email'   => ['nullable', 'email', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:1000'],
            'passport_number'  => ['required', 'string', 'max:50'],
            'date_of_birth'    => ['nullable', 'date'],
            'no_of_persons'    => ['required', 'integer', 'min:1', 'max:500'],

            // Student counseling
            'institution_name'    => ['nullable', 'string', 'max:255'],
            'course_name'         => ['nullable', 'string', 'max:255'],
            'study_level'         => ['nullable', 'in:' . implode(',', array_keys(OtherService::STUDY_LEVELS))],
            'intake_session'      => ['nullable', 'string', 'max:60'],
            'destination_country' => ['nullable', 'string', 'max:100'],
            'ielts_score'         => ['nullable', 'string', 'max:20'],
            'application_id'      => ['nullable', 'string', 'max:100'],

            // Manpower
            'employer_name'            => ['nullable', 'string', 'max:255'],
            'job_title'                => ['nullable', 'string', 'max:255'],
            'job_sector'               => ['nullable', 'string', 'max:100'],
            'work_permit_no'           => ['nullable', 'string', 'max:100'],
            'contract_duration_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'demand_letter_no'         => ['nullable', 'string', 'max:100'],
            'monthly_salary'           => ['nullable', 'numeric', 'min:0'],

            // Medical tourism
            'hospital_name'    => ['nullable', 'string', 'max:255'],
            'treatment_type'   => ['nullable', 'string', 'max:150'],
            'appointment_date' => ['nullable', 'date'],

            'service_date'             => ['required', 'date'],
            'expected_completion_date' => ['nullable', 'date'],
            'completion_date'          => ['nullable', 'date'],

            'paid_to_supplier' => ['boolean'],
            'supplier_paid_at' => ['nullable', 'date'],
        ];
    }
}
