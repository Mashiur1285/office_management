<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('air_ticket_logo_path')->nullable()->after('watermark_image_path');
            $table->string('air_ticket_header_image_path')->nullable()->after('air_ticket_logo_path');
            $table->string('air_ticket_company_tagline')->nullable()->after('air_ticket_header_image_path');
            $table->text('air_ticket_company_address')->nullable()->after('air_ticket_company_tagline');
            $table->string('air_ticket_company_phone')->nullable()->after('air_ticket_company_address');
            $table->string('air_ticket_company_email')->nullable()->after('air_ticket_company_phone');
            $table->string('air_ticket_caab_reg_no')->nullable()->after('air_ticket_company_email');
            $table->string('air_ticket_iata_number')->nullable()->after('air_ticket_caab_reg_no');
            $table->string('air_ticket_travel_consultant')->nullable()->after('air_ticket_iata_number');
            $table->text('air_ticket_footer_note')->nullable()->after('air_ticket_travel_consultant');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'air_ticket_logo_path',
                'air_ticket_header_image_path',
                'air_ticket_company_tagline',
                'air_ticket_company_address',
                'air_ticket_company_phone',
                'air_ticket_company_email',
                'air_ticket_caab_reg_no',
                'air_ticket_iata_number',
                'air_ticket_travel_consultant',
                'air_ticket_footer_note',
            ]);
        });
    }
};
