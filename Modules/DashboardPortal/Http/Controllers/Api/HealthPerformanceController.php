<?php

namespace Modules\DashboardPortal\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Services\UserActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\DashboardPortal\app\Models\HealthPerformance;

class HealthPerformanceController extends Controller
{
    const METRICS = [
        ['key' => 'rkk', 'label' => 'RKK', 'name' => 'Rasio Kelayakan Kerja'],
        ['key' => 'cmr', 'label' => 'CMR', 'name' => 'Crude Morbidity Rate'],
        ['key' => 'mmr', 'label' => 'MFR', 'name' => 'Morbidity Frequency Rate'],
        ['key' => 'ssr', 'label' => 'SSR', 'name' => 'Spell Severity Rate'],
        ['key' => 'asr', 'label' => 'ASR', 'name' => 'Absence Severity Rate'],
    ];

    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');
            $page   = $request->query('page', 1);
            $ccowId = $request->query('ccow_id', '');

            $query = HealthPerformance::with('ccow:id,company_name,document_code');
            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('month', 'like', "%{$search}%")
                      ->orWhereHas('ccow', function ($cq) use ($search) {
                          $cq->where('company_name', 'like', "%{$search}%")
                             ->orWhere('document_code', 'like', "%{$search}%");
                      });
                });
            }

            if (!empty($ccowId)) {
                $query->where('ccow_id', $ccowId);
            }

            $data = $query->orderBy('month', 'desc')->paginate($limit, ['*'], 'page', $page);
            return ResponseFormatter::success($data, 'Health performance data retrieved');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function ccows()
    {
        try {
            $ccows = DB::table('companies')
                ->select('id', 'company_name', 'document_code', 'type')
                ->whereRaw("UPPER(type) = 'INTERNAL'")
                ->orderBy('company_name')
                ->get();

            return ResponseFormatter::success($ccows, 'CCOW list retrieved');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'ccow_id' => 'nullable|uuid|exists:companies,id',
                'month'   => 'required|date_format:Y-m',
                'rkk'     => 'required|numeric|min:0',
                'rkk_ytd' => 'nullable|numeric|min:0',
                'cmr'     => 'required|numeric|min:0',
                'cmr_ytd' => 'nullable|numeric|min:0',
                'mmr'     => 'required|numeric|min:0',
                'mmr_ytd' => 'nullable|numeric|min:0',
                'ssr'     => 'required|numeric|min:0',
                'ssr_ytd' => 'nullable|numeric|min:0',
                'asr'     => 'required|numeric|min:0',
                'asr_ytd' => 'nullable|numeric|min:0',
            ]);

            $input = $request->only([
                'ccow_id',
                'rkk', 'rkk_ytd',
                'cmr', 'cmr_ytd',
                'mmr', 'mmr_ytd',
                'ssr', 'ssr_ytd',
                'asr', 'asr_ytd',
            ]);
            $input['user_id'] = auth()->id();
            $input['month']   = $request->input('month') . '-01';
            $input['visible'] = 'true';

            $record = HealthPerformance::create($input);
            $record->load('ccow:id,company_name,document_code');

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'create',
                resource: 'HealthPerformance', resourceId: $record->id,
                description: "Membuat health performance bulan " . date('M Y', strtotime($record->month)),
                newData: $record->toArray(), request: $request,
            );

            return ResponseFormatter::success($record, 'Health performance created', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseFormatter::error($e->errors(), 422);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $record = HealthPerformance::findOrFail($id);
            $request->validate([
                'ccow_id' => 'nullable|uuid|exists:companies,id',
                'month'   => 'required|date_format:Y-m',
                'rkk'     => 'required|numeric|min:0',
                'rkk_ytd' => 'nullable|numeric|min:0',
                'cmr'     => 'required|numeric|min:0',
                'cmr_ytd' => 'nullable|numeric|min:0',
                'mmr'     => 'required|numeric|min:0',
                'mmr_ytd' => 'nullable|numeric|min:0',
                'ssr'     => 'required|numeric|min:0',
                'ssr_ytd' => 'nullable|numeric|min:0',
                'asr'     => 'required|numeric|min:0',
                'asr_ytd' => 'nullable|numeric|min:0',
            ]);

            $oldData = $record->toArray();
            $input   = $request->only([
                'ccow_id',
                'rkk', 'rkk_ytd',
                'cmr', 'cmr_ytd',
                'mmr', 'mmr_ytd',
                'ssr', 'ssr_ytd',
                'asr', 'asr_ytd',
            ]);
            $input['month'] = $request->input('month') . '-01';
            $record->update($input);
            $record->load('ccow:id,company_name,document_code');

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'update',
                resource: 'HealthPerformance', resourceId: $record->id,
                description: "Update health performance bulan " . date('M Y', strtotime($record->month)),
                oldData: $oldData, newData: $record->fresh()->toArray(), request: $request,
            );

            return ResponseFormatter::success($record->fresh(), 'Health performance updated');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ResponseFormatter::error($e->errors(), 422);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $record  = HealthPerformance::findOrFail($id);
            $oldData = $record->toArray();
            $record->delete();

            UserActivityLogService::log(
                module: 'dashboard_portal', action: 'delete',
                resource: 'HealthPerformance', resourceId: (string) $id,
                description: "Hapus health performance", oldData: $oldData, request: $request,
            );

            return ResponseFormatter::success(null, 'Health performance deleted');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function bulkDestroy(Request $request)
    {
        try {
            $request->validate(['ids' => 'required|array']);
            $count = HealthPerformance::whereIn('id', $request->input('ids'))->delete();
            return ResponseFormatter::success(['deleted' => $count], "{$count} records deleted");
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    public function toggleVisible(Request $request, $id)
    {
        try {
            $record          = HealthPerformance::findOrFail($id);
            $record->visible = $record->visible === 'true' ? 'false' : 'true';
            $record->save();
            return ResponseFormatter::success($record, 'Visibility toggled');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/dashboard/health-performance/stats
     * Line chart data: per bulan, per metric (RKK, CMR, MFR, SSR, ASR)
     */
    public function stats(Request $request)
    {
        try {
            // Terima "years" (kanonik) atau "year" (kompatibilitas lama)
            $yearParam   = $request->query('years', $request->query('year', date('Y')));
            $parsedYears = array_filter(array_map('intval', explode(',', (string) $yearParam)));
            $primaryYear = !empty($parsedYears) ? $parsedYears[0] : (int) date('Y');

            // Terima "months" (kanonik) atau "month" (kompatibilitas lama)
            $monthParam   = $request->query('months', $request->query('month'));
            $parsedMonths = array_values(array_filter(array_map('intval', explode(',', (string) $monthParam))));

            // Ambil seluruh data bulan di tahun terpilih, akumulasi SUM per bulan atas nama PT AMI
            $query = HealthPerformance::where('visible', 'true')
                ->whereYear('month', $primaryYear)
                ->when($request->filled('ccow_id'), fn($q) => $q->where('ccow_id', $request->query('ccow_id')));

            $rows = (clone $query)
                ->selectRaw('
                    month,
                    SUM(COALESCE(rkk, 0)) as rkk,
                    SUM(rkk_ytd) as rkk_ytd,
                    SUM(COALESCE(cmr, 0)) as cmr,
                    SUM(cmr_ytd) as cmr_ytd,
                    SUM(COALESCE(mmr, 0)) as mmr,
                    SUM(mmr_ytd) as mmr_ytd,
                    SUM(COALESCE(ssr, 0)) as ssr,
                    SUM(ssr_ytd) as ssr_ytd,
                    SUM(COALESCE(asr, 0)) as asr,
                    SUM(asr_ytd) as asr_ytd
                ')
                ->groupBy('month')
                ->orderBy('month', 'asc')
                ->get();

            // Fallback: jika tahun terpilih tidak ada data sama sekali, ambil data tahun terbaru yang tersedia
            if ($rows->isEmpty()) {
                $latestYear = HealthPerformance::where('visible', 'true')
                    ->selectRaw('YEAR(month) as yr')
                    ->orderByDesc('month')
                    ->value('yr');

                if ($latestYear) {
                    $rows = HealthPerformance::where('visible', 'true')
                        ->whereYear('month', $latestYear)
                        ->selectRaw('
                            month,
                            SUM(COALESCE(rkk, 0)) as rkk,
                            SUM(rkk_ytd) as rkk_ytd,
                            SUM(COALESCE(cmr, 0)) as cmr,
                            SUM(cmr_ytd) as cmr_ytd,
                            SUM(COALESCE(mmr, 0)) as mmr,
                            SUM(mmr_ytd) as mmr_ytd,
                            SUM(COALESCE(ssr, 0)) as ssr,
                            SUM(ssr_ytd) as ssr_ytd,
                            SUM(COALESCE(asr, 0)) as asr,
                            SUM(asr_ytd) as asr_ytd
                        ')
                        ->groupBy('month')
                        ->orderBy('month', 'asc')
                        ->get();
                }
            }

            // Sumbu X = nama metric (RKK, CMR, MFR, SSR, ASR)
            $labels = collect(self::METRICS)->pluck('label')->values();

            // Setiap dataset = 1 record, label = bulan (e.g. Jan 2025)
            $colors = ['#153B73', '#FF8C24', '#2FBF71', '#2D7FF9', '#F5A623'];
            $datasets = $rows->values()->map(fn($r, $i) => [
                'label'           => date('M Y', strtotime($r->month)),
                'data'            => collect(self::METRICS)->map(fn($m) => (float) ($r->{$m['key']} ?? 0))->values(),
                'borderColor'     => $colors[$i % count($colors)],
                'backgroundColor' => $colors[$i % count($colors)],
            ])->values();

            // Trend: sumbu X = bulan, setiap dataset = 1 metric (bulanan & YTD murni)
            $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Des'];
            $monthLabels   = $rows->map(function ($r) use ($monthNames) {
                $m = (int) date('n', strtotime($r->month));
                return $monthNames[$m] ?? date('M', strtotime($r->month));
            })->values();
            $trendDatasets = collect(self::METRICS)->map(function ($m) use ($rows) {
                $monthlyData = [];
                $ytdData     = [];

                foreach ($rows as $r) {
                    $monthlyData[] = (float) ($r->{$m['key']} ?? 0);
                    $ytdData[]     = $r->{$m['key'] . '_ytd'} !== null ? (float) $r->{$m['key'] . '_ytd'} : null;
                }

                return [
                    'label'   => $m['label'],
                    'name'    => $m['name'],
                    'key'     => $m['key'],
                    'data'    => $monthlyData,
                    'ytdData' => $ytdData,
                ];
            })->values();

            $latest  = $rows->last();
            $summary = collect(self::METRICS)->map(function ($m) use ($latest, $rows) {
                $latestYtd = null;
                if ($latest && $latest->{$m['key'] . '_ytd'} !== null) {
                    $latestYtd = (float) $latest->{$m['key'] . '_ytd'};
                } else {
                    foreach (array_reverse($rows->all()) as $r) {
                        if ($r->{$m['key'] . '_ytd'} !== null) {
                            $latestYtd = (float) $r->{$m['key'] . '_ytd'};
                            break;
                        }
                    }
                }

                return [
                    'label'    => $m['label'],
                    'name'     => $m['name'],
                    'key'      => $m['key'],
                    'value'    => $latest ? (float) ($latest->{$m['key']} ?? 0) : 0,
                    'ytdValue' => $latestYtd,
                ];
            })->values();

            return ResponseFormatter::success([
                'labels'        => $labels,
                'datasets'      => $datasets,
                'monthLabels'   => $monthLabels,
                'trendDatasets' => $trendDatasets,
                'summary'       => $summary,
            ], 'Health performance stats retrieved');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error: ' . $e->getMessage(), 500);
        }
    }
}
