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
        Schema::table('companies', function (Blueprint $table) {
            $table->uuid('contractor_id')->nullable()->after('ccow_id');
            $table->uuid('subcontractor_id')->nullable()->after('contractor_id');
            $table->uuid('subsubcontractor_id')->nullable()->after('subcontractor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['contractor_id', 'subcontractor_id', 'subsubcontractor_id']);
        });
    }
};
