<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ganti nama kolom approval final dari *_pja ke *_dc_ims.
 * Non-destruktif: hanya rename, seluruh data tetap utuh. Tidak ada drop kolom.
 * Dijaga hasColumn agar aman bila dijalankan ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_system_documents', function (Blueprint $table) {
            if (Schema::hasColumn('document_system_documents', 'approved_by_pja')
                && ! Schema::hasColumn('document_system_documents', 'approved_by_dc_ims')) {
                $table->renameColumn('approved_by_pja', 'approved_by_dc_ims');
            }
            if (Schema::hasColumn('document_system_documents', 'approved_at_pja')
                && ! Schema::hasColumn('document_system_documents', 'approved_at_dc_ims')) {
                $table->renameColumn('approved_at_pja', 'approved_at_dc_ims');
            }
        });
    }

    public function down(): void
    {
        Schema::table('document_system_documents', function (Blueprint $table) {
            if (Schema::hasColumn('document_system_documents', 'approved_by_dc_ims')
                && ! Schema::hasColumn('document_system_documents', 'approved_by_pja')) {
                $table->renameColumn('approved_by_dc_ims', 'approved_by_pja');
            }
            if (Schema::hasColumn('document_system_documents', 'approved_at_dc_ims')
                && ! Schema::hasColumn('document_system_documents', 'approved_at_pja')) {
                $table->renameColumn('approved_at_dc_ims', 'approved_at_pja');
            }
        });
    }
};
