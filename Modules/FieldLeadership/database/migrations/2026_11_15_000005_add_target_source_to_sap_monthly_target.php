<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1.4 — Penanda asal-usul target pada `sap_monthly_target`.
 *
 * Tanpa kolom ini tidak mungkin membedakan target yang diset manual oleh
 * admin dari target hasil rumus grade. Akibatnya, saat rumus berubah (mis.
 * bobot PJA dinaikkan), kita tidak tahu baris mana yang boleh dihitung ulang
 * dan mana yang harus dibiarkan karena sengaja di-override.
 *
 * Nilai yang dipakai:
 *   manual        — diset admin lewat modal atau import Excel
 *   grade-formula — hasil hitung SapTargetCalculator
 *   fallback      — memakai field_leadership_parameters.annual_target
 *
 * Baris lama diisi 'manual' karena semuanya memang berasal dari input admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sap_monthly_target')) {
            return;
        }

        Schema::table('sap_monthly_target', function (Blueprint $table) {
            if (!Schema::hasColumn('sap_monthly_target', 'target_source')) {
                $table->string('target_source', 20)
                    ->default('manual')
                    ->after('total')
                    ->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('sap_monthly_target')) {
            return;
        }

        Schema::table('sap_monthly_target', function (Blueprint $table) {
            if (Schema::hasColumn('sap_monthly_target', 'target_source')) {
                $table->dropIndex(['target_source']);
                $table->dropColumn('target_source');
            }
        });
    }
};
