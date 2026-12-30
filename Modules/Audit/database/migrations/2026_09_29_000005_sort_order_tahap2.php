<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIX-010/016 UAT (Ref 6-9, Ref 3-5):
// - Urutan resmi safety & adjustment via sort_order.
// - Flag pembuka Tahap 2 (Bagian 3) via tombol eksplisit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_master_safety_performances', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_master_safety_performances', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('name');
            }
        });
        Schema::table('audit_master_adjustment_factors', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_master_adjustment_factors', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('name');
            }
        });
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_implementation_report_details', 'tahap2_unlocked')) {
                $table->boolean('tahap2_unlocked')->default(false)->after('evaluation_of_documentation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_implementation_report_details', function (Blueprint $table) {
            $table->dropColumn('tahap2_unlocked');
        });
        Schema::table('audit_master_safety_performances', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
        Schema::table('audit_master_adjustment_factors', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
