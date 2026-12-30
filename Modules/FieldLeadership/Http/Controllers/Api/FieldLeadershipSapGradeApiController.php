<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;

/**
 * Pemetaan karyawan ke kategori jabatan SAP.
 *
 * Kategori: `dept_head`, `foreman_supervisor`, `employee`.
 *
 * MENGAPA ADA CONTROLLER SENDIRI
 * ------------------------------
 * `employees.grade` berisi jenjang jabatan (SUPERVISOR, MANAGER, dst), bukan
 * kategori SAP. Pemetaan tidak bisa otomatis, jadi admin menetapkannya manual
 * per karyawan per tahun lewat halaman Pemetaan Grade.
 *
 * Tanpa halaman ini, tabel `sap_employee_grades` hanya bisa diisi lewat SQL,
 * sehingga SapTargetCalculator akan selalu jatuh ke `fallback`.
 */
class FieldLeadershipSapGradeApiController extends Controller
{
    private const MODULE_SLUG = 'field-leadership';

    private const GRADE_CODES = SapTargetCalculator::GRADE_CODES;

    /**
     * Daftar karyawan aktif beserta grade SAP-nya.
     *
     * Mendukung filter `mapped` (semua / sudah / belum) karena dengan 544
     * karyawan admin perlu melihat sisa pekerjaan, bukan menggulir seluruh
     * daftar untuk mencari sel yang masih kosong.
     */
    public function index(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $perPage = max(1, min(200, (int) $request->input('per_page', 25)));
        $search = trim((string) $request->input('search', ''));
        $gradeFilter = trim((string) $request->input('grade_code', ''));
        $mapped = trim((string) $request->input('mapped', ''));

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->leftJoin('sap_employee_grades as g', function ($join) use ($year) {
                $join->on('g.employee_id', '=', 'e.id')
                    ->where('g.year', '=', $year)
                    ->where('g.module_slug', '=', self::MODULE_SLUG);
            })
            ->select(
                'e.id',
                'e.user_id',
                'e.name',
                'e.number',
                'e.id_number',
                'e.position',
                'e.grade',
                'e.peran',
                'd.name as department_name',
                'g.id as grade_row_id',
                'g.grade_code',
                'g.grade_label'
            );

        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                    ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                    ->orWhere('e.number', 'like', "%{$search}%")
                    ->orWhere('e.id_number', 'like', "%{$search}%")
                    ->orWhere('e.position', 'like', "%{$search}%");
            });
        }

        if ($gradeFilter !== '' && in_array($gradeFilter, self::GRADE_CODES, true)) {
            $query->where('g.grade_code', $gradeFilter);
        }

        if ($mapped === 'mapped') {
            $query->whereNotNull('g.grade_code');
        } elseif ($mapped === 'unmapped') {
            $query->whereNull('g.grade_code');
        }

        $employees = $query->orderBy('e.name')->paginate($perPage);

        $items = collect($employees->items())->map(fn ($e) => [
            'employee_id'     => $e->id,
            'name'            => $e->name,
            'employee_number' => $e->number ?: $e->id_number,
            'position'        => $e->position,
            'grade'           => $e->grade,
            'peran'           => $e->peran,
            'department_name' => $e->department_name,
            'grade_code'      => $e->grade_code,
            'grade_label'     => $e->grade_label,
            'is_mapped'       => $e->grade_code !== null,
        ]);

        return ResponseFormatter::success([
            'year'       => $year,
            'data'       => $items,
            'summary'    => $this->summary($year),
            'pagination' => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], 'Pemetaan grade berhasil dimuat.');
    }

    /**
     * Simpan satu karyawan.
     *
     * Mengirim `grade_code = null` (atau string kosong) akan menghapus
     * pemetaan, bukan menyimpan baris kosong. Ini memudahkan admin membatalkan
     * salah tetapkan tanpa harus menghapus lewat endpoint terpisah.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|uuid|exists:employees,id',
            'year'        => 'required|integer|min:2020|max:2100',
            'grade_code'  => ['nullable', 'string', Rule::in(self::GRADE_CODES)],
        ]);

        $employeeId = $validated['employee_id'];
        $year = (int) $validated['year'];
        $gradeCode = $validated['grade_code'] ?: null;

        $existing = DB::table('sap_employee_grades')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->first();

        $wasForemanSupervisor = $existing && $existing->grade_code === 'foreman_supervisor';

        if ($gradeCode === null) {
            if ($existing) {
                DB::table('sap_employee_grades')->where('id', $existing->id)->delete();
            }

            if ($year === (int) date('Y') && $wasForemanSupervisor) {
                $this->syncPicaPengawasForEmployees([$employeeId], false);
            }

            return ResponseFormatter::success(
                ['grade_code' => null],
                'Pemetaan grade dihapus.'
            );
        }

        // Simpan nilai HR saat penetapan supaya tetap ada jejak bila data HR
        // berubah di kemudian hari.
        $gradeLabel = DB::table('employees')->where('id', $employeeId)->value('grade');

        if ($existing) {
            DB::table('sap_employee_grades')->where('id', $existing->id)->update([
                'grade_code'  => $gradeCode,
                'grade_label' => $gradeLabel,
                'updated_by'  => auth()->id(),
                'updated_at'  => now(),
            ]);
        } else {
            DB::table('sap_employee_grades')->insert([
                'id'          => (string) Str::uuid(),
                'employee_id' => $employeeId,
                'year'        => $year,
                'module_slug' => self::MODULE_SLUG,
                'grade_code'  => $gradeCode,
                'grade_label' => $gradeLabel,
                'created_by'  => auth()->id(),
                'updated_by'  => auth()->id(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        if ($year === (int) date('Y')) {
            if ($gradeCode === 'foreman_supervisor') {
                $this->syncPicaPengawasForEmployees([$employeeId], true);
            } elseif ($wasForemanSupervisor) {
                $this->syncPicaPengawasForEmployees([$employeeId], false);
            }
        }

        return ResponseFormatter::success(
            ['grade_code' => $gradeCode],
            'Pemetaan grade disimpan.'
        );
    }

    /**
     * Isi massal untuk banyak karyawan sekaligus.
     *
     * Dua mode:
     *   1. `employee_ids` dikirim  → tetapkan ke daftar itu saja
     *   2. `filter_grade` dikirim  → tetapkan ke SEMUA karyawan aktif yang
     *      kolom `employees.grade`-nya sama (mis. semua SUPERVISOR → foreman_supervisor)
     *
     * Mode 2 yang membuat fitur ini terpakai: 229 SUPERVISOR tidak mungkin
     * dipetakan satu per satu.
     */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'year'         => 'required|integer|min:2020|max:2100',
            'grade_code'   => ['required', 'string', Rule::in(self::GRADE_CODES)],
            'employee_ids' => 'required_without:filter_grade|array|min:1',
            'employee_ids.*' => 'uuid|exists:employees,id',
            'filter_grade' => 'required_without:employee_ids|nullable|string|max:100',
            'only_unmapped' => 'boolean',
        ]);

        $year = (int) $validated['year'];
        $gradeCode = $validated['grade_code'];
        $onlyUnmapped = (bool) ($validated['only_unmapped'] ?? false);

        $employeeQuery = DB::table('employees')->select('id', 'grade');

        if (!empty($validated['employee_ids'])) {
            $employeeQuery->whereIn('id', $validated['employee_ids']);
        } elseif (isset($validated['filter_grade'])) {
            $filterGrade = $validated['filter_grade'];

            if ($filterGrade === '__null__') {
                $employeeQuery->whereNull('grade');
            } else {
                $employeeQuery->where('grade', $filterGrade);
            }
        }

        if (Schema::hasColumn('employees', 'resign_date')) {
            $employeeQuery->where(function ($q) {
                $q->whereNull('resign_date')
                    ->orWhere('resign_date', '>', now()->toDateString());
            });
        }

        if ($onlyUnmapped) {
            $mappedIds = DB::table('sap_employee_grades')
                ->where('year', $year)
                ->where('module_slug', self::MODULE_SLUG)
                ->pluck('employee_id')
                ->all();

            if (!empty($mappedIds)) {
                $employeeQuery->whereNotIn('id', $mappedIds);
            }
        }

        $employees = $employeeQuery->get();

        if ($employees->isEmpty()) {
            return ResponseFormatter::success(
                ['affected' => 0],
                'Tidak ada karyawan yang cocok dengan filter.'
            );
        }

        $employeeIds = $employees->pluck('id')->all();

        $existing = DB::table('sap_employee_grades')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->get()
            ->keyBy('employee_id');

        $affected = 0;

        DB::transaction(function () use ($employees, $existing, $employeeIds, $year, $gradeCode, &$affected) {
            $toInsert = [];

            foreach ($employees as $employee) {
                $row = $existing->get($employee->id);

                if ($row) {
                    DB::table('sap_employee_grades')->where('id', $row->id)->update([
                        'grade_code'  => $gradeCode,
                        'grade_label' => $employee->grade,
                        'updated_by'  => auth()->id(),
                        'updated_at'  => now(),
                    ]);
                } else {
                    $toInsert[] = [
                        'id'          => (string) Str::uuid(),
                        'employee_id' => $employee->id,
                        'year'        => $year,
                        'module_slug' => self::MODULE_SLUG,
                        'grade_code'  => $gradeCode,
                        'grade_label' => $employee->grade,
                        'created_by'  => auth()->id(),
                        'updated_by'  => auth()->id(),
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];
                }

                $affected++;
            }

            // Insert bertahap agar tidak melebihi batas placeholder MySQL
            // saat menetapkan ribuan karyawan sekaligus.
            foreach (array_chunk($toInsert, 200) as $chunk) {
                DB::table('sap_employee_grades')->insert($chunk);
            }
        });

        if ($year === (int) date('Y')) {
            if ($gradeCode === 'foreman_supervisor') {
                $this->syncPicaPengawasForEmployees($employeeIds, true);
            } else {
                $revokedEmployeeIds = $existing
                    ->filter(fn ($row) => $row->grade_code === 'foreman_supervisor')
                    ->keys()
                    ->all();

                if (!empty($revokedEmployeeIds)) {
                    $this->syncPicaPengawasForEmployees($revokedEmployeeIds, false);
                }
            }
        }

        return ResponseFormatter::success(
            ['affected' => $affected],
            "{$affected} karyawan dipetakan ke grade {$gradeCode}."
        );
    }

    /**
     * Daftar nilai `employees.grade` yang ada beserta jumlahnya.
     *
     * Dipakai tombol "Isi massal" supaya admin memilih dari daftar nyata,
     * bukan mengetik nama jabatan yang mungkin salah.
     */
    public function gradeOptions(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));

        $counts = DB::table('sap_employee_grades')
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->select('grade_code', DB::raw('COUNT(*) as total'))
            ->groupBy('grade_code')
            ->pluck('total', 'grade_code');

        $rows = DB::table('employees')
            ->select('grade', DB::raw('COUNT(*) as total'))
            ->groupBy('grade')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'grade' => $r->grade,
                'key'   => $r->grade ?: '__null__',
                'total' => (int) $r->total,
            ]);

        return ResponseFormatter::success([
            'year'   => $year,
            'grades' => $rows,
            'codes'  => collect(self::GRADE_CODES)->map(fn ($code) => [
                'grade_code' => $code,
                'label'      => match ($code) {
                    'dept_head'          => 'Dept. Head / Div Head',
                    'foreman_supervisor' => 'Foreman & Supervisor',
                    'section_head'       => 'Section Head',
                    'non_staff'          => 'Non Staff',
                    default              => 'Non Staff',
                },
                'total'      => (int) ($counts[$code] ?? 0),
            ])->values(),
        ], 'Opsi grade berhasil dimuat.');
    }

    /**
     * Ringkasan progres pemetaan untuk satu tahun.
     */
    private function summary(int $year): array
    {
        $totalEmployees = DB::table('employees');

        if (Schema::hasColumn('employees', 'resign_date')) {
            $totalEmployees->where(function ($q) {
                $q->whereNull('resign_date')
                    ->orWhere('resign_date', '>', now()->toDateString());
            });
        }

        $total = $totalEmployees->count();

        $byCode = DB::table('sap_employee_grades')
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->select('grade_code', DB::raw('COUNT(*) as total'))
            ->groupBy('grade_code')
            ->pluck('total', 'grade_code');

        $mapped = (int) $byCode->sum();

        return [
            'total_employees' => $total,
            'mapped'          => $mapped,
            'unmapped'        => max(0, $total - $mapped),
            'by_code'         => collect(self::GRADE_CODES)->map(fn ($code) => [
                'grade_code' => $code,
                'total'      => (int) ($byCode[$code] ?? 0),
            ])->values(),
        ];
    }

    private function syncPicaPengawasForEmployees(array $employeeIds, bool $grant): void
    {
        if (empty($employeeIds)) {
            return;
        }

        $roleId = DB::table('aims_roles as r')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'pica')
            ->where('r.slug', 'pica_pengawas')
            ->value('r.id');

        if (!$roleId) {
            return;
        }

        $userIds = DB::table('employees')
            ->whereIn('id', $employeeIds)
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->unique()
            ->values()
            ->all();

        if (empty($userIds)) {
            return;
        }

        if ($grant) {
            $rows = array_map(fn ($uid) => ['user_id' => $uid, 'role_id' => $roleId], $userIds);
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('aims_user_roles')->insertOrIgnore($chunk);
            }
        } else {
            foreach (array_chunk($userIds, 200) as $chunk) {
                DB::table('aims_user_roles')
                    ->where('role_id', $roleId)
                    ->whereIn('user_id', $chunk)
                    ->delete();
            }
        }
    }

    /**
     * Sinkronisasi massal karyawan ber-grade `foreman_supervisor` pada tahun
     * berjalan ke role `pica_pengawas` (modul PICA).
     */
    public function syncPicaPengawas(Request $request)
    {
        $currentYear = (int) date('Y');
        $year = (int) $request->input('year', $currentYear);

        if ($year !== $currentYear) {
            return ResponseFormatter::error(
                'Sinkronisasi role PICA Pengawas hanya berlaku untuk tahun berjalan.',
                422
            );
        }

        $roleId = DB::table('aims_roles as r')
            ->join('aims_modules as m', 'r.module_id', '=', 'm.id')
            ->where('m.slug', 'pica')
            ->where('r.slug', 'pica_pengawas')
            ->value('r.id');

        if (!$roleId) {
            return ResponseFormatter::error('Role pica_pengawas pada modul PICA tidak ditemukan.', 404);
        }

        $query = DB::table('sap_employee_grades as g')
            ->join('employees as e', 'e.id', '=', 'g.employee_id')
            ->where('g.year', $year)
            ->where('g.module_slug', self::MODULE_SLUG)
            ->where('g.grade_code', 'foreman_supervisor')
            ->select('e.id', 'e.user_id');

        if (Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                    ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        $rows = $query->get();
        $skippedNoUser = $rows->whereNull('user_id')->count();
        $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();

        $alreadyAssigned = 0;
        $granted = 0;

        if (!empty($userIds)) {
            $existingUserIds = DB::table('aims_user_roles')
                ->where('role_id', $roleId)
                ->whereIn('user_id', $userIds)
                ->pluck('user_id')
                ->all();

            $alreadyAssigned = count($existingUserIds);
            $toInsertIds = array_values(array_diff($userIds, $existingUserIds));
            $granted = count($toInsertIds);

            $insertRows = array_map(fn ($uid) => ['user_id' => $uid, 'role_id' => $roleId], $toInsertIds);
            foreach (array_chunk($insertRows, 200) as $chunk) {
                DB::table('aims_user_roles')->insertOrIgnore($chunk);
            }
        }

        return ResponseFormatter::success([
            'year'             => $year,
            'granted'          => $granted,
            'already_assigned' => $alreadyAssigned,
            'skipped_no_user'  => $skippedNoUser,
        ], "{$granted} user ditambahkan role PICA Pengawas ({$alreadyAssigned} sudah memiliki, {$skippedNoUser} tanpa akun user).");
    }
}
