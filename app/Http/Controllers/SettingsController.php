<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingsController extends Controller
{
    /**
     * Show the settings page
     */
    public function edit()
    {
        $settings = Setting::getSettings();

        return Inertia::render('Settings/Edit', [
            'settings' => [
                'id' => $settings->id,
                'app_name' => $settings->app_name,
                'logo_url' => $settings->logo_url, // Uses accessor
                'logo_path' => $settings->logo_path,
                'company_address' => $settings->company_address,
                'company_phone' => $settings->company_phone,
                'company_email' => $settings->company_email,
                'company_tagline' => $settings->company_tagline,
                'caab_reg_no' => $settings->caab_reg_no,
                'iata_number' => $settings->iata_number,
                'travel_consultant' => $settings->travel_consultant,
                'footer_note' => $settings->footer_note,
                'footer_company_address' => $settings->footer_company_address,
                'footer_company_phone' => $settings->footer_company_phone,
                'footer_company_email' => $settings->footer_company_email,
                'footer_caab_reg_no' => $settings->footer_caab_reg_no,
                'footer_iata_number' => $settings->footer_iata_number,
                'footer_travel_consultant' => $settings->footer_travel_consultant,
                'footer_layout' => $settings->footer_layout ?: 'left',
                'letterhead_enabled' => (bool) $settings->letterhead_enabled,
                'letterhead_top_gap' => (float) $settings->letterhead_top_gap,
                'header_image_url' => $settings->header_image_url,
                'header_layout' => $settings->header_layout ?: 'left',
                'watermark_enabled' => (bool) $settings->watermark_enabled,
                'watermark_text' => $settings->watermark_text,
                'watermark_type' => $settings->watermark_type ?: 'text',
                'watermark_image_url' => $settings->watermark_image_url,
                'air_ticket_logo_url' => $settings->air_ticket_logo_url,
                'air_ticket_header_image_url' => $settings->air_ticket_header_image_url,
                'air_ticket_header_layout' => $settings->air_ticket_header_layout ?: 'right',
                'air_ticket_app_name' => $settings->air_ticket_app_name,
                'air_ticket_top_gap' => (float) ($settings->air_ticket_top_gap ?? 0),
                'air_ticket_company_tagline' => $settings->air_ticket_company_tagline,
                'air_ticket_company_address' => $settings->air_ticket_company_address,
                'air_ticket_company_phone' => $settings->air_ticket_company_phone,
                'air_ticket_company_email' => $settings->air_ticket_company_email,
                'air_ticket_caab_reg_no' => $settings->air_ticket_caab_reg_no,
                'air_ticket_iata_number' => $settings->air_ticket_iata_number,
                'air_ticket_travel_consultant' => $settings->air_ticket_travel_consultant,
                'air_ticket_footer_note' => $settings->air_ticket_footer_note,
                'air_ticket_footer_company_address' => $settings->air_ticket_footer_company_address,
                'air_ticket_footer_company_phone' => $settings->air_ticket_footer_company_phone,
                'air_ticket_footer_company_email' => $settings->air_ticket_footer_company_email,
                'air_ticket_footer_caab_reg_no' => $settings->air_ticket_footer_caab_reg_no,
                'air_ticket_footer_iata_number' => $settings->air_ticket_footer_iata_number,
                'air_ticket_footer_travel_consultant' => $settings->air_ticket_footer_travel_consultant,
                'air_ticket_footer_layout' => $settings->air_ticket_footer_layout ?: 'left',
            ],
        ]);
    }

    /**
     * Update settings
     */
    public function update(UpdateSettingsRequest $request)
    {
        $settings = Setting::getSettings();
        $data = $request->validated();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            if ($settings->logo_path && Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('settings/logo', 'public');
        }

        // Handle header (letterhead) image upload / removal
        if ($request->hasFile('header_image')) {
            if ($settings->header_image_path && Storage::disk('public')->exists($settings->header_image_path)) {
                Storage::disk('public')->delete($settings->header_image_path);
            }
            $data['header_image_path'] = $request->file('header_image')->store('settings/letterhead', 'public');
        } elseif (! empty($data['remove_header_image'])) {
            if ($settings->header_image_path && Storage::disk('public')->exists($settings->header_image_path)) {
                Storage::disk('public')->delete($settings->header_image_path);
            }
            $data['header_image_path'] = null;
        }

        // Handle watermark image upload / removal
        if ($request->hasFile('watermark_image')) {
            if ($settings->watermark_image_path && Storage::disk('public')->exists($settings->watermark_image_path)) {
                Storage::disk('public')->delete($settings->watermark_image_path);
            }
            $data['watermark_image_path'] = $request->file('watermark_image')->store('settings/watermark', 'public');
        } elseif (! empty($data['remove_watermark_image'])) {
            if ($settings->watermark_image_path && Storage::disk('public')->exists($settings->watermark_image_path)) {
                Storage::disk('public')->delete($settings->watermark_image_path);
            }
            $data['watermark_image_path'] = null;
        }

        if ($request->hasFile('air_ticket_logo')) {
            if ($settings->air_ticket_logo_path && Storage::disk('public')->exists($settings->air_ticket_logo_path)) {
                Storage::disk('public')->delete($settings->air_ticket_logo_path);
            }
            $data['air_ticket_logo_path'] = $request->file('air_ticket_logo')->store('settings/air-ticket', 'public');
        } elseif (! empty($data['remove_air_ticket_logo'])) {
            if ($settings->air_ticket_logo_path && Storage::disk('public')->exists($settings->air_ticket_logo_path)) {
                Storage::disk('public')->delete($settings->air_ticket_logo_path);
            }
            $data['air_ticket_logo_path'] = null;
        }

        if ($request->hasFile('air_ticket_header_image')) {
            if ($settings->air_ticket_header_image_path && Storage::disk('public')->exists($settings->air_ticket_header_image_path)) {
                Storage::disk('public')->delete($settings->air_ticket_header_image_path);
            }
            $data['air_ticket_header_image_path'] = $request->file('air_ticket_header_image')->store('settings/air-ticket', 'public');
        } elseif (! empty($data['remove_air_ticket_header_image'])) {
            if ($settings->air_ticket_header_image_path && Storage::disk('public')->exists($settings->air_ticket_header_image_path)) {
                Storage::disk('public')->delete($settings->air_ticket_header_image_path);
            }
            $data['air_ticket_header_image_path'] = null;
        }

        // Remove transient fields not stored directly as columns
        unset(
            $data['logo'],
            $data['header_image'],
            $data['watermark_image'],
            $data['remove_header_image'],
            $data['remove_watermark_image'],
            $data['air_ticket_logo'],
            $data['remove_air_ticket_logo'],
            $data['air_ticket_header_image'],
            $data['remove_air_ticket_header_image']
        );

        $settings->update($data);

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Settings updated successfully.');
    }
}
