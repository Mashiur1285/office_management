<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('header_layout')->default('left')->after('header_image_path');
            $table->string('footer_layout')->default('left')->after('footer_travel_consultant');
            $table->string('air_ticket_header_layout')->default('right')->after('air_ticket_header_image_path');
            $table->string('air_ticket_footer_layout')->default('left')->after('air_ticket_footer_travel_consultant');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'header_layout',
                'footer_layout',
                'air_ticket_header_layout',
                'air_ticket_footer_layout',
            ]);
        });
    }
};
