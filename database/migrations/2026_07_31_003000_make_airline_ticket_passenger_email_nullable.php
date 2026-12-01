<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE airline_tickets MODIFY passenger_email VARCHAR(255) NULL');
    }

    public function down(): void
    {
        DB::table('airline_tickets')
            ->whereNull('passenger_email')
            ->update(['passenger_email' => '']);

        DB::statement('ALTER TABLE airline_tickets MODIFY passenger_email VARCHAR(255) NOT NULL');
    }
};
