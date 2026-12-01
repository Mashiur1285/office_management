<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('footer_company_address')->nullable()->after('footer_note');
            $table->string('footer_company_phone')->nullable()->after('footer_company_address');
            $table->string('footer_company_email')->nullable()->after('footer_company_phone');
            $table->string('footer_caab_reg_no')->nullable()->after('footer_company_email');
            $table->string('footer_iata_number')->nullable()->after('footer_caab_reg_no');
            $table->string('footer_travel_consultant')->nullable()->after('footer_iata_number');

            $table->text('air_ticket_footer_company_address')->nullable()->after('air_ticket_footer_note');
            $table->string('air_ticket_footer_company_phone')->nullable()->after('air_ticket_footer_company_address');
            $table->string('air_ticket_footer_company_email')->nullable()->after('air_ticket_footer_company_phone');
            $table->string('air_ticket_footer_caab_reg_no')->nullable()->after('air_ticket_footer_company_email');
            $table->string('air_ticket_footer_iata_number')->nullable()->after('air_ticket_footer_caab_reg_no');
            $table->string('air_ticket_footer_travel_consultant')->nullable()->after('air_ticket_footer_iata_number');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'footer_company_address',
                'footer_company_phone',
                'footer_company_email',
                'footer_caab_reg_no',
                'footer_iata_number',
                'footer_travel_consultant',
                'air_ticket_footer_company_address',
                'air_ticket_footer_company_phone',
                'air_ticket_footer_company_email',
                'air_ticket_footer_caab_reg_no',
                'air_ticket_footer_iata_number',
                'air_ticket_footer_travel_consultant',
            ]);
        });
    }
};
