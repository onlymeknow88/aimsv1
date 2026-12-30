<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Data impor backup memakai PK integer (1,2,3) pada master lookup,
     * sedangkan API memvalidasi UUID. Petakan ulang ke UUID + perbaiki
     * semua baris referensi. Idempoten (hanya menyentuh id non-UUID).
     */
    public function up(): void
    {
        $this->remap('audit_methods', [
            'audit_sub_criteria_sample_methods' => 'audit_method_id',
        ]);
        $this->remap('audit_team_roles', [
            'audit_teams' => 'audit_team_role_id',
        ]);
        $this->remap('audit_risk_severities', [
            'audit_man_days_risk_severity' => 'audit_risk_severity_id',
            'audit_implementation_report_details' => 'audit_risk_severity_id',
        ]);
    }

    private function remap(string $table, array $refs): void
    {
        $ids = DB::table($table)->pluck('id');
        foreach ($ids as $old) {
            if ($this->isUuid((string) $old)) continue;
            $new = (string) Str::uuid();
            // Lewati bila kebetulan bentrok (praktis tidak mungkin)
            if (DB::table($table)->where('id', $new)->exists()) continue;
            DB::transaction(function () use ($table, $refs, $old, $new) {
                foreach ($refs as $refTable => $refCol) {
                    if (
                        Schema::hasTable($refTable)
                        && Schema::hasColumn($refTable, $refCol)
                    ) {
                        DB::table($refTable)->where($refCol, $old)->update([$refCol => $new]);
                    }
                }
                DB::table($table)->where('id', $old)->update(['id' => $new]);
            });
        }
    }

    private function isUuid(string $v): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $v
        );
    }

    public function down(): void
    {
        // Tidak reversibel (UUID baru), sengaja dikosongkan.
    }
};
