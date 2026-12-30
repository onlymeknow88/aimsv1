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
        Schema::table('dashboard_general', function (Blueprint $table) {
            $table->integer('day_after_last_lti_ytd')->nullable()->after('day_after_last_lti_mark');
            $table->string('day_after_last_lti_ytd_mark')->nullable()->after('day_after_last_lti_ytd');
            $table->integer('day_after_last_lti_mtd')->nullable()->after('day_after_last_lti_ytd_mark');
            $table->string('day_after_last_lti_mtd_mark')->nullable()->after('day_after_last_lti_mtd');

            $table->integer('manpower_ytd')->nullable()->after('manpower_mark');
            $table->string('manpower_ytd_mark')->nullable()->after('manpower_ytd');
            $table->integer('manpower_mtd')->nullable()->after('manpower_ytd_mark');
            $table->string('manpower_mtd_mark')->nullable()->after('manpower_mtd');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dashboard_general', function (Blueprint $table) {
            $table->dropColumn([
                'day_after_last_lti_ytd',
                'day_after_last_lti_ytd_mark',
                'day_after_last_lti_mtd',
                'day_after_last_lti_mtd_mark',
                'manpower_ytd',
                'manpower_ytd_mark',
                'manpower_mtd',
                'manpower_mtd_mark',
            ]);
        });
    }
};
