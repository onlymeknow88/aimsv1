<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'roster')) {
                $table->string('roster', 50)->nullable()->after('peran');
            }
            if (!Schema::hasColumn('employees', 'effective_date_onsite')) {
                $table->date('effective_date_onsite')->nullable()->after('roster');
            }
            if (!Schema::hasColumn('employees', 'work_schedule')) {
                $table->string('work_schedule', 100)->nullable()->after('effective_date_onsite');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('employees', 'roster')) {
                $columnsToDrop[] = 'roster';
            }
            if (Schema::hasColumn('employees', 'effective_date_onsite')) {
                $columnsToDrop[] = 'effective_date_onsite';
            }
            if (Schema::hasColumn('employees', 'work_schedule')) {
                $columnsToDrop[] = 'work_schedule';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
