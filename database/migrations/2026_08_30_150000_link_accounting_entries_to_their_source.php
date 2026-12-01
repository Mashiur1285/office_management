<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ledger entries raised automatically from a sale point back at the
     * document that produced them, so re-saving that document replaces its
     * entries instead of posting the sale a second time.
     */
    public function up(): void
    {
        foreach (['income_entries', 'cost_of_sales'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->nullableMorphs('source');
            });
        }

        // A sale filed under "other income" can have a cost too.
        $this->setCostCategories(['travel_tourism', 'manpower_exporting', 'student_package', 'other_income']);
    }

    public function down(): void
    {
        $this->setCostCategories(['travel_tourism', 'manpower_exporting', 'student_package']);

        foreach (['income_entries', 'cost_of_sales'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropMorphs('source');
            });
        }
    }

    private function setCostCategories(array $values): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $list = implode(',', array_map(fn ($value) => "'" . $value . "'", $values));

        DB::statement("ALTER TABLE cost_of_sales MODIFY category ENUM({$list}) NOT NULL");
    }
};
