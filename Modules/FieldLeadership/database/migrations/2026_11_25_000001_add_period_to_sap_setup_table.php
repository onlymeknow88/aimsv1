<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sap_setup')) {
            return;
        }

        Schema::table('sap_setup', function (Blueprint $table) {
            if (!Schema::hasColumn('sap_setup', 'period')) {
                $table->string('period', 20)->default('month')->after('safety_accountability_program');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sap_setup')) {
            return;
        }

        Schema::table('sap_setup', function (Blueprint $table) {
            if (Schema::hasColumn('sap_setup', 'period')) {
                $table->dropColumn('period');
            }
        });
    }
};
