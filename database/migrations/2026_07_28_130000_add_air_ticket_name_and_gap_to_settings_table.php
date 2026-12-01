<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('air_ticket_app_name')->nullable()->after('air_ticket_header_image_path');
            $table->decimal('air_ticket_top_gap', 5, 2)->default(0)->after('air_ticket_app_name');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'air_ticket_app_name',
                'air_ticket_top_gap',
            ]);
        });
    }
};
