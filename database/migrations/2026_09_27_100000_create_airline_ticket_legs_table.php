<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A ticket is an itinerary, and an itinerary is a list of flight segments —
 * the way every GDS records it. One way is one segment, a return is two, a
 * multi-city trip is as many as the passenger flies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airline_ticket_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_ticket_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence');

            // Each segment may be flown by its own carrier and flight.
            $table->string('airline_name', 100)->nullable();
            $table->string('flight_number', 30)->nullable();
            $table->string('ticket_class', 50)->nullable();

            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->string('departure_terminal', 50)->nullable();
            $table->string('arrival_terminal', 50)->nullable();

            $table->date('departure_date');
            $table->time('departure_time')->nullable();
            $table->date('arrival_date')->nullable();
            $table->time('arrival_time')->nullable();

            $table->boolean('has_transit')->default(false);
            $table->json('transits')->nullable();

            $table->timestamps();

            $table->unique(['airline_ticket_id', 'sequence']);
            $table->index('departure_date');
        });

        if (! Schema::hasColumn('airline_tickets', 'trip_type')) {
            Schema::table('airline_tickets', function (Blueprint $table) {
                $table->string('trip_type', 20)->default('one_way')->after('flight_number');
                $table->index('trip_type');
            });
        }

        // Every ticket already on file is a one-way journey until someone says
        // otherwise, and its first segment is what its own columns already say.
        DB::table('airline_tickets')->orderBy('id')->chunkById(200, function ($tickets) {
            $rows = [];

            foreach ($tickets as $ticket) {
                $rows[] = [
                    'airline_ticket_id' => $ticket->id,
                    'sequence'          => 1,
                    'airline_name'      => $ticket->airline_name,
                    'flight_number'     => $ticket->flight_number,
                    'ticket_class'      => $ticket->ticket_class,
                    'origin'            => $ticket->origin,
                    'destination'       => $ticket->destination,
                    'departure_terminal' => $ticket->terminal,
                    'departure_date'    => $ticket->flight_date,
                    'departure_time'    => $ticket->departure_time,
                    'arrival_date'      => $ticket->arrival_date,
                    'arrival_time'      => $ticket->arrival_time,
                    'has_transit'       => $ticket->has_transit,
                    'transits'          => $ticket->transits,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ];
            }

            if ($rows !== []) {
                DB::table('airline_ticket_legs')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airline_ticket_legs');

        if (Schema::hasColumn('airline_tickets', 'trip_type')) {
            Schema::table('airline_tickets', function (Blueprint $table) {
                $table->dropIndex(['trip_type']);
                $table->dropColumn('trip_type');
            });
        }
    }
};
