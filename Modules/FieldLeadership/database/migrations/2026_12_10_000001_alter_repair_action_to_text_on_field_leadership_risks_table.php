<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom repair_action ke text agar tindakan perbaikan multi-baris tidak terpotong batas 255 karakter.
     */
    public function up(): void
    {
        Schema::table('field_leadership_risks', function (Blueprint $table) {
            $table->text('repair_action')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('field_leadership_risks', function (Blueprint $table) {
            $table->string('repair_action')->nullable()->change();
        });
    }
};
