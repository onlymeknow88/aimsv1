<?php

namespace Modules\FieldLeadership\App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Service sinkronisasi data aktual SAP (Safety Accountability Program)
 * modul Field Leadership.
 *
 * PRINSIP: semua penulisan ke sap_monthly_actual bersifat IDEMPOTENT.
 * Nilai selalu dihitung ulang dari sumber kebenaran (field_leaderships +
 * field_leadership_members), bukan di-increment. Dengan begitu:
 *
 *   - menyimpan form dua kali tidak menggelembungkan angka;
 *   - menghapus anggota tim langsung menurunkan angka;
 *   - recalculateAll() aman dipanggil kapan saja.
 *
 * Sebelumnya service ini memakai increment(), sehingga setiap kali form
 * observasi disimpan ulang angkanya bertambah lagi (double counting).
 */
class SapSyncService
{
    private const MODULE_SLUG = 'field-leadership';

    private const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Sinkronkan observer utama (pelaksana observasi) ke SAP actual.
     *
     * Dipertahankan sebagai pintu masuk kompatibel. Karena perhitungan kini
     * idempotent, pemanggilan berulang untuk FL yang sama tidak menambah angka.
     */
    public static function syncObserver(string $flId, ?string $userIdOrEmpId, ?string $date = null): void
    {
        if (!$userIdOrEmpId || !Schema::hasTable('sap_monthly_actual')) {
            return;
        }

        $employee = DB::table('employees')
            ->where('id', $userIdOrEmpId)
            ->orWhere('user_id', $userIdOrEmpId)
            ->first();

        if (!$employee) {
            return;
        }

        self::recalculateForEmployee($employee->id, ($date ? Carbon::parse($date) : now())->year);
    }

    /**
     * Sinkronkan anggota tim observasi ke SAP.
     *
     * @param array $members Array of ['employee_id' => ..., 'type' => ...]
     */
    public static function syncObservationMembers(string $flId, array $members, ?string $date = null): void
    {
        if (empty($members) || !Schema::hasTable('sap_monthly_actual')) {
            return;
        }

        $year = ($date ? Carbon::parse($date) : now())->year;

        $employeeIds = collect($members)
            ->pluck('employee_id')
            ->filter()
            ->unique()
            ->values();

        foreach ($employeeIds as $employeeId) {
            self::recalculateForEmployee($employeeId, $year);
        }
    }

    /**
     * Hitung ulang SATU baris sap_monthly_actual untuk karyawan & tahun tertentu
     * berdasarkan seluruh observasi FL tempat ia terlibat.
     *
     * Aman dipanggil berulang kali — hasilnya selalu sama.
     */
    public static function recalculateForEmployee(string $employeeId, int $year): void
    {
        if (!Schema::hasTable('sap_monthly_actual')) {
            return;
        }

        $employee = DB::table('employees')->where('id', $employeeId)->first();

        if (!$employee) {
            return;
        }

        $monthly = self::countMonthly($employee, $year);
        $total   = array_sum($monthly);

        $existing = DB::table('sap_monthly_actual')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->where('module_slug', self::MODULE_SLUG)
            ->first();

        // Tidak ada keterlibatan sama sekali → hapus baris agar matrix bersih.
        if ($total === 0) {
            if ($existing) {
                DB::table('sap_monthly_actual')->where('id', $existing->id)->delete();
            }
            return;
        }

        $payload = array_merge($monthly, [
            'user_id'         => $employee->user_id ?? null,
            'module_name'     => 'Field Leadership',
            'module_slug'     => self::MODULE_SLUG,
            'employee_number' => $employee->number ?? $employee->id_number ?? null,
            'employee_name'   => $employee->name ?? null,
            'year'            => $year,
            'total'           => $total,
            'updated_at'      => now(),
        ]);

        if ($existing) {
            DB::table('sap_monthly_actual')->where('id', $existing->id)->update($payload);
        } else {
            DB::table('sap_monthly_actual')->insert(array_merge($payload, [
                'id'         => (string) Str::uuid(),
                'created_at' => now(),
            ]));
        }
    }

    /**
     * Hitung ulang seluruh data aktual SAP dari observasi FL di database.
     *
     * Perbaikan dibanding versi sebelumnya:
     *  1. Dijalankan dalam transaksi — gagal di tengah tidak menghapus data.
     *  2. Menghitung observer DAN anggota tim (sebelumnya anggota tim hilang,
     *     menyebabkan 24 dari 40 record lenyap saat tombol recalculate ditekan).
     *  3. Satu observasi dihitung satu kali walau karyawan tercatat sebagai
     *     observer sekaligus anggota tim pada FL yang sama.
     *
     * @return int Jumlah baris sap_monthly_actual yang terbentuk.
     */
    public static function recalculateAll(?int $year = null): int
    {
        if (!Schema::hasTable('sap_monthly_actual')) {
            return 0;
        }

        return DB::transaction(function () use ($year) {
            // 1. Kumpulkan seluruh karyawan yang terlibat pada tahun terkait.
            $employeeIds = self::involvedEmployeeIds($year);

            // 2. Hapus baris yang tidak lagi punya keterlibatan.
            $staleQuery = DB::table('sap_monthly_actual')
                ->where('module_slug', self::MODULE_SLUG);

            if ($year !== null) {
                $staleQuery->where('year', $year);
            }

            if ($employeeIds->isEmpty()) {
                $staleQuery->delete();
                return 0;
            }

            $staleQuery->whereNotIn('employee_id', $employeeIds->all())->delete();

            // 3. Hitung ulang tiap karyawan dari nol (idempotent).
            $count = 0;
            foreach ($employeeIds as $employeeId) {
                $employee = DB::table('employees')->where('id', $employeeId)->first();
                if (!$employee) {
                    continue;
                }

                foreach (self::yearsFor($employee, $year) as $targetYear) {
                    self::recalculateForEmployee($employeeId, $targetYear);
                    $count++;
                }
            }

            return $count;
        });
    }

    /**
     * Daftar employee_id yang menjadi observer atau anggota tim.
     */
    private static function involvedEmployeeIds(?int $year)
    {
        $observerIds = DB::table('field_leaderships')
            ->when($year !== null, fn ($q) => $q->whereYear('date', $year))
            ->whereNotNull('created_by')
            ->pluck('created_by');

        $memberIds = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->when($year !== null, fn ($q) => $q->whereYear('fl.date', $year))
            ->whereNotNull('m.employee_id')
            ->pluck('m.employee_id');

        $raw = $observerIds->merge($memberIds)->unique()->values();

        // created_by bisa berisi employees.id ATAU users.id — normalkan ke employees.id.
        $normalized = collect();

        foreach ($raw as $identifier) {
            $employeeId = DB::table('employees')
                ->where('id', $identifier)
                ->orWhere('user_id', $identifier)
                ->value('id');

            if ($employeeId) {
                $normalized->push($employeeId);
            }
        }

        return $normalized->unique()->values();
    }

    /**
     * Tahun yang perlu dihitung untuk seorang karyawan.
     */
    private static function yearsFor(object $employee, ?int $year): array
    {
        if ($year !== null) {
            return [$year];
        }

        $years = collect();

        $observerYears = DB::table('field_leaderships')
            ->where(fn ($q) => $q->where('created_by', $employee->id)
                ->when($employee->user_id, fn ($qq) => $qq->orWhere('created_by', $employee->user_id)))
            ->selectRaw('DISTINCT YEAR(date) as y')
            ->pluck('y');

        $memberYears = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->where('m.employee_id', $employee->id)
            ->selectRaw('DISTINCT YEAR(fl.date) as y')
            ->pluck('y');

        $years = $observerYears->merge($memberYears)->filter()->unique()->sort()->values();

        return $years->isEmpty() ? [(int) date('Y')] : $years->all();
    }

    /**
     * Hitung jumlah observasi per bulan untuk satu karyawan.
     *
     * Satu observasi dihitung satu kali per karyawan, walaupun ia tercatat
     * sebagai observer sekaligus anggota tim pada observasi yang sama.
     *
     * @return array<string,int> 12 kunci bulan
     */
    private static function countMonthly(object $employee, int $year): array
    {
        $observerFlIds = DB::table('field_leaderships')
            ->whereYear('date', $year)
            ->where(function ($q) use ($employee) {
                $q->where('created_by', $employee->id);

                if (!empty($employee->user_id)) {
                    $q->orWhere('created_by', $employee->user_id);
                }
            })
            ->pluck('id');

        $memberFlIds = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->whereYear('fl.date', $year)
            ->where('m.employee_id', $employee->id)
            ->pluck('m.fl_id');

        $flIds = $observerFlIds->merge($memberFlIds)->unique()->values();

        $monthly = array_fill_keys(self::MONTHS, 0);

        if ($flIds->isEmpty()) {
            return $monthly;
        }

        $dates = DB::table('field_leaderships')
            ->whereIn('id', $flIds)
            ->whereNotNull('date')
            ->pluck('date');

        foreach ($dates as $date) {
            $month = strtolower(Carbon::parse($date)->format('F'));

            if (array_key_exists($month, $monthly)) {
                $monthly[$month]++;
            }
        }

        return $monthly;
    }
}
