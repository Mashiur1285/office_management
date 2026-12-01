<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Terminal and gate belong to the flight that leaves from them, so they move
 * onto the segment rather than sitting once on the whole ticket.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('airline_ticket_legs', 'departure_gate')) {
            Schema::table('airline_ticket_legs', function (Blueprint $table) {
                $table->string('departure_gate', 50)->nullable()->after('departure_terminal');
            });
        }

        // The gate already recorded on a ticket belongs to its first flight.
        DB::statement("
            UPDATE airline_ticket_legs
            JOIN airline_tickets ON airline_tickets.id = airline_ticket_legs.airline_ticket_id
            SET airline_ticket_legs.departure_gate = airline_tickets.gate
            WHERE airline_ticket_legs.sequence = 1
              AND airline_ticket_legs.departure_gate IS NULL
              AND airline_tickets.gate IS NOT NULL
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('airline_ticket_legs', 'departure_gate')) {
            Schema::table('airline_ticket_legs', function (Blueprint $table) {
                $table->dropColumn('departure_gate');
            });
        }
    }
};
