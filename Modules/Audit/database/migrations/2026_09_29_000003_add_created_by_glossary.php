<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIX-017 UAT: glossary mencatat siapa penginput (kolom Diinput Oleh).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_glossaries', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_glossaries', 'created_by')) {
                $table->uuid('created_by')->nullable()->after('size');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_glossaries', function (Blueprint $table) {
            $table->dropColumn('created_by');
        });
    }
};
