<?php

namespace App\Http\Controllers\Services;

use App\Exports\VisaApplicationsExport;
use App\Models\VisaApplication;
use Illuminate\Http\Request;

class VisaApplicationController extends ServiceModuleController
{
    protected function modelClass(): string
    {
        return VisaApplication::class;
    }

    protected function pageFolder(): string
    {
        return 'Visas';
    }

    protected function routeBase(): string
    {
        return 'visas';
    }

    protected function label(): string
    {
        return 'Visa application';
    }

    protected function exportClass(): string
    {
        return VisaApplicationsExport::class;
    }

    protected function listPdfView(): string
    {
        return 'pdfs.visa_applications_list';
    }

    protected function formOptions(): array
    {
        return [
            'statuses'  => VisaApplication::STATUSES,
            'visaTypes' => VisaApplication::VISA_TYPES,
        ];
    }

    protected function extraFilterKeys(): array
    {
        return ['visa_type', 'country'];
    }

    protected function applyExtraFilters($query, Request $request): void
    {
        if ($visaType = $request->input('visa_type')) {
            $query->where('visa_type', $visaType);
        }

        if ($country = $request->input('country')) {
            $query->where('destination_country', $country);
        }
    }

    protected function moduleRules(): array
    {
        return [
            'applicant_name'    => ['required', 'string', 'max:255'],
            'applicant_phone'   => ['nullable', 'string', 'max:30'],
            'applicant_email'   => ['nullable', 'email', 'max:255'],
            'applicant_address' => ['nullable', 'string', 'max:1000'],
            'passport_number'   => ['required', 'string', 'max:50'],
            'passport_expiry'   => ['nullable', 'date'],
            'date_of_birth'     => ['nullable', 'date'],
            'nationality'       => ['nullable', 'string', 'max:100'],
            'no_of_applicants'  => ['required', 'integer', 'min:1', 'max:255'],

            'additional_applicants'                   => ['nullable', 'array'],
            'additional_applicants.*.name'            => ['required', 'string', 'max:255'],
            'additional_applicants.*.passport_number' => ['required', 'string', 'max:50'],
            'additional_applicants.*.date_of_birth'   => ['nullable', 'date'],
            'additional_applicants.*.client_id'       => ['nullable', 'integer', 'exists:clients,id'],

            'destination_country' => ['required', 'string', 'max:100'],
            'visa_type'           => ['required', 'in:' . implode(',', array_keys(VisaApplication::VISA_TYPES))],
            'entry_type'          => ['required', 'in:single,double,multiple'],
            'duration_days'       => ['nullable', 'integer', 'min:0', 'max:3650'],
            'embassy_name'        => ['nullable', 'string', 'max:150'],
            'processing_center'   => ['nullable', 'string', 'max:150'],
            'processing_type'     => ['required', 'in:normal,express,super_express'],

            'application_date'       => ['required', 'date'],
            'appointment_date'       => ['nullable', 'date'],
            'appointment_time'       => ['nullable', 'string', 'max:10'],
            'submission_date'        => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'decision_date'          => ['nullable', 'date'],
            'delivered_date'         => ['nullable', 'date'],

            'visa_number'      => ['nullable', 'string', 'max:60'],
            'visa_issue_date'  => ['nullable', 'date'],
            'visa_expiry_date' => ['nullable', 'date', 'after_or_equal:visa_issue_date'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],

            'required_documents'            => ['nullable', 'array'],
            'required_documents.*.name'     => ['nullable', 'string', 'max:150'],
            'required_documents.*.received' => ['nullable', 'boolean'],
        ];
    }
}
