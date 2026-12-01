<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Booking tables whose passport column is VARCHAR(50). */
    private const BOOKING_TABLES = [
        'visa_applications',
        'hotel_bookings',
        'tour_packages',
        'other_services',
    ];

    /**
     * A passport number is the identity a traveller is booked under, and the key
     * the client list de-duplicates on, so it is now mandatory everywhere.
     */
    public function up(): void
    {
        $this->stampLegacyRowsWithoutAPassport();

        $this->setNullable('clients', 255, false);

        foreach (self::BOOKING_TABLES as $table) {
            $this->setNullable($table, 50, false);
        }
    }

    public function down(): void
    {
        $this->setNullable('clients', 255, true);

        foreach (self::BOOKING_TABLES as $table) {
            $this->setNullable($table, 50, true);
        }
    }

    /**
     * Rows created while the column was optional would block a NOT NULL column.
     * Mark them instead of deleting them — they may be referenced elsewhere,
     * and the marker makes them easy to find and correct later.
     */
    private function stampLegacyRowsWithoutAPassport(): void
    {
        foreach (array_merge(['clients'], self::BOOKING_TABLES) as $table) {
            $ids = DB::table($table)
                ->where(function ($query) {
                    $query->whereNull('passport_number')->orWhere('passport_number', '');
                })
                ->pluck('id');

            foreach ($ids as $id) {
                DB::table($table)
                    ->where('id', $id)
                    ->update(['passport_number' => 'NO-PASSPORT-' . $id]);
            }
        }
    }

    private function setNullable(string $table, int $length, bool $nullable): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(sprintf(
                'ALTER TABLE %s MODIFY passport_number VARCHAR(%d) %s',
                $table,
                $length,
                $nullable ? 'NULL' : 'NOT NULL'
            ));

            return;
        }

        Schema::table($table, function (Blueprint $table) use ($length, $nullable) {
            $table->string('passport_number', $length)->nullable($nullable)->change();
        });
    }
};
