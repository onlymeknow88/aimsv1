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
            $table->uuid('ccow_id')->nullable()->after('user_id');
            $table->index('ccow_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dashboard_health_performance', function (Blueprint $table) {
            $table->dropIndex(['ccow_id']);
            $table->dropColumn('ccow_id');
        });
    }
};
