<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FieldLeadershipStatsController extends Controller
{
    /**
     * GET /api/dashboard/field-leadership/stats
     *
     * Query params (semua opsional):
     *   - years     : comma-separated years, e.g. "2024"
     *   - months    : comma-separated months 1-12, e.g. "1,2,3"
     *   - companies : comma-separated company UUIDs
     */
    public function index(Request $request)
    {
        // Cek apakah tabel field_leaderships ada (modul mungkin belum di-migrate)
        if (!$this->tableExists('field_leaderships')) {
            return ResponseFormatter::success(
                $this->emptyStats(),
                'Field Leadership stats retrieved (no data)'
            );
        }

        $now = Carbon::now();

        // ── Parse filter params ───────────────────────────────────────────────
        $years = $request->filled('years')
            ? array_filter(array_map('intval', explode(',', $request->query('years'))))
            : [$now->year];

        $months = $request->filled('months')
            ? array_filter(array_map('intval', explode(',', $request->query('months'))))
            : [];

        $companyIds = $request->filled('companies')
            ? array_filter(explode(',', $request->query('companies')))
            : [];

        $primaryYear = $years[0];

        // ── Base query helper ─────────────────────────────────────────────────
        $base = fn () => $this->baseQuery($years, $months, $companyIds);

        // ── YTD: target SAP (fallback ke Limit Parameter jika modul SAP belum aktif) ──
        $targetSap = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('sap_monthly')) {
            $monthCols = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];
            $targetSap = (int) DB::table('sap_monthly')->where('year', $primaryYear)->sum(DB::raw(implode(' + ', $monthCols)));
        }

        // Fallback target dari Limit Parameter (Master Library) bila SAP belum aktif
        if ($targetSap <= 0 && \Illuminate\Support\Facades\Schema::hasTable('field_leadership_parameters')) {
            $configuredTarget = DB::table('field_leadership_parameters')->value('annual_target');
            if ($configuredTarget && $configuredTarget > 0) {
                $targetSap = (int) $configuredTarget;
            }
        }

        $ytdTarget = $targetSap > 0 ? $targetSap : (clone $base())->count();
        $ytdActual = (clone $base())->where('status', 'Closed')->count();

        // ── Bar chart by month (Actual Closed per bulan, tahun utama) ─────────
        $monthlyCounts = (clone $base())
            ->where('status', 'Closed')
            ->whereYear(DB::raw('COALESCE(date, created_at)'), $primaryYear)
            ->selectRaw('MONTH(COALESCE(date, created_at)) as month_num, COUNT(*) as total')
            ->groupBy('month_num')
            ->pluck('total', 'month_num')
            ->all();

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $barChartByMonth = [];
        foreach ($monthNames as $i => $name) {
            $m = $i + 1;
            $barChartByMonth[$name] = [
                'month'  => $m,
                'actual' => $monthlyCounts[$m] ?? 0,
            ];
        }

        // ── Counts by category ────────────────────────────────────────────────
        $ptoCount = (clone $base())->where('type', 'Planned Task Observation')->count();
        $tttCount = (clone $base())->where('type', 'Take Time Talk')->count();
        $hrCount  = (clone $base())->where('type', 'Hazard Report')->count();

        $categoryTypes = [
            'Planned Task Observation',
            'Take Time Talk',
            'Hazard Report',
        ];

        $categoryCounts = [
            'Planned Task Observation' => $ptoCount,
            'Take Time Talk'           => $tttCount,
            'Hazard Report'            => $hrCount,
        ];

        $totalCategoryCount = array_sum($categoryCounts) ?: 1;
        $barChartByCategory = array_map(function ($type) use ($categoryCounts, $totalCategoryCount) {
            $count = $categoryCounts[$type] ?? 0;
            return [
                'name'  => $type,
                'count' => $count,
                'value' => round(($count / $totalCategoryCount) * 100),
            ];
        }, $categoryTypes);

        // ── Activity Distribution (PTO, TTT, HR) ──────────────────────────────
        $activityDistTotal = $ptoCount + $tttCount + $hrCount;
        $activityDistribution = [
            'total' => $activityDistTotal,
            'items' => [
                [
                    'code'  => 'PTO',
                    'name'  => 'Planned Task Observation',
                    'count' => $ptoCount,
                    'pct'   => $activityDistTotal > 0 ? round(($ptoCount / $activityDistTotal) * 100, 1) : 0,
                    'color' => '#2563eb',
                ],
                [
                    'code'  => 'TTT',
                    'name'  => 'Take Time Talk',
                    'count' => $tttCount,
                    'pct'   => $activityDistTotal > 0 ? round(($tttCount / $activityDistTotal) * 100, 1) : 0,
                    'color' => '#f59e0b',
                ],
                [
                    'code'  => 'HR',
                    'name'  => 'Hazard Report',
                    'count' => $hrCount,
                    'pct'   => $activityDistTotal > 0 ? round(($hrCount / $activityDistTotal) * 100, 1) : 0,
                    'color' => '#10b981',
                ],
            ],
        ];

        // ── Trending Aktifitas Bulanan (Jan - Des) ────────────────────────────
        $trendYear = $primaryYear;
        $trendLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $monthlyActCounts = DB::table('field_leaderships')
            ->whereYear(DB::raw('COALESCE(date, created_at)'), $trendYear)
            ->when(!empty($companyIds), fn($q) => $q->whereIn('company_id', $companyIds))
            ->selectRaw('MONTH(COALESCE(date, created_at)) as m, COUNT(*) as total')
            ->groupBy('m')
            ->pluck('total', 'm')
            ->all();

        $monthlyKtaCounts = DB::table('field_leadership_risks as r')
            ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
            ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
            ->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $trendYear)
            ->when(!empty($companyIds), fn($q) => $q->whereIn('fl.company_id', $companyIds))
            ->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))
            ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', ''])
            ->selectRaw('MONTH(COALESCE(fl.date, fl.created_at)) as m, COUNT(*) as total')
            ->groupBy('m')
            ->pluck('total', 'm')
            ->all();

        $monthlyTtaCounts = DB::table('field_leadership_risks as r')
            ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
            ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id')
            ->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $trendYear)
            ->when(!empty($companyIds), fn($q) => $q->whereIn('fl.company_id', $companyIds))
            ->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))
            ->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', ''])
            ->selectRaw('MONTH(COALESCE(fl.date, fl.created_at)) as m, COUNT(*) as total')
            ->groupBy('m')
            ->pluck('total', 'm')
            ->all();

        $trendActivities = [];
        $trendKta = [];
        $trendTta = [];
        for ($m = 1; $m <= 12; $m++) {
            $trendActivities[] = (int) ($monthlyActCounts[$m] ?? 0);
            $trendKta[]        = (int) ($monthlyKtaCounts[$m] ?? 0);
            $trendTta[]        = (int) ($monthlyTtaCounts[$m] ?? 0);
        }

        $monthlyTrend = [
            'labels'     => $trendLabels,
            'activities' => $trendActivities,
            'kta'        => $trendKta,
            'tta'        => $trendTta,
        ];

        // ── Tindak Lanjut Temuan & Risiko (KTA/TTA) ───────────────────────────
        $riskQuery = DB::table('field_leadership_risks as r')
            ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
            ->leftJoin('field_leadership_kta_and_ttas as k', 'r.type_id', '=', 'k.id');

        if (count($years) === 1) {
            $riskQuery->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $years[0]);
        } else {
            $riskQuery->where(function ($q) use ($years) {
                foreach ($years as $y) {
                    $q->orWhereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $y);
                }
            });
        }
        if (!empty($months)) {
            $riskQuery->whereIn(DB::raw('MONTH(COALESCE(fl.date, fl.created_at))'), $months);
        }
        if (!empty($companyIds)) {
            $riskQuery->whereIn('fl.company_id', $companyIds);
        }

        // Temuan KTA & TTA (mengecualikan 'Not Applicable')
        $findingsBase = (clone $riskQuery)->whereNotIn(DB::raw("COALESCE(k.name, '')"), ['Not Applicable', 'N/A', '']);

        $ktaCount = (clone $findingsBase)->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))->count();
        $ttaCount = (clone $findingsBase)->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))->count();

        $closedFindings = (clone $findingsBase)->where('r.status', 'Closed')->count();
        $overdueFindings = (clone $findingsBase)->where(function ($q) {
            $q->where('r.status', 'Overdue')
              ->orWhere(fn($sq) => $sq->where('r.status', 'Open')->where('r.due_date', '<', now()->toDateString()));
        })->count();
        $openFindings = max(0, (clone $findingsBase)->where('r.status', 'Open')->count() - $overdueFindings);
        $findingsTotal = $closedFindings + $openFindings + $overdueFindings;

        $findingsStatus = [
            'total'           => $findingsTotal,
            'closed'          => $closedFindings,
            'open'            => $openFindings,
            'overdue'         => $overdueFindings,
            'completion_rate' => $findingsTotal > 0 ? round(($closedFindings / $findingsTotal) * 100, 1) : 0,
            'items'           => [
                [
                    'label' => 'Closed',
                    'desc'  => 'Temuan Selesai',
                    'count' => $closedFindings,
                    'pct'   => $findingsTotal > 0 ? round(($closedFindings / $findingsTotal) * 100, 1) : 0,
                    'color' => '#10b981',
                ],
                [
                    'label' => 'Open',
                    'desc'  => 'Sedang Ditindaklanjuti',
                    'count' => $openFindings,
                    'pct'   => $findingsTotal > 0 ? round(($openFindings / $findingsTotal) * 100, 1) : 0,
                    'color' => '#2563eb',
                ],
                [
                    'label' => 'Overdue',
                    'desc'  => 'Lewat Jatuh Tempo',
                    'count' => $overdueFindings,
                    'pct'   => $findingsTotal > 0 ? round(($overdueFindings / $findingsTotal) * 100, 1) : 0,
                    'color' => '#ef4444',
                ],
            ],
        ];

        // ── Top 10 Jenis KTA ──────────────────────────────────────────────────
        $topKta = (clone $findingsBase)
            ->where(fn($q) => $q->where('k.type', 'KTA')->orWhere('k.type', 'Kondisi Tidak Aman'))
            ->select(
                DB::raw("COALESCE(k.code, '') as code"),
                DB::raw("COALESCE(k.name, 'Lainnya') as name"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw("COALESCE(k.code, '')"), DB::raw("COALESCE(k.name, 'Lainnya')"))
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'code'  => $r->code,
                'name'  => $r->name,
                'total' => (int) $r->total,
            ])
            ->values();

        // ── Top 10 Jenis TTA ──────────────────────────────────────────────────
        $topTta = (clone $findingsBase)
            ->where(fn($q) => $q->where('k.type', 'TTA')->orWhere('k.type', 'Tindakan Tidak Aman'))
            ->select(
                DB::raw("COALESCE(k.code, '') as code"),
                DB::raw("COALESCE(k.name, 'Lainnya') as name"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy(DB::raw("COALESCE(k.code, '')"), DB::raw("COALESCE(k.name, 'Lainnya')"))
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'code'  => $r->code,
                'name'  => $r->name,
                'total' => (int) $r->total,
            ])
            ->values();

        // ── Tingkat Risiko Temuan (Top Risk - L, M, H, C) ────────────────────
        $riskLevelsQuery = DB::table('field_leadership_risks as r')
            ->join('field_leaderships as fl', 'r.fl_id', '=', 'fl.id')
            ->join('field_leadership_potency_and_consequnces as p', 'r.potency_id', '=', 'p.id')
            ->where('p.code', '!=', 'N/A')
            ->whereNotIn('p.name', ['Not Applicable', 'N/A']);

        if (count($years) === 1) {
            $riskLevelsQuery->whereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $years[0]);
        } else {
            $riskLevelsQuery->where(function ($q) use ($years) {
                foreach ($years as $y) {
                    $q->orWhereYear(DB::raw('COALESCE(fl.date, fl.created_at)'), $y);
                }
            });
        }
        if (!empty($months)) {
            $riskLevelsQuery->whereIn(DB::raw('MONTH(COALESCE(fl.date, fl.created_at))'), $months);
        }
        if (!empty($companyIds)) {
            $riskLevelsQuery->whereIn('fl.company_id', $companyIds);
        }

        $riskLevelsCounts = $riskLevelsQuery
            ->select(
                'p.code',
                'p.name',
                DB::raw("SUM(CASE WHEN fl.type = 'Planned Task Observation' THEN 1 ELSE 0 END) as pto"),
                DB::raw("SUM(CASE WHEN fl.type = 'Take Time Talk' THEN 1 ELSE 0 END) as ttt"),
                DB::raw("SUM(CASE WHEN fl.type = 'Hazard Report' THEN 1 ELSE 0 END) as hr"),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('p.code', 'p.name')
            ->get()
            ->keyBy('code');

        $standardRiskLevels = [
            ['code' => 'L', 'name' => 'Risiko Rendah',   'color' => '#10b981'],
            ['code' => 'M', 'name' => 'Risiko Menengah', 'color' => '#f59e0b'],
            ['code' => 'H', 'name' => 'Risiko Tinggi',   'color' => '#f97316'],
            ['code' => 'C', 'name' => 'Risiko Kritis',   'color' => '#ef4444'],
        ];

        $riskLevels = collect($standardRiskLevels)->map(function ($lvl) use ($riskLevelsCounts) {
            $found = $riskLevelsCounts->get($lvl['code']);
            return [
                'code'  => $lvl['code'],
                'name'  => $lvl['name'],
                'total' => $found ? (int) $found->total : 0,
                'pto'   => $found ? (int) $found->pto : 0,
                'ttt'   => $found ? (int) $found->ttt : 0,
                'hr'    => $found ? (int) $found->hr : 0,
                'color' => $lvl['color'],
            ];
        })->values();

        // ── Donut charts ──────────────────────────────────────────────────────
        $targetPercent = $ytdTarget > 0 ? round(($ytdActual / $ytdTarget) * 100) : 0;
        $donutChartByTarget = [
            'target' => $ytdTarget,
            'actual' => $ytdActual,
        ];
        $donutChartByActual = [
            'target' => [
                'complete' => $targetPercent,
                'ongoing'  => 100 - $targetPercent,
            ],
            'actual' => [
                'complete' => 100 - $targetPercent,
                'ongoing'  => $targetPercent,
            ],
        ];

        // ── Monthly comparison ────────────────────────────────────────────────
        $thisMonth     = !empty($months) ? $months[0] : $now->month;
        $thisMonthYear = $primaryYear;
        $lastMonthDt   = Carbon::create($thisMonthYear, $thisMonth, 1)->subMonth();
        $lastMonth     = $lastMonthDt->month;
        $lastMonthYr   = $lastMonthDt->year;

        $thisMonthDone   = $this->countClosedInMonth($thisMonth,  $thisMonthYear, $companyIds);
        $thisMonthTarget = $this->countInMonth($thisMonth,        $thisMonthYear, $companyIds);
        $thisMonthPct    = $thisMonthTarget > 0 ? round(($thisMonthDone / $thisMonthTarget) * 100) : 0;

        $pastMonthDone   = $this->countClosedInMonth($lastMonth,  $lastMonthYr, $companyIds);
        $pastMonthTarget = $this->countInMonth($lastMonth,        $lastMonthYr, $companyIds);
        $pastMonthPct    = $pastMonthTarget > 0 ? round(($pastMonthDone / $pastMonthTarget) * 100) : 0;

        // ── Yearly comparison ─────────────────────────────────────────────────
        $thisYear = $primaryYear;
        $lastYear = $primaryYear - 1;

        $thisYearDone   = $this->countClosedInYear($thisYear, $companyIds);
        $thisYearTarget = $this->countInYear($thisYear,       $companyIds);
        $thisYearPct    = $thisYearTarget > 0 ? round(($thisYearDone / $thisYearTarget) * 100) : 0;

        $pastYearDone   = $this->countClosedInYear($lastYear, $companyIds);
        $pastYearTarget = $this->countInYear($lastYear,       $companyIds);
        $pastYearPct    = $pastYearTarget > 0 ? round(($pastYearDone / $pastYearTarget) * 100) : 0;

        return ResponseFormatter::success([
            'ytd'                   => $donutChartByTarget,
            'barChartByMonth'       => $barChartByMonth,
            'barChartByCategory'    => $barChartByCategory,
            'donutChartByTarget'    => $donutChartByTarget,
            'donutChartByActual'    => $donutChartByActual,
            'summary_all'           => $ytdTarget,
            'summary_monthly'       => [
                'this_month_done'    => $thisMonthDone,
                'this_month_target'  => $thisMonthTarget,
                'this_month_percent' => $thisMonthPct,
                'this_month_mark'    => $thisMonthDone >= $pastMonthDone ? 'up' : 'down',
                'past_month_done'    => $pastMonthDone,
                'past_month_target'  => $pastMonthTarget,
                'past_month_percent' => $pastMonthPct,
                'past_month_mark'    => $pastMonthDone >= $thisMonthDone ? 'up' : 'down',
            ],
            'summary_yearly'        => [
                'this_year_done'    => $thisYearDone,
                'this_year_target'  => $thisYearTarget,
                'this_year_percent' => $thisYearPct,
                'this_year_mark'    => $thisYearDone >= $pastYearDone ? 'up' : 'down',
                'past_year_done'    => $pastYearDone,
                'past_year_target'  => $pastYearTarget,
                'past_year_percent' => $pastYearPct,
                'past_year_mark'    => $pastYearDone >= $thisYearDone ? 'up' : 'down',
            ],
            // Trending Aktifitas
            'monthly_trend'         => $monthlyTrend,
            // Tindak Lanjut Temuan
            'findings_status'       => $findingsStatus,
            // Distribusi Program
            'activity_distribution' => $activityDistribution,
            // Top KTA, TTA & Tingkat Risiko
            'top_kta'               => $topKta,
            'top_tta'               => $topTta,
            'risk_levels'           => $riskLevels,
            'kpi'                   => [
                'total_activities' => (clone $base())->count(),
                'pto'              => $ptoCount,
                'ttt'              => $tttCount,
                'hr'               => $hrCount,
                'kta'              => $ktaCount,
                'tta'              => $ttaCount,
                'total_findings'   => $findingsTotal,
                'completion_rate'  => $findingsStatus['completion_rate'],
            ],
        ], 'Field Leadership stats retrieved successfully');
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function tableExists(string $table): bool
    {
        try {
            return DB::getSchemaBuilder()->hasTable($table);
        } catch (\Exception $e) {
            return false;
        }
    }

    private function baseQuery(array $years, array $months, array $companyIds)
    {
        $query = DB::table('field_leaderships');
        $dateExpr = DB::raw('COALESCE(date, created_at)');

        if (count($years) === 1) {
            $query->whereYear($dateExpr, $years[0]);
        } else {
            $query->where(function ($q) use ($years, $dateExpr) {
                foreach ($years as $y) {
                    $q->orWhereYear($dateExpr, $y);
                }
            });
        }

        if (!empty($months)) {
            $query->whereIn(DB::raw('MONTH(COALESCE(date, created_at))'), $months);
        }

        if (!empty($companyIds)) {
            $query->whereIn('company_id', $companyIds);
        }

        return $query;
    }

    private function countClosedInMonth(int $month, int $year, array $companyIds): int
    {
        $q = DB::table('field_leaderships')
            ->where('status', 'Closed')
            ->whereMonth(DB::raw('COALESCE(date, created_at)'), $month)
            ->whereYear(DB::raw('COALESCE(date, created_at)'), $year);
        if (!empty($companyIds)) {
            $q->whereIn('company_id', $companyIds);
        }
        return $q->count();
    }

    private function countInMonth(int $month, int $year, array $companyIds): int
    {
        $q = DB::table('field_leaderships')
            ->whereMonth(DB::raw('COALESCE(date, created_at)'), $month)
            ->whereYear(DB::raw('COALESCE(date, created_at)'), $year);
        if (!empty($companyIds)) {
            $q->whereIn('company_id', $companyIds);
        }
        return $q->count();
    }

    private function countClosedInYear(int $year, array $companyIds): int
    {
        $q = DB::table('field_leaderships')
            ->where('status', 'Closed')
            ->whereYear(DB::raw('COALESCE(date, created_at)'), $year);
        if (!empty($companyIds)) {
            $q->whereIn('company_id', $companyIds);
        }
        return $q->count();
    }

    private function countInYear(int $year, array $companyIds): int
    {
        $q = DB::table('field_leaderships')->whereYear(DB::raw('COALESCE(date, created_at)'), $year);
        if (!empty($companyIds)) {
            $q->whereIn('company_id', $companyIds);
        }
        return $q->count();
    }

    private function emptyStats(): array
    {
        $months   = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $emptyBar = [];
        foreach ($months as $i => $name) {
            $emptyBar[$name] = ['month' => $i + 1, 'actual' => 0];
        }
        $trendLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return [
            'ytd'                => ['target' => 0, 'actual' => 0],
            'barChartByMonth'    => $emptyBar,
            'barChartByCategory' => [
                ['name' => 'Planned Task Observation', 'count' => 0, 'value' => 0],
                ['name' => 'Take Time Talk',            'count' => 0, 'value' => 0],
                ['name' => 'Hazard Report',             'count' => 0, 'value' => 0],
            ],
            'donutChartByTarget' => ['target' => 0, 'actual' => 0],
            'donutChartByActual' => [
                'target' => ['complete' => 0, 'ongoing' => 100],
                'actual'  => ['complete' => 0, 'ongoing' => 100],
            ],
            'summary_all'     => 0,
            'summary_monthly' => [
                'this_month_done' => 0, 'this_month_target' => 0,
                'this_month_percent' => 0, 'this_month_mark' => 'up',
                'past_month_done' => 0, 'past_month_target' => 0,
                'past_month_percent' => 0, 'past_month_mark' => 'down',
            ],
            'summary_yearly' => [
                'this_year_done' => 0, 'this_year_target' => 0,
                'this_year_percent' => 0, 'this_year_mark' => 'up',
                'past_year_done' => 0, 'past_year_target' => 0,
                'past_year_percent' => 0, 'past_year_mark' => 'down',
            ],
            'monthly_trend' => [
                'labels'     => $trendLabels,
                'activities' => array_fill(0, 12, 0),
                'kta'        => array_fill(0, 12, 0),
                'tta'        => array_fill(0, 12, 0),
            ],
            'findings_status' => [
                'total'           => 0,
                'closed'          => 0,
                'open'            => 0,
                'overdue'         => 0,
                'completion_rate' => 0,
                'items'           => [
                    ['label' => 'Closed',  'desc' => 'Temuan Selesai',         'count' => 0, 'pct' => 0, 'color' => '#10b981'],
                    ['label' => 'Open',    'desc' => 'Sedang Ditindaklanjuti', 'count' => 0, 'pct' => 0, 'color' => '#2563eb'],
                    ['label' => 'Overdue', 'desc' => 'Lewat Jatuh Tempo',      'count' => 0, 'pct' => 0, 'color' => '#ef4444'],
                ],
            ],
            'activity_distribution' => [
                'total' => 0,
                'items' => [
                    ['code' => 'PTO', 'name' => 'Planned Task Observation', 'count' => 0, 'pct' => 0, 'color' => '#2563eb'],
                    ['code' => 'TTT', 'name' => 'Take Time Talk',           'count' => 0, 'pct' => 0, 'color' => '#f59e0b'],
                    ['code' => 'HR',  'name' => 'Hazard Report',            'count' => 0, 'pct' => 0, 'color' => '#10b981'],
                ],
            ],
            'top_kta'     => [],
            'top_tta'     => [],
            'risk_levels' => [
                ['code' => 'L', 'name' => 'Risiko Rendah',   'total' => 0, 'pto' => 0, 'ttt' => 0, 'hr' => 0, 'color' => '#10b981'],
                ['code' => 'M', 'name' => 'Risiko Menengah', 'total' => 0, 'pto' => 0, 'ttt' => 0, 'hr' => 0, 'color' => '#f59e0b'],
                ['code' => 'H', 'name' => 'Risiko Tinggi',   'total' => 0, 'pto' => 0, 'ttt' => 0, 'hr' => 0, 'color' => '#f97316'],
                ['code' => 'C', 'name' => 'Risiko Kritis',   'total' => 0, 'pto' => 0, 'ttt' => 0, 'hr' => 0, 'color' => '#ef4444'],
            ],
            'kpi' => [
                'total_activities' => 0,
                'pto'              => 0,
                'ttt'              => 0,
                'hr'               => 0,
                'kta'              => 0,
                'tta'              => 0,
                'total_findings'   => 0,
                'completion_rate'  => 0,
            ],
        ];
    }
}
