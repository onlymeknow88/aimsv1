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
        Schema::table('dashboard_safety_performance', function (Blueprint $table) {
            $table->decimal('aifr_ytd', 10, 4)->nullable()->after('aifr');
            $table->decimal('ainfr_ytd', 10, 4)->nullable()->after('ainfr');
            $table->decimal('lti_fr_ytd', 10, 4)->nullable()->after('lti_fr');
            $table->decimal('lti_sr_ytd', 10, 4)->nullable()->after('lti_sr');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dashboard_safety_performance', function (Blueprint $table) {
            $table->dropColumn([
                'aifr_ytd',
                'ainfr_ytd',
                'lti_fr_ytd',
                'lti_sr_ytd',
            ]);
        });
    }
};
