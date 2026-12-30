<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Koreksi nilai maksimum poin master kriteria (temuan UAT FIX-011):
 *  - IV.5.2, IV.5.3, V.1.5  : maks 4 (bukan 5)
 *  - IV.8.1, IV.8.2, IV.8.3 : maks 2 (bukan 3)
 *
 * Berlaku untuk master (audit_master_*) maupun snapshot audit berjalan
 * (audit_sub_criteria*). Opsi nilai di atas batas dihapus; opsi 0..maks
 * dipertahankan apa adanya (termasuk tooltip). Nilai tersimpan yang
 * terlanjur > batas TIDAK diubah otomatis — verifikasi manual/IT reset.
 */
class AuditMasterPointCorrectionSeeder extends Seeder
{
    private const FIXES = [
        ['IV.5.2 ', 4],
        ['IV.5.3 ', 4],
        ['IV.8.1 ', 2],
        ['IV.8.2 ', 2],
        ['IV.8.3 ', 2],
        ['V.1.5 ', 4],
    ];

    public function run(): void
    {
        foreach (self::FIXES as [$prefix, $max]) {
            $this->fixTable(
                'audit_master_sub_criteria', 'audit_master_sub_criteria_id',
                'audit_master_sub_criteria_points', $prefix, $max
            );
            $this->fixTable(
                'audit_sub_criteria', 'audit_sub_criteria_id',
                'audit_sub_criteria_points', $prefix, $max
            );
        }
        $this->command->info('Audit master point max corrected (FIX-011).');
    }

    private function fixTable(string $subTable, string $fk, string $pointTable, string $prefix, int $max): void
    {
        $subs = DB::table($subTable)->where('title', 'like', $prefix . '%')->get(['id', 'title']);
        foreach ($subs as $sub) {
            DB::table($subTable)->where('id', $sub->id)->update([
                'max_point' => $max,
                'updated_at' => now(),
            ]);
            // Hapus opsi di atas batas.
            DB::table($pointTable)->where($fk, $sub->id)->where('point', '>', $max)->delete();
            // Pastikan opsi 0..maks tersedia (pertahankan tooltip yang ada).
            $have = DB::table($pointTable)->where($fk, $sub->id)->pluck('point')->map(fn($p) => (int) $p)->all();
            foreach (range(0, $max) as $p) {
                if (!in_array($p, $have, true)) {
                    DB::table($pointTable)->insert([
                        'id' => (string) Str::uuid(),
                        $fk => $sub->id,
                        'point' => $p,
                        'tooltip' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
