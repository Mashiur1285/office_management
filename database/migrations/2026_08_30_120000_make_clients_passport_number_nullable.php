<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Passengers added from an air ticket may not have a passport number yet,
     * so clients auto-created from them need a nullable passport column.
     * The unique index stays: MySQL allows many NULLs in a unique column.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE clients MODIFY passport_number VARCHAR(255) NULL');

            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->string('passport_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE clients MODIFY passport_number VARCHAR(255) NOT NULL');

            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->string('passport_number')->nullable(false)->change();
        });
    }
};
