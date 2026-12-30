<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FIX-003 (UAT CSMS 59, 61, 67): setelah return, perusahaan hilang dari
     * filter Draft dan alasan return tidak tersimpan.
     *
     * Kolom ini menampung alasan return beserta siapa dan kapan, sehingga
     * Comment Return bisa ditampilkan di halaman Detail.
     */
    public function up(): void
    {
        Schema::table('biddings', function (Blueprint $table) {
            if (!Schema::hasColumn('biddings', 'reject_comment')) {
                $table->text('reject_comment')->nullable()->after('revision');
            }
            if (!Schema::hasColumn('biddings', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('reject_comment');
            }
            if (!Schema::hasColumn('biddings', 'rejected_by')) {
                $table->char('rejected_by', 36)->nullable()->after('rejected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('biddings', function (Blueprint $table) {
            foreach (['rejected_by', 'rejected_at', 'reject_comment'] as $col) {
                if (Schema::hasColumn('biddings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
