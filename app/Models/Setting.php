<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'app_name',
        'logo_path',
        'company_address',
        'company_phone',
        'company_email',
        'company_tagline',
        'caab_reg_no',
        'iata_number',
        'travel_consultant',
        'footer_note',
        'footer_company_address',
        'footer_company_phone',
        'footer_company_email',
        'footer_caab_reg_no',
        'footer_iata_number',
        'footer_travel_consultant',
        'footer_layout',
        'letterhead_enabled',
        'letterhead_top_gap',
        'header_image_path',
        'header_layout',
        'watermark_enabled',
        'watermark_text',
        'watermark_type',
        'watermark_image_path',
        'air_ticket_logo_path',
        'air_ticket_header_image_path',
        'air_ticket_header_layout',
        'air_ticket_app_name',
        'air_ticket_top_gap',
        'air_ticket_company_tagline',
        'air_ticket_company_address',
        'air_ticket_company_phone',
        'air_ticket_company_email',
        'air_ticket_caab_reg_no',
        'air_ticket_iata_number',
        'air_ticket_travel_consultant',
        'air_ticket_footer_note',
        'air_ticket_footer_company_address',
        'air_ticket_footer_company_phone',
        'air_ticket_footer_company_email',
        'air_ticket_footer_caab_reg_no',
        'air_ticket_footer_iata_number',
        'air_ticket_footer_travel_consultant',
        'air_ticket_footer_layout',
    ];

    protected $casts = [
        'letterhead_enabled' => 'boolean',
        'watermark_enabled'  => 'boolean',
        'letterhead_top_gap' => 'decimal:2',
        'air_ticket_top_gap' => 'decimal:2',
    ];

    public function getHeaderImageUrlAttribute(): ?string
    {
        if ($this->header_image_path && \Storage::disk('public')->exists($this->header_image_path)) {
            return asset('storage/' . $this->header_image_path);
        }

        return null;
    }

    public function getWatermarkImageUrlAttribute(): ?string
    {
        if ($this->watermark_image_path && \Storage::disk('public')->exists($this->watermark_image_path)) {
            return asset('storage/' . $this->watermark_image_path);
        }

        return null;
    }

    public function getAirTicketLogoUrlAttribute(): ?string
    {
        if ($this->air_ticket_logo_path && \Storage::disk('public')->exists($this->air_ticket_logo_path)) {
            return asset('storage/' . $this->air_ticket_logo_path);
        }

        return null;
    }

    public function getAirTicketHeaderImageUrlAttribute(): ?string
    {
        if ($this->air_ticket_header_image_path && \Storage::disk('public')->exists($this->air_ticket_header_image_path)) {
            return asset('storage/' . $this->air_ticket_header_image_path);
        }

        return null;
    }

    /**
     * The one settings row. It is found by being the only one, not by its id:
     * the id is not fillable, so a row recreated after a delete gets a fresh
     * number and looking for id 1 would quietly make a second row every save.
     */
    public static function getSettings()
    {
        $existing = static::query()->orderBy('id')->first();

        if ($existing) {
            return $existing;
        }

        return static::create(
            [
                'app_name' => '',
                'logo_path' => null,
                'company_address' => null,
                'company_phone' => null,
                'company_email' => null,
                'company_tagline' => null,
                'caab_reg_no' => null,
                'iata_number' => null,
                'travel_consultant' => null,
                'letterhead_enabled' => true,
                'watermark_enabled' => false,
                'header_layout' => 'left',
                'footer_layout' => 'left',
                'air_ticket_app_name' => null,
                'air_ticket_top_gap' => 0,
                'air_ticket_header_layout' => 'right',
                'air_ticket_footer_layout' => 'left',
            ]
        );
    }

    public function getLogoUrlAttribute(): ?string
    {
        if ($this->logo_path && \Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/' . $this->logo_path);
        }

        return null;
    }
}
