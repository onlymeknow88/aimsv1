<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_master_criteria', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_master_criteria', 'subtitle')) {
                $table->string('subtitle')->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_master_criteria', function (Blueprint $table) {
            if (Schema::hasColumn('audit_master_criteria', 'subtitle')) {
                $table->dropColumn('subtitle');
            }
        });
    }
};
