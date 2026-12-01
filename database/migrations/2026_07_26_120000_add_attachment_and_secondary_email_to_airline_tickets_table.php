<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->string('secondary_email')->nullable()->after('passenger_email');
            $table->string('attachment_path')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('airline_tickets', function (Blueprint $table) {
            $table->dropColumn(['secondary_email', 'attachment_path']);
        });
    }
};
