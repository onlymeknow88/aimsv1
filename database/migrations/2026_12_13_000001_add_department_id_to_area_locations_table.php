<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('area_locations', 'department_id')) {
            Schema::table('area_locations', function (Blueprint $table) {
                $table->uuid('department_id')->nullable()->after('name');
                $table->index('department_id');
            });
        }

        // Backfill dari section aktif yang terikat pada department aktif
        $activeMappings = DB::table('section_area_locations as sal')
            ->join('sections as s', 'sal.section_id', '=', 's.id')
            ->join('departments as d', 's.department_id', '=', 'd.id')
            ->whereNull('s.deleted_at')
            ->whereNull('d.deleted_at')
            ->select('sal.area_location_id', 's.department_id')
            ->get();

        foreach ($activeMappings as $row) {
            DB::table('area_locations')
                ->where('id', $row->area_location_id)
                ->whereNull('department_id')
                ->update(['department_id' => $row->department_id]);
        }

        // Fallback untuk lokasi yang hanya terhubung ke section terhapus (soft-deleted)
        $trashedMappings = DB::table('section_area_locations as sal')
            ->join('sections as s', 'sal.section_id', '=', 's.id')
            ->join('departments as d', 's.department_id', '=', 'd.id')
            ->whereNull('d.deleted_at')
            ->select('sal.area_location_id', 's.department_id')
            ->get();

        foreach ($trashedMappings as $row) {
            DB::table('area_locations')
                ->where('id', $row->area_location_id)
                ->whereNull('department_id')
                ->update(['department_id' => $row->department_id]);
        }

        // Backfill lokasi orphan dari master data Project / Project Construction
        $orphanDeptMap = [
            'Project Area Supporting Facilities' => 'Project Management',
            'Project Area SHR (BUMA), termasuk Workshop, Laydown, Camp 28 dan Facilities' => 'Project Management',
            'Project Area Chipseal SHR (Wasco), termasuk Workshop dan Facilities' => 'Project Management',
            'Security Post Camp 26 Area' => 'Project Construction',
        ];

        $deptIds = DB::table('departments')
            ->whereNull('deleted_at')
            ->whereIn('name', array_unique(array_values($orphanDeptMap)))
            ->pluck('id', 'name');

        foreach ($orphanDeptMap as $locName => $deptName) {
            $deptId = $deptIds[$deptName] ?? null;
            if ($deptId) {
                DB::table('area_locations')
                    ->where('name', $locName)
                    ->whereNull('department_id')
                    ->update(['department_id' => $deptId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('area_locations', 'department_id')) {
            Schema::table('area_locations', function (Blueprint $table) {
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }
    }
};
