<?php

namespace Modules\FieldLeadership\App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber tunggal aturan perhitungan JSA untuk SAP.
 *
 * MENGAPA DIPUSATKAN
 * ------------------
 * Sebelumnya query JSA ditulis ulang di empat tempat pada
 * FieldLeadershipSapApiController (matrix, KPI, export, dan KPI per karyawan).
 * Semuanya lupa menyaring status dokumen, sehingga SAP menghitung JSA yang
 * masih draft maupun yang sudah obsolete.
 *
 * Contoh nyata pada data 2026: dari 12 baris jsa_documents, hanya 6 yang sah.
 * Akibatnya JSA Fadjri Wivindi terbaca 2 padahal 1 di antaranya berstatus
 * obsolete, dan Nathan Vaunino Sianipar terbaca 3 padahal tidak satu pun
 * dokumennya sudah disetujui.
 *
 * ATURAN
 * ------
 * Mengikuti aturan modul DocumentSystem sendiri (lihat GeneralController):
 *
 *   - status = 5          → APPROVED (satu-satunya status yang dianggap sah)
 *   - is_obsolate = false → belum digantikan revisi yang lebih baru
 *
 * Dokumen berstatus 1/2/3/4/6/7 adalah draft, menunggu review, ditolak, atau
 * dalam revisi — semuanya belum boleh dihitung sebagai capaian.
 *
 * TANGGAL
 * -------
 * Memakai COALESCE(doc_created, created_at) karena `doc_created` boleh NULL
 * pada dokumen lama; tanpa cadangan itu, dokumen tersebut hilang dari hitungan
 * tahun berjalan.
 */
class SapJsaCounter
{
    /** Status approved pada modul DocumentSystem. */
    public const STATUS_APPROVED = 5;

    /** Nama kolom bulan, dipakai untuk rincian bulanan. */
    public const MONTHS = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];

    /**
     * Apakah tabel sumber tersedia? Modul DocumentSystem bersifat opsional.
     */
    public static function available(): bool
    {
        return Schema::hasTable('jsa_documents');
    }

    /**
     * Query dasar JSA yang sah pada satu tahun (atau rentang tanggal).
     *
     * @return \Illuminate\Database\Query\Builder
     */
    public static function query(int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $q = DB::table('jsa_documents as jsa')
            ->where('jsa.status', self::STATUS_APPROVED)
            ->where('jsa.is_obsolate', false);

        if ($startDate && $endDate) {
            $q->whereBetween(DB::raw('COALESCE(jsa.doc_created, jsa.created_at)'), [$startDate, $endDate]);
        } else {
            $q->whereYear(DB::raw('COALESCE(jsa.doc_created, jsa.created_at)'), $year);
        }

        return $q;
    }

    /**
     * Peta identifier → employees.id, beserta daftar identifier untuk dicari.
     *
     * `jsa_documents` menyimpan user_id/created_by yang bisa berisi users.id
     * maupun employees.id tergantung modul yang menulis. Karena itu kedua
     * identifier diterima, lalu hasilnya dipetakan kembali ke employees.id
     * agar cocok dengan baris matriks.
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
     * Dokumen JSA sah untuk sekumpulan karyawan, satu baris per dokumen.
     *
     * Sengaja mengembalikan baris (bukan hasil COUNT) supaya satu dokumen yang
     * cocok lewat created_by DAN user_id sekaligus tidak terhitung dua kali.
     * Pemanggil yang menjumlahkan tinggal menghitung barisnya.
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<int, object{employee_id: string, id: string, month: int}>
     */
    public static function documents(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $employeeIds = array_values(array_filter($employeeIds));

        if (empty($employeeIds) || !self::available()) {
            return collect();
        }

        [$idToEmployee, $searchIds] = self::resolveIdentifiers($employeeIds);

        if (empty($searchIds)) {
            return collect();
        }

        $rows = self::query($year, $startDate, $endDate)
            ->where(function ($q) use ($searchIds) {
                $q->whereIn('jsa.created_by', $searchIds)
                  ->orWhereIn('jsa.user_id', $searchIds);
            })
            ->select(
                'jsa.id',
                'jsa.created_by',
                'jsa.user_id',
                DB::raw('COALESCE(jsa.doc_created, jsa.created_at) as doc_date')
            )
            ->get();

        $documents = [];

        foreach ($rows as $row) {
            $employeeId = $idToEmployee[$row->created_by] ?? $idToEmployee[$row->user_id] ?? null;

            if ($employeeId === null) {
                continue;
            }

            // Satu dokumen hanya dihitung sekali walau cocok lewat dua kolom.
            $documents[$row->id] = (object) [
                'employee_id' => $employeeId,
                'id'          => $row->id,
                'month'       => (int) substr((string) $row->doc_date, 5, 2),
                'doc_date'    => (string) $row->doc_date,
            ];
        }

        return collect(array_values($documents));
    }

    /**
     * Jumlah JSA sah per karyawan (key = employees.id).
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<string, int>
     */
    public static function perEmployee(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        return self::documents($employeeIds, $year, $startDate, $endDate)
            ->groupBy('employee_id')
            ->map(fn ($rows) => $rows->count());
    }

    /**
     * Jumlah JSA sah per karyawan per bulan (key = employees.id).
     *
     * Dipakai agar kolom bulanan pada matriks bisa dijumlahkan dan hasilnya
     * sama dengan kolom Aktual. Sebelumnya JSA hanya masuk ke total, sehingga
     * sel 12 bulan selalu lebih kecil dari Aktual.
     *
     * @param  array<int, string>  $employeeIds
     * @return \Illuminate\Support\Collection<string, array<string, int>>
     */
    public static function perEmployeeMonthly(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null)
    {
        $empty = array_fill_keys(self::MONTHS, 0);

        return self::documents($employeeIds, $year, $startDate, $endDate)
            ->groupBy('employee_id')
            ->map(function ($rows) use ($empty) {
                $months = $empty;

                foreach ($rows as $row) {
                    $index = $row->month - 1;

                    if (isset(self::MONTHS[$index])) {
                        $months[self::MONTHS[$index]]++;
                    }
                }

                return $months;
            });
    }

    /**
     * Total JSA sah untuk sekumpulan karyawan.
     *
     * @param  array<int, string>  $employeeIds
     */
    public static function total(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null): int
    {
        return self::documents($employeeIds, $year, $startDate, $endDate)->count();
    }
}
