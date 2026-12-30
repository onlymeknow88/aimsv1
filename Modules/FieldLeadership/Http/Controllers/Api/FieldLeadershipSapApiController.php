<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\FieldLeadership\App\Exports\FieldLeadershipSapExport;
use Modules\FieldLeadership\App\Exports\FieldLeadershipSapTemplateExport;
use Modules\FieldLeadership\App\Imports\FieldLeadershipSapTargetImport;
use Modules\FieldLeadership\App\Services\SapFlCounter;
use Modules\FieldLeadership\App\Services\SapJsaCounter;
use Modules\FieldLeadership\App\Services\SapTargetCalculator;
use Modules\FieldLeadership\App\Services\SapWeeklyCounter;
use Modules\FieldLeadership\App\Traits\AuthorizesFlActions;

class FieldLeadershipSapApiController extends Controller
{
    use AuthorizesFlActions;
    /**
     * Matriks pencapaian SAP (Target vs Actual) per karyawan untuk Field Leadership.
     */
    public function matrix(Request $request)
    {
        $year = (int) ($request->input('year') ?: date('Y'));
        $rawDept = $request->input('department_ids') ?? $request->input('department_id');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && trim($rawDept) !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }
        $companyId = $request->input('company_id');
        $search = trim((string) $request->input('search'));
        $perPage = max(1, min(100, (int) ($request->input('per_page', 15))));

        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $rawActive = $request->input('active_months');
        $activeMonths = null;
        if (is_array($rawActive)) {
            $activeMonths = array_values($rawActive);
        } elseif (is_string($rawActive) && trim($rawActive) !== '') {
            $activeMonths = array_values(array_filter(explode(',', $rawActive)));
        }
        $isYtd = !empty($activeMonths) && count($activeMonths) < 12;

        // Ambil default target tahunan dari parameter modul FL
        $param = DB::table('field_leadership_parameters')->first();
        $defaultAnnualTarget = (int) ($param->annual_target ?? 100);
        $defaultMonthlyTarget = (int) ceil($defaultAnnualTarget / 12);

        // Query base karyawan
        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.user_id',
                'e.name',
                'e.number',
                'e.id_number',
                'e.position',
                'e.grade',
                'e.department_id',
                'd.name as department_name'
            );

        // CAKUPAN SAP — hanya karyawan yang benar-benar diukur.
        //
        // Sebelumnya seluruh 544 karyawan aktif masuk matrix, sehingga 99,8%
        // baris menampilkan target default 100 yang bukan ketetapan siapa pun.
        // Itu membuat ringkasan tidak informatif.
        //
        // Yang masuk sekarang: karyawan yang punya pemetaan grade SAP ATAU
        // sudah diset target manual. Dua-duanya bukti bahwa ia memang diukur.
        // Target manual wajib ikut, kalau tidak data asli admin bisa hilang
        // dari tampilan hanya karena grade-nya belum dipetakan.
        if (!$request->boolean('include_unmapped')) {
            $query->where(function ($q) use ($year) {
                $q->whereExists(function ($sub) use ($year) {
                    $sub->select(DB::raw(1))
                        ->from('sap_employee_grades as sg')
                        ->whereColumn('sg.employee_id', 'e.id')
                        ->where('sg.year', $year)
                        ->where('sg.module_slug', 'field-leadership');
                })->orWhereExists(function ($sub) use ($year) {
                    $sub->select(DB::raw(1))
                        ->from('sap_monthly_target as st')
                        ->whereColumn('st.employee_id', 'e.id')
                        ->where('st.year', $year)
                        ->where('st.module_slug', 'field-leadership')
                        ->whereNull('st.deleted_at');
                });
            });
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        if ($companyId) {
            $query->where('e.company_id', $companyId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('e.number', 'like', "%{$search}%")
                  ->orWhere('e.id_number', 'like', "%{$search}%")
                  ->orWhere('e.position', 'like', "%{$search}%");
            });
        }

        $totalEmployees = (clone $query)->count();
        $baseQuery = clone $query;
        $employees = $query->orderBy('e.name', 'asc')->paginate($perPage);

        $employeeIds = collect($employees->items())->pluck('id')->all();

        // Aktivitas Field Leadership, dipisah dua sudut pandang (lihat SapFlCounter):
        //   dibuat  → dokumen yang dia buat sendiri
        //   anggota → dokumen orang lain yang dia ikuti sebagai anggota tim
        // `dibuat + anggota` = partisipasi, dasar kolom Aktual.
        // Sebelumnya hanya `dibuat` yang dihitung, sehingga kolom PTO/TTT/HR
        // tidak pernah sama dengan Aktual dan sel bulanan.
        $flCreated = SapFlCounter::createdByEmployee($employeeIds, $year, $startDate, $endDate);
        $flMember  = SapFlCounter::asMember($employeeIds, $year, $startDate, $endDate);
        $flMonthly = SapFlCounter::perEmployeeMonthly($employeeIds, $year, $startDate, $endDate);

        // Statistik JSA dari modul DocumentSystem (hanya dokumen sah).
        // Aturan status/obsolete dipusatkan di SapJsaCounter agar matrix, KPI,
        // dan export tidak bisa berbeda.
        $jsaCounts  = SapJsaCounter::perEmployee($employeeIds, $year, $startDate, $endDate);
        $jsaMonthly = SapJsaCounter::perEmployeeMonthly($employeeIds, $year, $startDate, $endDate);

        // Realisasi OSPEK (input manual atau dari modul OSPEK).
        $ospekActuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'ospek')
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('employee_id');

        // Realisasi modul program K3 lainnya (SMI, Inspeksi Tempat Kerja, Evaluasi PJP, dll)
        $otherActuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->whereNotIn('module_slug', ['field-leadership', 'jsa', 'ospek'])
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('employee_id');

        $actuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->get()
            ->keyBy('employee_id');

        $targets = DB::table('sap_monthly_target')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->get()
            ->keyBy('employee_id');

        // Target dihitung lewat SapTargetCalculator dalam satu batch (bukan
        // query per baris). Prioritas: manual > grade-formula > fallback.
        // Saat feature flag mati, kalkulator mengembalikan fallback untuk semua,
        // tetapi blok di bawah tetap memakai baris sap_monthly_target lebih dulu
        // sehingga perilaku lama tidak berubah.
        $computedTargets = SapTargetCalculator::forEmployees($employeeIds, $year);

        // Breakdown mingguan & bulanan per program K3 untuk tampilan collapse matriks
        $weeklyPrograms = SapWeeklyCounter::forEmployees($employeeIds, $year, $startDate, $endDate);

        // Total kehadiran untuk tooltip di UI — satu query.
        $attendanceTotals = Schema::hasTable('sap_monthly')
            ? DB::table('sap_monthly')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'field-leadership')
                ->whereNull('deleted_at')
                ->pluck('total', 'employee_id')
            : collect();

        $months = [
            'january', 'february', 'march', 'april', 'may', 'june',
            'july', 'august', 'september', 'october', 'november', 'december'
        ];

        $items = [];
        foreach ($employees->items() as $emp) {
            $tRow = $targets->get($emp->id);
            $aRow = $actuals->get($emp->id);

            $created = $flCreated->get($emp->id);
            $member  = $flMember->get($emp->id);

            $empPto = (int) ($created->pto ?? 0);
            $empTtt = (int) ($created->ttt ?? 0);
            $empHr  = (int) ($created->hr ?? 0);

            $empPtoMember = (int) ($member->pto ?? 0);
            $empTttMember = (int) ($member->ttt ?? 0);
            $empHrMember  = (int) ($member->hr ?? 0);

            $empJsa = (int) ($jsaCounts->get($emp->id) ?? 0);
            $oRow   = $ospekActuals->get($emp->id);
            $ospekMonths = $oRow ? (array) $oRow : [];
            $empOspek = (int) ($oRow?->total ?? 0);
            if ($isYtd && !empty($activeMonths)) {
                $empOspek = 0;
                foreach ($activeMonths as $am) {
                    $empOspek += (int) ($ospekMonths[$am] ?? 0);
                }
            }

            // Realisasi program K3 lainnya (SMI, Inspeksi Tempat Kerja, Evaluasi PJP, dll)
            $otherRows = $otherActuals->get($emp->id) ?? collect();
            $empOtherTotal = 0;
            $otherMonthlySum = array_fill_keys($months, 0);
            foreach ($otherRows as $orow) {
                $orowArr = (array) $orow;
                if ($isYtd && !empty($activeMonths)) {
                    foreach ($activeMonths as $am) {
                        $empOtherTotal += (int) ($orowArr[$am] ?? 0);
                    }
                } else {
                    $empOtherTotal += (int) ($orow->total ?? 0);
                }
                foreach ($months as $m) {
                    $otherMonthlySum[$m] += (int) ($orowArr[$m] ?? 0);
                }
            }

            // Partisipasi = dibuat + anggota. Inilah dasar kolom Aktual, supaya
            // angka di kolom-kolom bisa dijumlahkan dan hasilnya cocok.
            $flParticipation = $empPto + $empTtt + $empHr
                + $empPtoMember + $empTttMember + $empHrMember;

            // Aktual = partisipasi FL + JSA + OSPEK + program lainnya. Dihitung langsung dari sumber,
            // sama seperti sel bulanan, sehingga jumlah 12 bulan selalu sama
            // dengan Aktual. Tabel sap_monthly_actual hanya dipakai sebagai
            // cadangan bila tidak ada aktivitas sama sekali (data historis).
            $flTotal = $flParticipation > 0
                ? $flParticipation
                : ($aRow ? (int) $aRow->total : 0);

            $actTotals = [
                'total'       => $flTotal + $empJsa + $empOspek + $empOtherTotal,
                'fl_total'    => $flTotal,
                'jsa_total'   => $empJsa,
                'ospek_total' => $empOspek,
                'other_total' => $empOtherTotal,
            ];
            $empActualTotal = $actTotals['total'];

            // Target: pakai hasil kalkulator bila ada. Bila kalkulator hanya
            // menghasilkan fallback sementara admin sudah menyet target manual,
            // baris sap_monthly_target tetap diutamakan agar tidak ada angka
            // yang berubah diam-diam saat fitur diaktifkan.
            $calc = $computedTargets[$emp->id] ?? null;

            if ($calc !== null && $calc['source'] !== 'fallback') {
                $empTarget = ['total' => $calc['total']] + $calc['monthly'];
                $targetSource = $calc['source'];
            } elseif ($tRow) {
                $empTarget = [
                    'total' => (int) $tRow->total,
                ];
                foreach ($months as $m) {
                    $empTarget[$m] = (int) ($tRow->{$m} ?? 0);
                }
                $targetSource = 'manual';
            } else {
                // Tidak ada dasar hitung apa pun: tidak ada pemetaan grade,
                // tidak ada kehadiran, tidak ada target manual. Dulu di sini
                // ditempel angka default sehingga semua orang "punya target"
                // yang sebenarnya tidak pernah ditetapkan. Sekarang dikosongkan
                // supaya capaian juga tidak dihitung dari angka karangan.
                $empTarget = ['total' => null];
                foreach ($months as $m) {
                    $empTarget[$m] = null;
                }
                $targetSource = 'none';
            }

            // Sel bulanan = partisipasi FL + JSA sah + OSPEK pada bulan tersebut.
            // Sebelumnya sel hanya memuat FL dari sap_monthly_actual, sehingga
            // jumlah 12 sel selalu lebih kecil dari Aktual (selisihnya = JSA + OSPEK).
            $flMonths  = $flMonthly->get($emp->id) ?? array_fill_keys($months, 0);
            $jsaMonths = $jsaMonthly->get($emp->id) ?? array_fill_keys($months, 0);

            $empActual = [
                'total'       => $actTotals['total'],
                'fl_total'    => $actTotals['fl_total'],
                'jsa_total'   => $actTotals['jsa_total'],
                'ospek_total' => $actTotals['ospek_total'],
            ];
            foreach ($months as $m) {
                $empActual[$m] = (int) ($flMonths[$m] ?? 0) + (int) ($jsaMonths[$m] ?? 0) + (int) ($ospekMonths[$m] ?? 0) + (int) ($otherMonthlySum[$m] ?? 0);
            }

            // Target yang dipakai untuk mengukur capaian:
            // Jika filter mingguan (YTD cut-off) aktif, target adalah jumlah bulan aktif
            $targetForAch = $empTarget['total'];
            if ($isYtd && $empTarget['total'] !== null) {
                $ytdTargetSum = 0;
                foreach ($activeMonths as $am) {
                    $ytdTargetSum += (int) ($empTarget[$am] ?? 0);
                }
                $targetForAch = $ytdTargetSum;
                $empTarget['ytd_total'] = $ytdTargetSum;
            }

            // Capaian hanya bermakna bila ada target. Tanpa target → null,
            // bukan 0%, karena 0% berarti "gagal" sedangkan di sini artinya
            // "belum diukur".
            $hasTarget = $targetForAch !== null && $targetForAch > 0;
            $achPercent = $hasTarget
                ? round(($empActualTotal / $targetForAch) * 100, 1)
                : null;

            $items[] = [
                'employee_id'     => $emp->id,
                'user_id'         => $emp->user_id,
                'name'            => $emp->name,
                'employee_number' => $emp->number ?: $emp->id_number,
                'position'        => $emp->position ?? '-',
                'grade'           => $emp->grade ?? '-',
                'grade_code'      => $calc['grade_code'] ?? null,
                'monthly_target'  => $calc['monthly_target'] ?? ($empTarget['january'] ?? null),
                'department_id'   => $emp->department_id,
                'department_name' => $emp->department_name ?? '-',
                'target'          => $empTarget,
                'target_source'   => $targetSource,
                'attendance'      => [
                    'total' => (int) ($attendanceTotals[$emp->id] ?? 0),
                ],
                'actual'          => $empActual,
                // Satu angka per kolom = TOTAL aktivitas (dibuat sendiri +
                // sebagai anggota tim). Ini yang cocok dengan Aktual, sehingga
                // PTO + TTT + HR + JSA + OSPEK = Aktual dan bisa dijumlahkan langsung.
                'pto'             => $empPto + $empPtoMember,
                'ttt'             => $empTtt + $empTttMember,
                'hr'              => $empHr + $empHrMember,
                // Rincian asal angka, dipakai Excel dan tooltip.
                'pto_created'     => $empPto,
                'ttt_created'     => $empTtt,
                'hr_created'      => $empHr,
                'pto_member'      => $empPtoMember,
                'ttt_member'      => $empTttMember,
                'hr_member'       => $empHrMember,
                'jsa'             => $empJsa,
                'ospek'           => $empOspek,
                'achievement'     => $achPercent,
                'programs'        => $weeklyPrograms[$emp->id] ?? [],
            ];
        }

        // Summary KPI keseluruhan data yang terfilter
        $filteredEmpIds = (clone $baseQuery)->pluck('e.id');

        // JSA sah saja, memakai aturan yang sama dengan baris tabel.
        $sumActualJsa = SapJsaCounter::total($filteredEmpIds->all(), $year, $startDate, $endDate);

        // Realisasi OSPEK terfilter.
        if ($isYtd && !empty($activeMonths)) {
            $sumActualOspek = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $filteredEmpIds)
                ->where('year', $year)
                ->where('module_slug', 'ospek')
                ->whereNull('deleted_at')
                ->sum(DB::raw(implode(' + ', $activeMonths)));
        } else {
            $sumActualOspek = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $filteredEmpIds)
                ->where('year', $year)
                ->where('module_slug', 'ospek')
                ->whereNull('deleted_at')
                ->sum('total');
        }

        // Realisasi program K3 lainnya (SMI, Evaluasi PJP, Inspeksi Tempat Kerja, dll)
        $otherQuery = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $filteredEmpIds)
            ->where('year', $year)
            ->whereNotIn('module_slug', ['field-leadership', 'jsa', 'ospek'])
            ->whereNull('deleted_at');

        if ($isYtd && !empty($activeMonths)) {
            $sumActualOther = (int) $otherQuery->sum(DB::raw(implode(' + ', $activeMonths)));
        } else {
            $sumActualOther = (int) $otherQuery->sum('total');
        }

        // Partisipasi FL + JSA + OSPEK + program lainnya, dihitung oleh service yang sama dengan baris
        // tabel supaya angka ringkasan tidak menyimpang dari jumlah baris.
        $sumActualTotal = $this->sumActualTotal($filteredEmpIds, $year, $sumActualJsa, $sumActualOspek, $sumActualOther, $startDate, $endDate);

        // KPI target harus memakai sumber yang SAMA dengan kolom Target di tabel,
        // kalau tidak angka ringkasan tidak sama dengan jumlah baris yang
        // ditampilkan (dulu hanya membaca sap_monthly_target).
        $allFilteredEmployeeIds = $filteredEmpIds->all();
        $allComputedTargets = SapTargetCalculator::forEmployees($allFilteredEmployeeIds, $year);

        $allTargetRows = DB::table('sap_monthly_target')
            ->whereIn('employee_id', $allFilteredEmployeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->get()
            ->keyBy('employee_id');

        $totalTargetSum = 0;
        $targetedCount = 0;
        $untargetedCount = 0;
        $targetedEmployeeIds = [];

        foreach ($allFilteredEmployeeIds as $empId) {
            $calc = $allComputedTargets[$empId] ?? null;

            if ($calc !== null && $calc['source'] !== 'fallback') {
                $tVal = $calc['total'];
                if ($isYtd && !empty($calc['monthly'])) {
                    $tVal = 0;
                    foreach ($activeMonths as $am) {
                        $tVal += (int) ($calc['monthly'][$am] ?? 0);
                    }
                }
                $totalTargetSum += $tVal;
                $targetedCount++;
                $targetedEmployeeIds[] = $empId;
                continue;
            }

            $tRow = $allTargetRows->get($empId);

            if ($tRow) {
                $tVal = (int) $tRow->total;
                if ($isYtd) {
                    $tVal = 0;
                    foreach ($activeMonths as $am) {
                        $tVal += (int) ($tRow->{$am} ?? 0);
                    }
                }
                $totalTargetSum += $tVal;
                $targetedCount++;
                $targetedEmployeeIds[] = $empId;
                continue;
            }

            // Tanpa grade, tanpa target manual → tidak dihitung sebagai target.
            // Menambahkan angka default di sini akan menggelembungkan KPI dengan
            // target yang tidak pernah ditetapkan.
            $untargetedCount++;
        }

        // Aktual KPI harus dibatasi ke karyawan yang bertarget. Kalau tidak,
        // pembilang memuat aktivitas orang tanpa target sementara penyebut tidak,
        // sehingga capaian bisa melebihi 100% secara tidak wajar (mis. 575%).
        $targetedActualTotal = $this->sumActualTotalForEmployees($targetedEmployeeIds, $year, $startDate, $endDate, $activeMonths);

        $overallAch = $totalTargetSum > 0
            ? round(($targetedActualTotal / $totalTargetSum) * 100, 1)
            : 0;

        return ResponseFormatter::success([
            'year'                 => $year,
            'default_annual_target'=> $defaultAnnualTarget,
            'kpi_summary'          => [
                'employee_count'       => $totalEmployees,
                'targeted_count'       => $targetedCount,
                'untargeted_count'     => $untargetedCount,
                'total_target'         => $totalTargetSum,
                'total_actual'         => $targetedActualTotal,
                'total_actual_all'     => $sumActualTotal,
                'achievement_percentage' => $overallAch,
            ],
            'data'                 => $items,
            'pagination'           => [
                'current_page' => $employees->currentPage(),
                'last_page'    => $employees->lastPage(),
                'per_page'     => $employees->perPage(),
                'total'        => $employees->total(),
            ],
        ], 'SAP Matrix retrieved successfully');
    }

    /**
     * Export rekap matriks SAP ke Excel (.xlsx).
     */
    public function export(Request $request)
    {
        $year = (int) ($request->input('year') ?: date('Y'));
        $rawDept = $request->input('department_ids') ?? $request->input('department_id');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && trim($rawDept) !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }
        $companyId = $request->input('company_id');
        $search = trim((string) $request->input('search'));

        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $rawActive = $request->input('active_months');
        $activeMonths = null;
        if (is_array($rawActive)) {
            $activeMonths = array_values($rawActive);
        } elseif (is_string($rawActive) && trim($rawActive) !== '') {
            $activeMonths = array_values(array_filter(explode(',', $rawActive)));
        }
        $isYtd = !empty($activeMonths) && count($activeMonths) < 12;

        $param = DB::table('field_leadership_parameters')->first();
        $defaultAnnualTarget = (int) ($param->annual_target ?? 100);
        $defaultMonthlyTarget = (int) ceil($defaultAnnualTarget / 12);

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.user_id',
                'e.name',
                'e.number',
                'e.id_number',
                'e.position',
                'e.grade',
                'e.department_id',
                'd.name as department_name'
            );

        if (\Illuminate\Support\Facades\Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        if ($companyId) {
            $query->where('e.company_id', $companyId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('e.name', 'like', "%{$search}%")
                  ->orWhere('e.number', 'like', "%{$search}%")
                  ->orWhere('e.id_number', 'like', "%{$search}%")
                  ->orWhere('e.position', 'like', "%{$search}%");
            });
        }

        // Cakupan sama dengan matrix(): hanya yang punya pemetaan grade atau
        // target manual. Tanpa ini hasil export berbeda dengan yang terlihat
        // di layar.
        if (!$request->boolean('include_unmapped')) {
            $query->where(function ($q) use ($year) {
                $q->whereExists(function ($sub) use ($year) {
                    $sub->select(DB::raw(1))
                        ->from('sap_employee_grades as sg')
                        ->whereColumn('sg.employee_id', 'e.id')
                        ->where('sg.year', $year)
                        ->where('sg.module_slug', 'field-leadership');
                })->orWhereExists(function ($sub) use ($year) {
                    $sub->select(DB::raw(1))
                        ->from('sap_monthly_target as st')
                        ->whereColumn('st.employee_id', 'e.id')
                        ->where('st.year', $year)
                        ->where('st.module_slug', 'field-leadership')
                        ->whereNull('st.deleted_at');
                });
            });
        }

        $employees = $query->orderBy('e.name', 'asc')->get();
        $employeeIds = $employees->pluck('id')->all();

        // Aktivitas Field Leadership, dipisah dua sudut pandang (lihat SapFlCounter):
        //   dibuat  → dokumen yang dia buat sendiri
        //   anggota → dokumen orang lain yang dia ikuti sebagai anggota tim
        // `dibuat + anggota` = partisipasi, dasar kolom Aktual.
        $flCreated = SapFlCounter::createdByEmployee($employeeIds, $year, $startDate, $endDate);
        $flMember  = SapFlCounter::asMember($employeeIds, $year, $startDate, $endDate);
        $flMonthly = SapFlCounter::perEmployeeMonthly($employeeIds, $year, $startDate, $endDate);

        // Statistik JSA dari modul DocumentSystem (hanya dokumen sah).
        // Aturan status/obsolete dipusatkan di SapJsaCounter agar matrix, KPI,
        // dan export tidak bisa berbeda.
        $jsaCounts  = SapJsaCounter::perEmployee($employeeIds, $year, $startDate, $endDate);
        $jsaMonthly = SapJsaCounter::perEmployeeMonthly($employeeIds, $year, $startDate, $endDate);

        // Realisasi OSPEK (input manual atau dari modul OSPEK).
        $ospekActuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'ospek')
            ->whereNull('deleted_at')
            ->get()
            ->keyBy('employee_id');

        // Realisasi modul program K3 lainnya (SMI, Inspeksi Tempat Kerja, Evaluasi PJP, dll)
        $otherActuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->whereNotIn('module_slug', ['field-leadership', 'jsa', 'ospek'])
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('employee_id');

        $actuals = DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->get()
            ->keyBy('employee_id');

        $targets = DB::table('sap_monthly_target')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->get()
            ->keyBy('employee_id');

        // Target dihitung lewat SapTargetCalculator dalam satu batch (bukan
        // query per baris). Prioritas: manual > grade-formula > fallback.
        // Saat feature flag mati, kalkulator mengembalikan fallback untuk semua,
        // tetapi blok di bawah tetap memakai baris sap_monthly_target lebih dulu
        // sehingga perilaku lama tidak berubah.
        $computedTargets = SapTargetCalculator::forEmployees($employeeIds, $year);

        // Breakdown mingguan & bulanan per program K3 untuk tampilan collapse matriks
        $weeklyPrograms = SapWeeklyCounter::forEmployees($employeeIds, $year, $startDate, $endDate);

        // Total kehadiran untuk tooltip di UI — satu query.
        $attendanceTotals = Schema::hasTable('sap_monthly')
            ? DB::table('sap_monthly')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'field-leadership')
                ->whereNull('deleted_at')
                ->pluck('total', 'employee_id')
            : collect();

        $months = [
            'january', 'february', 'march', 'april', 'may', 'june',
            'july', 'august', 'september', 'october', 'november', 'december'
        ];

        $items = [];
        foreach ($employees as $emp) {
            $tRow = $targets->get($emp->id);
            $aRow = $actuals->get($emp->id);

            $created = $flCreated->get($emp->id);
            $member  = $flMember->get($emp->id);

            $empPto = (int) ($created->pto ?? 0);
            $empTtt = (int) ($created->ttt ?? 0);
            $empHr  = (int) ($created->hr ?? 0);

            $empPtoMember = (int) ($member->pto ?? 0);
            $empTttMember = (int) ($member->ttt ?? 0);
            $empHrMember  = (int) ($member->hr ?? 0);

            $empJsa = (int) ($jsaCounts->get($emp->id) ?? 0);
            $oRow   = $ospekActuals->get($emp->id);
            $ospekMonths = $oRow ? (array) $oRow : [];
            $empOspek = (int) ($oRow?->total ?? 0);
            if ($isYtd && !empty($activeMonths)) {
                $empOspek = 0;
                foreach ($activeMonths as $am) {
                    $empOspek += (int) ($ospekMonths[$am] ?? 0);
                }
            }

            // Realisasi program K3 lainnya (SMI, Inspeksi Tempat Kerja, Evaluasi PJP, dll)
            $otherRows = $otherActuals->get($emp->id) ?? collect();
            $empOtherTotal = 0;
            $otherMonthlySum = array_fill_keys($months, 0);
            foreach ($otherRows as $orow) {
                $orowArr = (array) $orow;
                if ($isYtd && !empty($activeMonths)) {
                    foreach ($activeMonths as $am) {
                        $empOtherTotal += (int) ($orowArr[$am] ?? 0);
                    }
                } else {
                    $empOtherTotal += (int) ($orow->total ?? 0);
                }
                foreach ($months as $m) {
                    $otherMonthlySum[$m] += (int) ($orowArr[$m] ?? 0);
                }
            }

            // Partisipasi = dibuat + anggota. Inilah dasar kolom Aktual, supaya
            // angka di kolom-kolom bisa dijumlahkan dan hasilnya cocok.
            $flParticipation = $empPto + $empTtt + $empHr
                + $empPtoMember + $empTttMember + $empHrMember;

            // Aktual = partisipasi FL + JSA + OSPEK, dihitung langsung dari sumber
            // (sama seperti sel bulanan) agar jumlah 12 bulan = Aktual.
            // sap_monthly_actual hanya cadangan untuk data historis.
            $flTotal = $flParticipation > 0
                ? $flParticipation
                : ($aRow ? (int) $aRow->total : 0);

            $actTotals = [
                'total'       => $flTotal + $empJsa + $empOspek + $empOtherTotal,
                'fl_total'    => $flTotal,
                'jsa_total'   => $empJsa,
                'ospek_total' => $empOspek,
                'other_total' => $empOtherTotal,
            ];
            $empActualTotal = $actTotals['total'];

            // Target: pakai hasil kalkulator bila ada. Bila kalkulator hanya
            // menghasilkan fallback sementara admin sudah menyet target manual,
            // baris sap_monthly_target tetap diutamakan agar tidak ada angka
            // yang berubah diam-diam saat fitur diaktifkan.
            $calc = $computedTargets[$emp->id] ?? null;

            if ($calc !== null && $calc['source'] !== 'fallback') {
                $empTarget = ['total' => $calc['total']] + $calc['monthly'];
                $targetSource = $calc['source'];
            } elseif ($tRow) {
                $empTarget = [
                    'total' => (int) $tRow->total,
                ];
                foreach ($months as $m) {
                    $empTarget[$m] = (int) ($tRow->{$m} ?? 0);
                }
                $targetSource = 'manual';
            } else {
                // Tidak ada dasar hitung apa pun: tidak ada pemetaan grade,
                // tidak ada kehadiran, tidak ada target manual. Dulu di sini
                // ditempel angka default sehingga semua orang "punya target"
                // yang sebenarnya tidak pernah ditetapkan. Sekarang dikosongkan
                // supaya capaian juga tidak dihitung dari angka karangan.
                $empTarget = ['total' => null];
                foreach ($months as $m) {
                    $empTarget[$m] = null;
                }
                $targetSource = 'none';
            }

            // Sel bulanan = partisipasi FL + JSA sah + OSPEK pada bulan tersebut.
            // Sebelumnya sel hanya memuat FL dari sap_monthly_actual, sehingga
            // jumlah 12 sel selalu lebih kecil dari Aktual (selisihnya = JSA + OSPEK).
            $flMonths  = $flMonthly->get($emp->id) ?? array_fill_keys($months, 0);
            $jsaMonths = $jsaMonthly->get($emp->id) ?? array_fill_keys($months, 0);

            $empActual = [
                'total'       => $actTotals['total'],
                'fl_total'    => $actTotals['fl_total'],
                'jsa_total'   => $actTotals['jsa_total'],
                'ospek_total' => $actTotals['ospek_total'],
            ];
            foreach ($months as $m) {
                $empActual[$m] = (int) ($flMonths[$m] ?? 0) + (int) ($jsaMonths[$m] ?? 0) + (int) ($ospekMonths[$m] ?? 0) + (int) ($otherMonthlySum[$m] ?? 0);
            }

            // Target yang dipakai untuk mengukur capaian:
            // Jika filter mingguan (YTD cut-off) aktif, target adalah jumlah bulan aktif
            $targetForAch = $empTarget['total'];
            if ($isYtd && $empTarget['total'] !== null) {
                $ytdTargetSum = 0;
                foreach ($activeMonths as $am) {
                    $ytdTargetSum += (int) ($empTarget[$am] ?? 0);
                }
                $targetForAch = $ytdTargetSum;
                $empTarget['ytd_total'] = $ytdTargetSum;
            }

            // Capaian hanya bermakna bila ada target. Tanpa target → null,
            // bukan 0%, karena 0% berarti "gagal" sedangkan di sini artinya
            // "belum diukur".
            $hasTarget = $targetForAch !== null && $targetForAch > 0;
            $achPercent = $hasTarget
                ? round(($empActualTotal / $targetForAch) * 100, 1)
                : null;

            $items[] = [
                'name'            => $emp->name,
                'employee_number' => $emp->number ?: $emp->id_number,
                'position'        => $emp->position ?? '-',
                'grade'           => $emp->grade ?? '-',
                'department_name' => $emp->department_name ?? '-',
                'target'          => $empTarget,
                'target_source'   => $targetSource,
                'attendance'      => [
                    'total' => (int) ($attendanceTotals[$emp->id] ?? 0),
                ],
                'actual'          => $empActual,
                // Satu angka per kolom = TOTAL aktivitas (dibuat sendiri +
                // sebagai anggota tim). Ini yang cocok dengan Aktual, sehingga
                // PTO + TTT + HR + JSA + OSPEK = Aktual dan bisa dijumlahkan langsung.
                'pto'             => $empPto + $empPtoMember,
                'ttt'             => $empTtt + $empTttMember,
                'hr'              => $empHr + $empHrMember,
                // Rincian asal angka, dipakai Excel dan tooltip.
                'pto_created'     => $empPto,
                'ttt_created'     => $empTtt,
                'hr_created'      => $empHr,
                'pto_member'      => $empPtoMember,
                'ttt_member'      => $empTttMember,
                'hr_member'       => $empHrMember,
                'jsa'             => $empJsa,
                'ospek'           => $empOspek,
                'achievement'     => $achPercent,
                'programs'        => $weeklyPrograms[$emp->id] ?? [],
            ];
        }

        $fileName = 'SAP_Field_Leadership_' . $year . ($isYtd ? '_YTD' : '') . '_' . date('Ymd_His') . '.xlsx';
        return Excel::download(new FieldLeadershipSapExport($items, $year, $isYtd, $activeMonths), $fileName);
    }

    /**
     * Download template Excel untuk impor target SAP.
     */
    public function downloadTemplate(Request $request)
    {
        $year = (int) ($request->input('year') ?: date('Y'));
        $rawDept = $request->input('department_ids') ?? $request->input('department_id');
        $departmentIds = [];
        if (is_array($rawDept)) {
            $departmentIds = array_values(array_filter($rawDept));
        } elseif (is_string($rawDept) && trim($rawDept) !== '') {
            $departmentIds = array_values(array_filter(explode(',', $rawDept)));
        }

        $param = DB::table('field_leadership_parameters')->first();
        $defaultAnnualTarget = (int) ($param->annual_target ?? 100);

        $query = DB::table('employees as e')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->select(
                'e.id',
                'e.name',
                'e.number',
                'e.id_number',
                'd.name as department_name'
            );

        if (\Illuminate\Support\Facades\Schema::hasColumn('employees', 'resign_date')) {
            $query->where(function ($q) {
                $q->whereNull('e.resign_date')
                  ->orWhere('e.resign_date', '>', now()->toDateString());
            });
        }

        // Terapkan cakupan departemen (Hanya system_admin yang bisa lihat semua)
        $this->flApplySapDepartmentScope($query, $departmentIds, 'e.department_id');

        $employees = $query->orderBy('e.name', 'asc')->get();
        $employeeIds = $employees->pluck('id')->all();

        // Ambil target hasil kalkulasi setup SAP & pemetaan grade masing-masing personil
        $computedTargets = SapTargetCalculator::forEmployees($employeeIds, $year);

        $fileName = 'Template_Target_SAP_' . $year . '.xlsx';
        return Excel::download(new FieldLeadershipSapTemplateExport($employees, $computedTargets, $year), $fileName);
    }

    /**
     * Import target tahunan/bulanan personil dari Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,xls,csv|max:10240',
            'year' => 'required|integer',
        ]);

        $year = (int) $request->input('year');
        $import = new FieldLeadershipSapTargetImport($year);

        try {
            Excel::import($import, $request->file('file'));

            return ResponseFormatter::success([
                'success_count' => $import->successCount,
                'failed_count'  => $import->failedCount,
                'errors'        => array_slice($import->errors, 0, 10), // Batasi max 10 pesan pertama
            ], "Berhasil mengimpor {$import->successCount} target personil.");
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Gagal memproses file: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update/Upsert target tahunan per karyawan untuk Field Leadership.
     */
    public function updateTarget(Request $request)
    {
        $validated = $request->validate([
            'employee_id'   => 'required|uuid',
            'year'          => 'required|integer',
            'annual_target' => 'required|integer|min:0',
            'monthly'       => 'nullable|array',
        ]);

        $employee = DB::table('employees')->where('id', $validated['employee_id'])->first();
        if (!$employee) {
            return ResponseFormatter::error('Employee not found', 404);
        }

        $months = [
            'january', 'february', 'march', 'april', 'may', 'june',
            'july', 'august', 'september', 'october', 'november', 'december'
        ];

        $data = [
            'user_id'     => $employee->user_id ?? null,
            'module_name' => 'Field Leadership',
            'total'       => $validated['annual_target'],
            'updated_at'  => now(),
        ];

        if (!empty($validated['monthly'])) {
            foreach ($months as $m) {
                $data[$m] = (int) ($validated['monthly'][$m] ?? 0);
            }
        } else {
            $perMonth = (int) floor($validated['annual_target'] / 12);
            $rem = $validated['annual_target'] % 12;
            foreach ($months as $idx => $m) {
                $data[$m] = $perMonth + ($idx < $rem ? 1 : 0);
            }
        }

        $existing = DB::table('sap_monthly_target')
            ->where('employee_id', $validated['employee_id'])
            ->where('year', $validated['year'])
            ->where('module_slug', 'field-leadership')
            ->first();

        if ($existing) {
            DB::table('sap_monthly_target')->where('id', $existing->id)->update($data);
        } else {
            $data['id']          = (string) Str::uuid();
            $data['employee_id'] = $validated['employee_id'];
            $data['module_slug'] = 'field-leadership';
            $data['year']        = $validated['year'];
            $data['created_at']  = now();
            DB::table('sap_monthly_target')->insert($data);
        }

        return ResponseFormatter::success(null, 'Target updated successfully');
    }

    /**
     * Sinkronkan ulang seluruh observasi FL ke tabel SAP.
     */
    public function recalculate(Request $request)
    {
        $year = $request->input('year');
        $year = ($year === null || $year === '') ? null : (int) $year;

        $count = \Modules\FieldLeadership\App\Services\SapSyncService::recalculateAll($year);

        return ResponseFormatter::success([
            'synced_count' => $count,
            'year'         => $year,
        ], "Berhasil mensinkronkan {$count} data observasi ke SAP.");
    }

    /**
     * Total aktual untuk kartu ringkasan KPI.
     *
     * Dihitung dengan cara yang sama seperti baris tabel: partisipasi unik per
     * karyawan (dibuat sendiri ATAU sebagai anggota tim — satu dokumen hanya
     * dihitung sekali), lalu ditambah dokumen JSA dan realisasi OSPEK.
     *
     * Sebelumnya helper ini menulis ulang query yang sama dengan matrix()
     * secara terpisah, sehingga bisa berbeda hasilnya. Sekarang keduanya
     * memakai SapFlCounter.
     */
    private function sumActualTotal($filteredEmpIds, int $year, int $sumActualJsa, int $sumActualOspek = 0, int $sumActualOther = 0, ?string $startDate = null, ?string $endDate = null): int
    {
        $employeeIds = collect($filteredEmpIds)->filter()->values()->all();

        if (empty($employeeIds)) {
            return 0;
        }

        $flTotal = SapFlCounter::totalParticipation($employeeIds, $year, $startDate, $endDate);

        if ($flTotal > 0) {
            return $flTotal + $sumActualJsa + $sumActualOspek + $sumActualOther;
        }

        // Cadangan: data historis yang hanya ada di sap_monthly_actual.
        $historicalFl = (int) DB::table('sap_monthly_actual')
            ->whereIn('employee_id', $employeeIds)
            ->where('year', $year)
            ->where('module_slug', 'field-leadership')
            ->sum('total');

        return $historicalFl + $sumActualJsa + $sumActualOspek + $sumActualOther;
    }

    /**
     * Total aktual untuk karyawan yang benar-benar punya target.
     *
     * Dipakai KPI capaian keseluruhan. Pembilang dan penyebut harus memakai
     * cakupan yang sama: kalau target hanya dihitung untuk karyawan bertarget
     * tetapi aktual menjumlah semua orang, capaian bisa melebihi 100% secara
     * palsu (pernah terjadi: 575%).
     */
    private function sumActualTotalForEmployees(array $employeeIds, int $year, ?string $startDate = null, ?string $endDate = null, ?array $activeMonths = []): int
    {
        $employeeIds = array_values(array_filter($employeeIds));
        $activeMonths = $activeMonths ?? [];

        if (empty($employeeIds)) {
            return 0;
        }

        $sumJsa = SapJsaCounter::total($employeeIds, $year, $startDate, $endDate);
        if (!empty($activeMonths) && ($startDate || $endDate)) {
            $sumOspek = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'ospek')
                ->whereNull('deleted_at')
                ->sum(DB::raw(implode(' + ', $activeMonths)));

            $sumOther = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->whereNotIn('module_slug', ['field-leadership', 'jsa', 'ospek'])
                ->whereNull('deleted_at')
                ->sum(DB::raw(implode(' + ', $activeMonths)));
        } else {
            $sumOspek = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->where('module_slug', 'ospek')
                ->whereNull('deleted_at')
                ->sum('total');

            $sumOther = (int) DB::table('sap_monthly_actual')
                ->whereIn('employee_id', $employeeIds)
                ->where('year', $year)
                ->whereNotIn('module_slug', ['field-leadership', 'jsa', 'ospek'])
                ->whereNull('deleted_at')
                ->sum('total');
        }

        return $this->sumActualTotal($employeeIds, $year, $sumJsa, $sumOspek, $sumOther, $startDate, $endDate);
    }
}
