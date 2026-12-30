<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('document_system_modules', 'is_active')) {
            Schema::table('document_system_modules', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('has_document_number');
            });
        }

        if (!Schema::hasColumn('document_system_categories', 'pj_source')) {
            Schema::table('document_system_categories', function (Blueprint $table) {
                $table->string('pj_source')->default('default')->after('name');
            });
        }

        if (!Schema::hasColumn('document_system_categories', 'is_active')) {
            Schema::table('document_system_categories', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('pj_source');
            });
        }

        if (!Schema::hasColumn('document_system_mappings', 'is_active')) {
            Schema::table('document_system_mappings', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('document_system_mappings', 'is_active')) {
            Schema::table('document_system_mappings', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasColumn('document_system_categories', 'is_active')) {
            Schema::table('document_system_categories', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasColumn('document_system_categories', 'pj_source')) {
            Schema::table('document_system_categories', function (Blueprint $table) {
                $table->dropColumn('pj_source');
            });
        }

        if (Schema::hasColumn('document_system_modules', 'is_active')) {
            Schema::table('document_system_modules', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
