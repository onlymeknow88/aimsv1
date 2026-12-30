<?php

namespace Modules\FieldLeadership\App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class FieldLeadershipSapTargetImport implements ToCollection
{
    protected int $year;
    public int $successCount = 0;
    public int $failedCount = 0;
    public array $errors = [];

    protected array $monthKeys = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december'
    ];

    public function __construct(int $year)
    {
        $this->year = $year;
    }

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            return;
        }

        // Tentukan apakah baris 1 dan 2 adalah dual header (Bulan + Week) atau single header
        $row1 = $rows->get(0) ? $rows->get(0)->toArray() : [];
        $row2 = $rows->get(1) ? $rows->get(1)->toArray() : [];

        // Hitung pengelompokan minggu ISO per bulan untuk tahun ini
        $weeksGrouped = $this->getIsoWeeksGroupedByMonth($this->year);

        $isDualHeader = false;
        // Cek jika baris 2 memuat pola W1, W2, dll.
        foreach ($row2 as $val) {
            if (is_string($val) && preg_match('/^w\d+$/i', trim($val))) {
                $isDualHeader = true;
                break;
            }
        }

        $headerRow = $isDualHeader ? 2 : 1;
        $dataStartIndex = $isDualHeader ? 2 : 1;

        // Petakan kolom
        $nikCol = 0;
        $annualTargetCol = 3;
        $weekColMap = []; // index_kolom => month_index (0..11)
        $monthColMap = []; // index_kolom => month_index (0..11)

        $monthAliases = [
            0  => ['jan', 'january', 'januari'],
            1  => ['feb', 'february', 'februari'],
            2  => ['mar', 'march', 'maret'],
            3  => ['apr', 'april'],
            4  => ['mei', 'may'],
            5  => ['jun', 'june', 'juni'],
            6  => ['jul', 'july', 'juli'],
            7  => ['agu', 'august', 'agustus', 'aug'],
            8  => ['sep', 'september'],
            9  => ['okt', 'october', 'oktober', 'oct'],
            10 => ['nov', 'november'],
            11 => ['des', 'december', 'desember', 'dec'],
        ];

        if ($isDualHeader) {
            // Pada dual header, baris 2 berisi W1..W52/W53
            // Kita petakan kolom minggu ke bulan berdasarkan ISO weeks
            $weekToMonth = [];
            foreach ($weeksGrouped as $mIdx => $wList) {
                foreach ($wList as $wNum) {
                    $weekToMonth[$wNum] = $mIdx;
                }
            }

            foreach ($row2 as $cIdx => $cellVal) {
                $cStr = strtolower(trim((string) $cellVal));
                if (preg_match('/^w(\d+)$/i', $cStr, $matches)) {
                    $wNum = (int) $matches[1];
                    if (isset($weekToMonth[$wNum])) {
                        $weekColMap[$cIdx] = $weekToMonth[$wNum];
                    }
                }
            }
        } else {
            // Single header: baris 1 berisi nama kolom (NIK, Target Tahunan, Jan, Feb, dst)
            foreach ($row1 as $cIdx => $cellVal) {
                $cStr = strtolower(trim((string) $cellVal));
                if (in_array($cStr, ['nik', 'employee_number', 'id_number'])) {
                    $nikCol = $cIdx;
                } elseif (str_contains($cStr, 'target') && (str_contains($cStr, 'tahun') || str_contains($cStr, 'annual'))) {
                    $annualTargetCol = $cIdx;
                } else {
                    foreach ($monthAliases as $mIdx => $aliases) {
                        if (in_array($cStr, $aliases)) {
                            $monthColMap[$cIdx] = $mIdx;
                            break;
                        }
                    }
                }
            }
        }

        // Cache all employees by number & id_number for fast lookup
        $employees = DB::table('employees')
            ->select('id', 'user_id', 'number', 'id_number', 'name')
            ->get();

        $empByNumber = [];
        foreach ($employees as $e) {
            if ($e->number) {
                $empByNumber[trim((string) $e->number)] = $e;
            }
            if ($e->id_number) {
                $empByNumber[trim((string) $e->id_number)] = $e;
            }
        }

        for ($idx = $dataStartIndex; $idx < $rows->count(); $idx++) {
            $row = $rows->get($idx)->toArray();
            $rowNum = $idx + 1; // Baris riil di Excel

            $nik = trim((string) ($row[$nikCol] ?? ''));
            if ($nik === '') {
                continue; // Lewati baris kosong
            }

            $emp = $empByNumber[$nik] ?? null;
            if (!$emp) {
                $this->failedCount++;
                $this->errors[] = "Baris {$rowNum}: Personil dengan NIK '{$nik}' tidak ditemukan di master employee.";
                continue;
            }

            $monthlyValues = array_fill_keys($this->monthKeys, 0);
            $hasInput = false;

            if ($isDualHeader && !empty($weekColMap)) {
                // Jumlahkan target per week ke bulannya masing-masing
                foreach ($weekColMap as $cIdx => $mIdx) {
                    $wVal = $row[$cIdx] ?? null;
                    if (is_numeric($wVal)) {
                        $mKey = $this->monthKeys[$mIdx];
                        $monthlyValues[$mKey] += max(0, (int) $wVal);
                        $hasInput = true;
                    }
                }
            } elseif (!empty($monthColMap)) {
                // Single header per bulan
                foreach ($monthColMap as $cIdx => $mIdx) {
                    $mVal = $row[$cIdx] ?? null;
                    if (is_numeric($mVal)) {
                        $mKey = $this->monthKeys[$mIdx];
                        $monthlyValues[$mKey] = max(0, (int) $mVal);
                        $hasInput = true;
                    }
                }
            }

            // Target tahunan
            $rawAnnual = $row[$annualTargetCol] ?? null;
            if (is_numeric($rawAnnual)) {
                $annualTarget = max(0, (int) $rawAnnual);
                if (!$hasInput) {
                    $perMonth = (int) floor($annualTarget / 12);
                    $rem = $annualTarget % 12;
                    $mI = 0;
                    foreach ($this->monthKeys as $mKey) {
                        $monthlyValues[$mKey] = $perMonth + ($mI < $rem ? 1 : 0);
                        $mI++;
                    }
                }
            } else {
                $annualTarget = array_sum($monthlyValues);
            }

            $existing = DB::table('sap_monthly_target')
                ->where('employee_id', $emp->id)
                ->where('year', $this->year)
                ->where('module_slug', 'field-leadership')
                ->first();

            $data = [
                'user_id'     => $emp->user_id ?? null,
                'module_name' => 'Field Leadership',
                'total'       => $annualTarget,
                'updated_at'  => now(),
            ];

            foreach ($monthlyValues as $mCol => $mVal) {
                $data[$mCol] = $mVal;
            }

            if ($existing) {
                DB::table('sap_monthly_target')->where('id', $existing->id)->update($data);
            } else {
                $data['id']          = (string) Str::uuid();
                $data['employee_id'] = $emp->id;
                $data['module_slug'] = 'field-leadership';
                $data['year']        = $this->year;
                $data['created_at']  = now();
                DB::table('sap_monthly_target')->insert($data);
            }

            $this->successCount++;
        }
    }

    /**
     * Menghitung pengelompokan nomor minggu ISO 8601 ke dalam 12 bulan (indeks 0..11).
     */
    protected function getIsoWeeksGroupedByMonth(int $year): array
    {
        $jan4 = new \DateTime("{$year}-01-04", new \DateTimeZone('UTC'));
        $dayOfWeek = (int) $jan4->format('N');
        $week1Monday = (clone $jan4)->modify('-' . ($dayOfWeek - 1) . ' days');

        $dec28 = new \DateTime("{$year}-12-28", new \DateTimeZone('UTC'));
        $dec28Day = (int) $dec28->format('N');
        $lastMonday = (clone $dec28)->modify('-' . ($dec28Day - 1) . ' days');

        $diffDays = $week1Monday->diff($lastMonday)->days;
        $totalWeeks = (int) round($diffDays / 7) + 1;

        $grouped = array_fill(0, 12, []);
        for ($w = 1; $w <= $totalWeeks; $w++) {
            $mon = (clone $week1Monday)->modify('+' . (($w - 1) * 7) . ' days');
            $thu = (clone $mon)->modify('+3 days');
            $mIndex = min(11, max(0, (int) $thu->format('n') - 1));
            $grouped[$mIndex][] = $w;
        }

        return $grouped;
    }
}
