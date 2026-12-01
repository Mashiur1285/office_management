<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'app_name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:2048'], // 2MB
            'company_address' => ['nullable', 'string', 'max:1000'],
            'company_phone' => ['nullable', 'string', 'max:255'],
            'company_email' => ['nullable', 'string', 'max:255'],
            'company_tagline' => ['nullable', 'string', 'max:255'],
            'caab_reg_no' => ['nullable', 'string', 'max:100'],
            'iata_number' => ['nullable', 'string', 'max:100'],
            'travel_consultant' => ['nullable', 'string', 'max:100'],
            'footer_note' => ['nullable', 'string', 'max:1000'],
            'footer_company_address' => ['nullable', 'string', 'max:1000'],
            'footer_company_phone' => ['nullable', 'string', 'max:255'],
            'footer_company_email' => ['nullable', 'string', 'max:255'],
            'footer_caab_reg_no' => ['nullable', 'string', 'max:100'],
            'footer_iata_number' => ['nullable', 'string', 'max:100'],
            'footer_travel_consultant' => ['nullable', 'string', 'max:100'],
            'footer_layout' => ['nullable', 'in:left,center,right'],
            'letterhead_enabled' => ['boolean'],
            'letterhead_top_gap' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'header_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:3072'], // 3MB
            'header_layout' => ['nullable', 'in:left,center,right'],
            'remove_header_image' => ['boolean'],
            'watermark_enabled' => ['boolean'],
            'watermark_text' => ['nullable', 'string', 'max:255'],
            'watermark_type' => ['nullable', 'in:text,image'],
            'watermark_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:3072'], // 3MB
            'remove_watermark_image' => ['boolean'],
            'air_ticket_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
            'remove_air_ticket_logo' => ['boolean'],
            'air_ticket_header_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:3072'],
            'air_ticket_header_layout' => ['nullable', 'in:left,center,right'],
            'remove_air_ticket_header_image' => ['boolean'],
            'air_ticket_app_name' => ['nullable', 'string', 'max:255'],
            'air_ticket_top_gap' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'air_ticket_company_tagline' => ['nullable', 'string', 'max:255'],
            'air_ticket_company_address' => ['nullable', 'string', 'max:1000'],
            'air_ticket_company_phone' => ['nullable', 'string', 'max:255'],
            'air_ticket_company_email' => ['nullable', 'string', 'max:255'],
            'air_ticket_caab_reg_no' => ['nullable', 'string', 'max:100'],
            'air_ticket_iata_number' => ['nullable', 'string', 'max:100'],
            'air_ticket_travel_consultant' => ['nullable', 'string', 'max:100'],
            'air_ticket_footer_note' => ['nullable', 'string', 'max:1000'],
            'air_ticket_footer_company_address' => ['nullable', 'string', 'max:1000'],
            'air_ticket_footer_company_phone' => ['nullable', 'string', 'max:255'],
            'air_ticket_footer_company_email' => ['nullable', 'string', 'max:255'],
            'air_ticket_footer_caab_reg_no' => ['nullable', 'string', 'max:100'],
            'air_ticket_footer_iata_number' => ['nullable', 'string', 'max:100'],
            'air_ticket_footer_travel_consultant' => ['nullable', 'string', 'max:100'],
            'air_ticket_footer_layout' => ['nullable', 'in:left,center,right'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'letterhead_enabled' => $this->boolean('letterhead_enabled'),
            // The database columns are non-nullable. Treat an empty number
            // field as the neutral zero-gap value instead of persisting null.
            'letterhead_top_gap' => $this->filled('letterhead_top_gap')
                ? $this->input('letterhead_top_gap')
                : 0,
            'watermark_enabled' => $this->boolean('watermark_enabled'),
            'remove_header_image' => $this->boolean('remove_header_image'),
            'remove_watermark_image' => $this->boolean('remove_watermark_image'),
            'remove_air_ticket_logo' => $this->boolean('remove_air_ticket_logo'),
            'remove_air_ticket_header_image' => $this->boolean('remove_air_ticket_header_image'),
            'air_ticket_top_gap' => $this->filled('air_ticket_top_gap')
                ? $this->input('air_ticket_top_gap')
                : 0,
        ]);
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'app_name.required' => 'Application name is required.',
            'logo.image' => 'Logo must be an image file.',
            'logo.max' => 'Logo must not exceed 2MB.',
        ];
    }
}
