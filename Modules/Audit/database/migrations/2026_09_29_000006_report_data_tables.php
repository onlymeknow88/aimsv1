<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FIX-023 UAT (Ref 11-17): tabel dinamis (repeater) Bagian B Penyiapan
// Rencana Audit — baris disimpan sebagai JSON per table_key.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_report_data_tables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('report_detail_id');
            $table->string('table_key', 60);
            $table->json('rows')->nullable();
            $table->timestamps();
            $table->unique(['report_detail_id', 'table_key'], 'report_data_tables_unique');
            $table->foreign('report_detail_id', 'report_data_tables_detail_fk')
                ->references('id')->on('audit_implementation_report_details')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_report_data_tables');
    }
};
