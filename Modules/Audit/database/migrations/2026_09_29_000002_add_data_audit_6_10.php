<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIX-016 UAT: Data Audit Bagian B bisa tambah baris (maks 10).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            foreach ([6, 7, 8, 9, 10] as $i) {
                if (!Schema::hasColumn('audit_implementation_report_details', "data_audit_{$i}")) {
                    $table->text("data_audit_{$i}")->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            $table->dropColumn(['data_audit_6', 'data_audit_7', 'data_audit_8', 'data_audit_9', 'data_audit_10']);
        });
    }
};
