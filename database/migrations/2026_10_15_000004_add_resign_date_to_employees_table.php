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
        if (Schema::hasTable('employees') && !Schema::hasColumn('employees', 'resign_date')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->date('resign_date')->nullable()->after('employee_status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'resign_date')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('resign_date');
            });
        }
    }
};
