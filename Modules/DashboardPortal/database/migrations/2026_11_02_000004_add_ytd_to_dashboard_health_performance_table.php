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
        Schema::table('dashboard_health_performance', function (Blueprint $table) {
            $table->decimal('rkk_ytd', 10, 4)->nullable()->after('rkk');
            $table->decimal('cmr_ytd', 10, 4)->nullable()->after('cmr');
            $table->decimal('mmr_ytd', 10, 4)->nullable()->after('mmr');
            $table->decimal('ssr_ytd', 10, 4)->nullable()->after('ssr');
            $table->decimal('asr_ytd', 10, 4)->nullable()->after('asr');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dashboard_health_performance', function (Blueprint $table) {
            $table->dropColumn([
                'rkk_ytd',
                'cmr_ytd',
                'mmr_ytd',
                'ssr_ytd',
                'asr_ytd',
            ]);
        });
    }
};
