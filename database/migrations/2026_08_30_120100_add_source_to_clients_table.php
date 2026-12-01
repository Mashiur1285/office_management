<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where the client record came from: entered by hand, or created
     * automatically from a passenger on an air ticket.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('source')->default('manual')->after('name')->index();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
