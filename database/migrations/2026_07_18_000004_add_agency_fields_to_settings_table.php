<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('caab_reg_no')->nullable()->after('company_tagline');
            $table->string('iata_number')->nullable()->after('caab_reg_no');
            $table->string('travel_consultant')->nullable()->after('iata_number');
        });

        \DB::table('settings')->where('id', 1)->update([
            'caab_reg_no'       => '0015258',
            'iata_number'       => '42346312',
            'travel_consultant' => 'ZI',
        ]);
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['caab_reg_no', 'iata_number', 'travel_consultant']);
        });
    }
};
