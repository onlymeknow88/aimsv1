<?php

namespace Modules\Audit\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sanitasi master lookup audit:
 * 1. Petakan ulang id integer warisan backup ke UUID (+ perbaiki referensi).
 * 2. Gabungkan baris nama kembar (simpan 1 UUID, arahkan ulang referensi).
 * Idempoten, aman dijalankan ulang (mis. setelah impor backup SQL).
 */
class AuditLookupSanitizeSeeder extends Seeder
{
    private array $maps = [
        'audit_methods' => [
            'audit_sub_criteria_sample_methods' => 'audit_method_id',
        ],
        'audit_team_roles' => [
            'audit_teams' => 'audit_team_role_id',
        ],
        'audit_risk_severities' => [
            'audit_man_days_risk_severity' => 'audit_risk_severity_id',
            'audit_implementation_report_details' => 'audit_risk_severity_id',
        ],
    ];

    public function run(): void
    {
        foreach ($this->maps as $table => $refs) {
            $this->remapIntegers($table, $refs);
            $this->mergeDuplicates($table, $refs);
        }
        $this->command->info('Audit lookup sanitized.');
    }

    private function remapIntegers(string $table, array $refs): void
    {
        foreach (DB::table($table)->pluck('id') as $old) {
            if ($this->isUuid((string) $old)) continue;
            $new = (string) Str::uuid();
            DB::transaction(function () use ($table, $refs, $old, $new) {
                foreach ($refs as $refTable => $refCol) {
                    DB::table($refTable)->where($refCol, $old)->update([$refCol => $new]);
                }
                DB::table($table)->where('id', $old)->update(['id' => $new]);
            });
        }
    }

    private function mergeDuplicates(string $table, array $refs): void
    {
        $names = DB::table($table)
            ->select('name', DB::raw('COUNT(*) AS c'))
            ->groupBy('name')->having('c', '>', 1)->pluck('name');
        foreach ($names as $name) {
            $ids = DB::table($table)->where('name', $name)->orderBy('created_at')->pluck('id');
            $keeper = null;
            foreach ($ids as $id) {
                if ($keeper === null) {
                    $keeper = $id;
                    continue;
                }
                if ($this->isUuid((string) $id) && !$this->isUuid((string) $keeper)) {
                    // Tukarkan: yang UUID jadi keeper
                    $prev = $keeper;
                    $keeper = $id;
                    $this->repoint($table, $refs, $prev, $keeper);
                    continue;
                }
                $this->repoint($table, $refs, $id, $keeper);
            }
        }
    }

    private function repoint(string $table, array $refs, $from, $to): void
    {
        DB::transaction(function () use ($table, $refs, $from, $to) {
            foreach ($refs as $refTable => $refCol) {
                // Baris-per-baris: bila target sudah ada (bentrok PK pivot),
                // hapus duplikatnya, else update.
                $rows = DB::table($refTable)->where($refCol, $from)->get();
                foreach ($rows as $row) {
                    $arr = (array) $row;
                    unset($arr[$refCol]);
                    $q = DB::table($refTable);
                    foreach ($arr as $col => $val) {
                        $val === null ? $q->whereNull($col) : $q->where($col, $val);
                    }
                    if ((clone $q)->where($refCol, $to)->exists()) {
                        $q->where($refCol, $from)->delete();
                    } else {
                        $q->where($refCol, $from)->update([$refCol => $to]);
                    }
                }
            }
            DB::table($table)->where('id', $from)->delete();
        });
    }

    private function isUuid(string $v): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $v
        );
    }
}
