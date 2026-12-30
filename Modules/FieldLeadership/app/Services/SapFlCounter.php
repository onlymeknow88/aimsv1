<?php

namespace Modules\FieldLeadership\App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Sumber tunggal perhitungan aktivitas Field Leadership untuk SAP.
 *
 * MENGAPA DIPUSATKAN
 * ------------------
 * Sebelumnya query aktivitas FL ditulis ulang di matrix() dan export(), lalu
 * ditambah lagi perhitungan terpisah untuk KPI. Setiap tempat menghitung
 * cakupan yang berbeda, sehingga angka di layar tidak bisa dijumlahkan:
 *
 *   - kolom PTO/TTT/HR  → hanya dokumen yang dibuat sendiri (created_by)
 *   - sel 12 bulan      → partisipasi (pembuat ATAU anggota tim)
 *   - kolom Aktual      → partisipasi
 *
 * Akibat nyata: Ari Suwarna tampil TTT = 1, tetapi sel Okt dan Nov masing-
 * masing 1 dan Aktual 2. Guntur Pasaribu TTT = 3 tetapi Aktual 6. Tidak ada
 * baris yang bisa dijumlahkan dengan benar.
 *
 * PEMISAHAN YANG DIPAKAI (opsi 3)
 * ------------------------------
 * Kedua sudut pandang disajikan terpisah, bukan dicampur:
 *
 *   dibuat     → dokumen yang dia buat sendiri (created_by = users.id)
 *   anggota    → dokumen orang lain yang dia ikuti sebagai anggota tim
 *   dibuat + anggota = partisipasi (dasar kolom Aktual)
 *
 * Dengan begitu kolom "dibuat sendiri" tetap sesuai maksud pengguna, sementara
 * kontribusi sebagai anggota tim tidak hilang dan tetap bisa diaudit.
 *
 * KONVENSI IDENTIFIER
 * -------------------
 * Ini jebakan nyata pada skema ini — dua tabel FL memakai konvensi berbeda:
 *
 *   field_leaderships.created_by      → users.id   (16/16 baris data 2026)
 *   field_leadership_members.employee_id → employees.id (27/27 baris)
 *
 * Terbukti dari FieldLeadershipApiController: `created_by` diisi dengan
 * `auth()->user()?->employee_id ?? auth()->id()`. Tabel `users` tidak punya
 * kolom `employee_id`, jadi nilai itu selalu jatuh ke `users.id`.
 *
 * Karena itu pencarian memakai dua identifier (employees.id dan
 * employees.user_id) sekaligus, lalu hasilnya dinormalkan kembali ke
 * employees.id. Tanpa normalisasi, angka pembuat akan selalu 0.
 *
 * STATUS
 * ------
 * Semua status dihitung, termasuk Draft dan Open. Ini mengikuti cara modul
 * Field Leadership sendiri menghitung (lihat analytics()), berbeda dengan JSA
 * yang harus berstatus approved (lihat SapJsaCounter).
 */
class SapFlCounter
{
    public const TYPE_PTO = 'Planned Task Observation';
    public const TYPE_TTT = 'Take Time Talk';
    public const TYPE_HR  = 'Hazard Report';

    /** Tipe yang dihitung SAP, dipetakan ke kunci kolom di UI. */
    public const TYPES = [
        self::TYPE_PTO => 'pto',
        self::TYPE_TTT => 'ttt',
        self::TYPE_HR  => 'hr',
    ];

    public const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Peta identifier → employees.id, beserta daftar identifier untuk dicari.
     *
     * @param  array<int, string>  $employeeIds
     * @return array{0: array<string, string>, 1: array<int, string>}
     */
    private static function resolveIdentifiers(array $employeeIds): array
    {
        $employees = DB::table('employees')
            ->whereIn('id', $employeeIds)
            ->select('id', 'user_id')
            ->get();

        $idToEmployee = [];
        $searchIds = [];

        foreach ($employees as $e) {
            $idToEmployee[$e->id] = $e->id;
            $searchIds[] = $e->id;

            if (!empty($e->user_id)) {
                $idToEmployee[$e->user_id] = $e->id;
                $searchIds[] = $e->user_id;
            }
        }

        return [$idToEmployee, array_values(array_unique($searchIds))];
    }

    /**
     * Dokumen FL yang DIBUAT sendiri oleh karyawan (key = employees.id).
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<string, object{pto: int, ttt: int, hr: int, total: int}>
     */
    public static function createdByEmployee(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $employeeIds = array_values(array_filter($employeeIds));

        if (empty($employeeIds)) {
            return collect();
        }

        [$idToEmployee, $searchIds] = self::resolveIdentifiers($employeeIds);

        if (empty($searchIds)) {
            return collect();
        }

        $query = DB::table('field_leaderships as fl')
            ->whereIn('fl.created_by', $searchIds);

        if ($startDate && $endDate) {
            $query->whereBetween('fl.date', [$startDate, $endDate]);
        } else {
            $query->whereYear('fl.date', $year);
        }

        $rows = $query->select(
                'fl.created_by',
                'fl.type',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('fl.created_by', 'fl.type')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $employeeId = $idToEmployee[$row->created_by] ?? null;

            if ($employeeId === null) {
                continue;
            }

            $counts[$employeeId] ??= ['pto' => 0, 'ttt' => 0, 'hr' => 0];

            $key = self::TYPES[$row->type] ?? null;

            if ($key !== null) {
                $counts[$employeeId][$key] += (int) $row->total;
            }
        }

        return collect($counts)->map(fn ($c) => (object) ($c + ['total' => array_sum($c)]));
    }

    /**
     * Dokumen FL orang lain yang DIIKUTI sebagai anggota tim (key = employees.id).
     *
     * Dokumen yang dia buat sendiri tidak dihitung di sini, supaya
     * `dibuat + anggota` tidak pernah menghitung satu dokumen dua kali.
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<string, object{pto: int, ttt: int, hr: int, total: int}>
     */
    public static function asMember(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $employeeIds = array_values(array_filter($employeeIds));

        if (empty($employeeIds)) {
            return collect();
        }

        [$idToEmployee, $searchIds] = self::resolveIdentifiers($employeeIds);

        $query = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->whereIn('m.employee_id', $employeeIds);

        if ($startDate && $endDate) {
            $query->whereBetween('fl.date', [$startDate, $endDate]);
        } else {
            $query->whereYear('fl.date', $year);
        }

        $rows = $query->select('m.employee_id', 'fl.id as fl_id', 'fl.type', 'fl.created_by')
            ->get();

        $counts = [];
        $seen = [];

        foreach ($rows as $row) {
            // Karyawan bisa tercatat lebih dari sekali pada dokumen yang sama
            // (mis. satu baris Internal dan satu baris Contractor).
            $uniqueKey = $row->employee_id.'|'.$row->fl_id;

            if (isset($seen[$uniqueKey])) {
                continue;
            }

            $seen[$uniqueKey] = true;

            // Lewati dokumen yang dia buat sendiri — sudah dihitung di
            // createdByEmployee(), dan memasukkannya di sini membuat
            // `dibuat + anggota` melebihi partisipasi sebenarnya.
            $creatorId = $idToEmployee[$row->created_by] ?? null;

            if ($creatorId === $row->employee_id) {
                continue;
            }

            $counts[$row->employee_id] ??= ['pto' => 0, 'ttt' => 0, 'hr' => 0];

            $key = self::TYPES[$row->type] ?? null;

            if ($key !== null) {
                $counts[$row->employee_id][$key]++;
            }
        }

        return collect($counts)->map(fn ($c) => (object) ($c + ['total' => array_sum($c)]));
    }

    /**
     * Rincian bulanan dokumen FL per karyawan (key = employees.id).
     *
     * Memuat partisipasi (dibuat + anggota) karena kolom Aktual juga memuat
     * keduanya. Tanpa ini, jumlah 12 sel bulanan tidak akan sama dengan Aktual.
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<string, array<string, int>>
     */
    public static function perEmployeeMonthly(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $employeeIds = array_values(array_filter($employeeIds));

        if (empty($employeeIds)) {
            return collect();
        }

        [$idToEmployee, $searchIds] = self::resolveIdentifiers($employeeIds);

        $rows = collect();

        // Sebagai pembuat.
        if (!empty($searchIds)) {
            $q1 = DB::table('field_leaderships as fl')
                ->whereIn('fl.created_by', $searchIds);

            if ($startDate && $endDate) {
                $q1->whereBetween('fl.date', [$startDate, $endDate]);
            } else {
                $q1->whereYear('fl.date', $year);
            }

            $rows = $rows->concat(
                $q1->select('fl.id', 'fl.date', 'fl.created_by')
                    ->get()
                    ->map(fn ($r) => (object) [
                        'employee_id' => $idToEmployee[$r->created_by] ?? null,
                        'id'          => $r->id,
                        'month'       => (int) substr((string) $r->date, 5, 2),
                    ])
            );
        }

        // Sebagai anggota tim.
        $q2 = DB::table('field_leadership_members as m')
            ->join('field_leaderships as fl', 'fl.id', '=', 'm.fl_id')
            ->whereIn('m.employee_id', $employeeIds);

        if ($startDate && $endDate) {
            $q2->whereBetween('fl.date', [$startDate, $endDate]);
        } else {
            $q2->whereYear('fl.date', $year);
        }

        $rows = $rows->concat(
            $q2->select('m.employee_id', 'fl.id', 'fl.date')
                ->get()
                ->map(fn ($r) => (object) [
                    'employee_id' => $r->employee_id,
                    'id'          => $r->id,
                    'month'       => (int) substr((string) $r->date, 5, 2),
                ])
        );

        $months = [];
        $seen = [];

        foreach ($rows as $row) {
            if (empty($row->employee_id)) {
                continue;
            }

            // Satu dokumen dihitung sekali per karyawan, walau dia berperan
            // sebagai pembuat dan anggota sekaligus.
            $uniqueKey = $row->employee_id.'|'.$row->id;

            if (isset($seen[$uniqueKey])) {
                continue;
            }

            $seen[$uniqueKey] = true;

            $months[$row->employee_id] ??= array_fill_keys(self::MONTHS, 0);

            $index = $row->month - 1;

            if (isset(self::MONTHS[$index])) {
                $months[$row->employee_id][self::MONTHS[$index]]++;
            }
        }

        return collect($months);
    }

    /**
     * Total aktivitas FL (partisipasi unik) untuk sekumpulan karyawan.
     *
     * @param  array<int, string>  $employeeIds
     */
    public static function totalParticipation(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null): int
    {
        return (int) self::perEmployeeMonthly($employeeIds, $year, $startDate, $endDate)
            ->map(fn ($months) => array_sum($months))
            ->sum();
    }
}
