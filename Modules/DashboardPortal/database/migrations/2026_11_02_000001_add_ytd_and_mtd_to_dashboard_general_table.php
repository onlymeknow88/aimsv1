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
            $table->bigInteger('manhours_ytd')->nullable()->after('manhours_mark');
            $table->string('manhours_ytd_mark')->nullable()->after('manhours_ytd');
            $table->bigInteger('manhours_mtd')->nullable()->after('manhours_ytd_mark');
            $table->string('manhours_mtd_mark')->nullable()->after('manhours_mtd');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dashboard_general', function (Blueprint $table) {
            $table->dropColumn([
                'manhours_ytd',
                'manhours_ytd_mark',
                'manhours_mtd',
                'manhours_mtd_mark',
            ]);
        });
    }
};
