<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('document_system_documents', 'parent_document')) {
            Schema::table('document_system_documents', function (Blueprint $table) {
                $table->uuid('parent_document')->nullable()->after('related_document_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('document_system_documents', 'parent_document')) {
            Schema::table('document_system_documents', function (Blueprint $table) {
                $table->dropColumn('parent_document');
            });
        }
    }
};
