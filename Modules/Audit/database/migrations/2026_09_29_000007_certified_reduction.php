<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lampiran II B-6450: faktor pengurang (tersertifikasi SMKP sebelumnya).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_implementation_report_details', 'certified_reduction')) {
                $table->boolean('certified_reduction')->default(false)->after('tahap2_unlocked');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            $table->dropColumn('certified_reduction');
        });
    }
};
