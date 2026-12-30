<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Helpers\ResponseFormatter;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;

/**
 * Pengelolaan setup bobot target SAP (per program, per tahun, per kategori jabatan).
 */
class FieldLeadershipSapSetupApiController extends Controller
{
    private const MODULE_SLUG = 'field-leadership';

    private const GRADE_CODES = SapTargetCalculator::GRADE_CODES;

    /**
     * Daftar setup untuk satu tahun.
     */
    public function index(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));

        $rows = DB::table('sap_setup')
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->whereNull('deleted_at')
            ->orderBy('slug')
            ->get()
            ->map(fn ($r) => [
                'id'                            => $r->id,
                'year'                          => (int) $r->year,
                'slug'                          => $r->slug,
                'safety_accountability_program' => $r->safety_accountability_program,
                'period'                        => $r->period ?? 'month',
                'dept_head_target'              => (float) ($r->dept_head_target ?? 0),
                'foreman_supervisor_target'     => (float) ($r->foreman_supervisor_target ?? 0),
                'section_head_target'           => (float) ($r->section_head_target ?? 0),
                'non_staff_target'              => (float) ($r->non_staff_target ?? $r->employee_target ?? 0),
                'employee_target'               => (float) ($r->non_staff_target ?? $r->employee_target ?? 0),
                'is_active'                     => (bool) $r->is_active,
            ]);

        return ResponseFormatter::success([
            'year' => $year,
            'data' => $rows,
        ], 'Setup target SAP berhasil dimuat.');
    }

    /**
     * Simpan seluruh program satu tahun dalam satu permintaan.
     *
     * Dipakai halaman Setup yang menampilkan semua baris sekaligus, sehingga
     * tidak perlu memanggil endpoint store satu per satu.
     */
    public function bulkUpsert(Request $request)
    {
        $validated = $request->validate([
            'year'                            => 'required|integer|min:2020|max:2100',
            'rows'                            => 'required|array|min:1',
            'rows.*.id'                       => 'nullable|uuid',
            'rows.*.slug'                     => 'required|string|max:191',
            'rows.*.safety_accountability_program' => 'required|string|max:191',
            'rows.*.period'                   => 'nullable|string|max:20',
            'rows.*.dept_head_target'         => 'required|numeric|min:0|max:999',
            'rows.*.foreman_supervisor_target'=> 'required|numeric|min:0|max:999',
            'rows.*.section_head_target'      => 'nullable|numeric|min:0|max:999',
            'rows.*.non_staff_target'         => 'nullable|numeric|min:0|max:999',
            'rows.*.employee_target'          => 'nullable|numeric|min:0|max:999',
            'rows.*.is_active'                => 'boolean',
        ]);

        $year = (int) $validated['year'];

        $slugs = collect($validated['rows'])->pluck('slug');
        if ($slugs->count() !== $slugs->unique()->count()) {
            return ResponseFormatter::error('Ada nama program yang sama (slug duplikat).', 422);
        }

        $savedIds = [];

        DB::transaction(function () use ($validated, $year, &$savedIds) {
            foreach ($validated['rows'] as $row) {
                $nonStaffVal = $row['non_staff_target'] ?? $row['employee_target'] ?? 0;
                $rawPeriod = strtolower((string) ($row['period'] ?? 'month'));
                $period = in_array($rawPeriod, ['week', 'minggu', 'w']) ? 'week' : 'month';

                $payload = [
                    'safety_accountability_program' => $row['safety_accountability_program'],
                    'period'                        => $period,
                    'dept_head_target'              => $row['dept_head_target'],
                    'foreman_supervisor_target'     => $row['foreman_supervisor_target'],
                    'section_head_target'           => $row['section_head_target'] ?? 0,
                    'non_staff_target'              => $nonStaffVal,
                    'employee_target'               => $nonStaffVal,
                    'is_active'                     => $row['is_active'] ?? true,
                    'updated_by'                    => auth()->id(),
                    'updated_at'                    => now(),
                ];

                $existing = DB::table('sap_setup')
                    ->where('year', $year)
                    ->where('slug', $row['slug'])
                    ->where('module_slug', self::MODULE_SLUG)
                    ->first();

                if ($existing) {
                    DB::table('sap_setup')->where('id', $existing->id)->update($payload);
                    $savedIds[] = $existing->id;
                } else {
                    $id = (string) Str::uuid();
                    DB::table('sap_setup')->insert(array_merge($payload, [
                        'id'          => $id,
                        'year'        => $year,
                        'slug'        => $row['slug'],
                        'module_slug' => self::MODULE_SLUG,
                        'created_by'  => auth()->id(),
                        'created_at'  => now(),
                    ]));
                    $savedIds[] = $id;
                }
            }

            // Baris yang tidak lagi dikirim dianggap dihapus (soft delete),
            // supaya daftar program benar-benar mencerminkan isi form.
            DB::table('sap_setup')
                ->where('year', $year)
                ->where('module_slug', self::MODULE_SLUG)
                ->whereNull('deleted_at')
                ->whereNotIn('id', $savedIds)
                ->update(['deleted_at' => now(), 'updated_at' => now()]);
        });

        return ResponseFormatter::success([
            'year'  => $year,
            'count' => count($savedIds),
        ], 'Setup target SAP berhasil disimpan.');
    }

    /**
     * Tambah satu program.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'year'                            => 'required|integer|min:2020|max:2100',
            'slug'                            => 'required|string|max:191',
            'safety_accountability_program'   => 'required|string|max:191',
            'period'                          => 'nullable|string|max:20',
            'dept_head_target'                => 'required|numeric|min:0|max:999',
            'foreman_supervisor_target'       => 'required|numeric|min:0|max:999',
            'section_head_target'             => 'nullable|numeric|min:0|max:999',
            'non_staff_target'                => 'nullable|numeric|min:0|max:999',
            'employee_target'                 => 'nullable|numeric|min:0|max:999',
            'is_active'                       => 'boolean',
        ]);

        $exists = DB::table('sap_setup')
            ->where('year', $validated['year'])
            ->where('slug', $validated['slug'])
            ->where('module_slug', self::MODULE_SLUG)
            ->whereNull('deleted_at')
            ->exists();

        if ($exists) {
            return ResponseFormatter::error('Program untuk tahun ini sudah ada.', 422);
        }

        $id = (string) Str::uuid();
        $nonStaffVal = $validated['non_staff_target'] ?? $validated['employee_target'] ?? 0;
        $rawPeriod = strtolower((string) ($validated['period'] ?? 'month'));
        $period = in_array($rawPeriod, ['week', 'minggu', 'w']) ? 'week' : 'month';

        DB::table('sap_setup')->insert([
            'id'                            => $id,
            'year'                          => $validated['year'],
            'slug'                          => $validated['slug'],
            'module_slug'                   => self::MODULE_SLUG,
            'safety_accountability_program' => $validated['safety_accountability_program'],
            'period'                        => $period,
            'dept_head_target'              => $validated['dept_head_target'],
            'foreman_supervisor_target'     => $validated['foreman_supervisor_target'],
            'section_head_target'           => $validated['section_head_target'] ?? 0,
            'non_staff_target'              => $nonStaffVal,
            'employee_target'               => $nonStaffVal,
            'is_active'                     => $validated['is_active'] ?? true,
            'created_by'                    => auth()->id(),
            'created_at'                    => now(),
            'updated_at'                    => now(),
        ]);

        return ResponseFormatter::success(['id' => $id], 'Program berhasil ditambahkan.');
    }

    /**
     * Ubah satu program.
     */
    public function update(Request $request, string $id)
    {
        $existing = DB::table('sap_setup')->where('id', $id)->whereNull('deleted_at')->first();

        if (!$existing) {
            return ResponseFormatter::error('Program tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'safety_accountability_program'   => 'sometimes|string|max:191',
            'period'                          => 'sometimes|nullable|string|max:20',
            'dept_head_target'                => 'sometimes|numeric|min:0|max:999',
            'foreman_supervisor_target'       => 'sometimes|numeric|min:0|max:999',
            'section_head_target'             => 'sometimes|numeric|min:0|max:999',
            'non_staff_target'                => 'sometimes|numeric|min:0|max:999',
            'employee_target'                 => 'sometimes|numeric|min:0|max:999',
            'is_active'                       => 'sometimes|boolean',
        ]);

        if (isset($validated['period'])) {
            $rawPeriod = strtolower((string) $validated['period']);
            $validated['period'] = in_array($rawPeriod, ['week', 'minggu', 'w']) ? 'week' : 'month';
        }

        if (isset($validated['non_staff_target'])) {
            $validated['employee_target'] = $validated['non_staff_target'];
        } elseif (isset($validated['employee_target'])) {
            $validated['non_staff_target'] = $validated['employee_target'];
        }

        $validated['updated_by'] = auth()->id();
        $validated['updated_at'] = now();

        DB::table('sap_setup')->where('id', $id)->update($validated);

        return ResponseFormatter::success(null, 'Program berhasil diperbarui.');
    }

    /**
     * Hapus satu program (soft delete).
     */
    public function destroy(string $id)
    {
        $existing = DB::table('sap_setup')->where('id', $id)->whereNull('deleted_at')->first();

        if (!$existing) {
            return ResponseFormatter::error('Program tidak ditemukan.', 404);
        }

        DB::table('sap_setup')->where('id', $id)->update([
            'deleted_at' => now(),
            'updated_by' => auth()->id(),
            'updated_at' => now(),
        ]);

        return ResponseFormatter::success(null, 'Program berhasil dihapus.');
    }

    /**
     * Aktif / nonaktifkan satu program tanpa menghapusnya.
     */
    public function toggleActive(string $id)
    {
        $existing = DB::table('sap_setup')->where('id', $id)->whereNull('deleted_at')->first();

        if (!$existing) {
            return ResponseFormatter::error('Program tidak ditemukan.', 404);
        }

        $newValue = !$existing->is_active;

        DB::table('sap_setup')->where('id', $id)->update([
            'is_active'  => $newValue,
            'updated_by' => auth()->id(),
            'updated_at' => now(),
        ]);

        return ResponseFormatter::success(['is_active' => $newValue], 'Status program diperbarui.');
    }

    /**
     * Daftar kategori grade beserta jumlah karyawan yang sudah dipetakan.
     *
     * Dipakai halaman Setup untuk menampilkan konteks berapa karyawan yang
     * akan terkena bobot tertentu.
     */
    public function gradeSummary(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));

        $counts = DB::table('sap_employee_grades')
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->select('grade_code', DB::raw('COUNT(*) as total'))
            ->groupBy('grade_code')
            ->pluck('total', 'grade_code');

        return ResponseFormatter::success([
            'year'    => $year,
            'grades'  => collect(self::GRADE_CODES)->map(fn ($code) => [
                'grade_code' => $code,
                'total'      => (int) ($counts[$code] ?? 0),
            ])->values(),
        ], 'Ringkasan grade berhasil dimuat.');
    }
}
