<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditLocation;
use Modules\Audit\Entities\AuditManDays;
use Modules\Audit\Entities\AuditMasterAdjustmentFactor;
use Modules\Audit\Entities\AuditMasterEligibility;
use Modules\Audit\Entities\AuditMasterSafetyPerformance;
use Modules\Audit\Entities\AuditMethod;
use Modules\Audit\Entities\AuditRiskSeverity;

class AuditMasterApiController extends AuditBaseApiController
{
    public function masterData()
    {
        return ResponseFormatter::success([
            'companies' => Company::orderBy('company_name')->get(['id', 'company_name as name', 'type', 'address']),
            'users' => \App\Models\User::orderBy('name')->get(['id', 'name', 'email']),
            'team_roles' => \Modules\Audit\Entities\AuditTeamRole::orderBy('name')->get(),
            'risk_severities' => AuditRiskSeverity::orderBy('name')->get(),
            'methods' => AuditMethod::orderBy('name')->get(),
            'eligibilities' => AuditMasterEligibility::where('is_active', true)->get(),
            'safety_performances' => AuditMasterSafetyPerformance::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'adjustment_factors' => AuditMasterAdjustmentFactor::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => self::CATEGORIES,
            'audit_types' => ['Audit Internal', 'Audit External'],
        ], 'Master data retrieved');
    }

    public function dashboardStats(Request $request)
    {
        $year = preg_replace('/[^0-9,]/', '', (string) $request->query('years', (string) date('Y'))) ?: (string) date('Y');
        $categories = ['SMKP', 'SMK3', 'ISO45001', 'ISO9001', 'ISO14001'];
        $counts = [];
        foreach ($categories as $cat) {
            $q = Audit::whereRaw("YEAR(created_at) IN ({$year})")->where('audit_category', $cat);
            $this->scopeAudits($q);
            $counts[] = ['category' => $cat, 'total' => $q->count()];
        }
        $tq = Audit::whereRaw("YEAR(created_at) IN ({$year})");
        $this->scopeAudits($tq);
        return ResponseFormatter::success([
            'counts' => $counts,
            'total' => $tq->count(),
        ], 'Dashboard stats retrieved');
    }

    /**
     * FIX-020 UAT: Dashboard SMKP — agregat per perusahaan & tahun.
     * GET /api/audit/dashboard-smkp?years=2025,2026&company_id=<uuid?>
     */
    public function dashboardSmkp(Request $request)
    {
        $year = preg_replace('/[^0-9,]/', '', (string) $request->query('years', (string) date('Y'))) ?: (string) date('Y');
        $companyId = $request->query('company_id', '');

        $q = Audit::where('audit_category', 'SMKP')->whereRaw("YEAR(created_at) IN ({$year})");
        if ($companyId) $q->where('company_id', $companyId);
        $this->scopeAudits($q);
        $audits = $q->with([
            'company',
            'criteriaModule.criteria.subCriteria' => fn($sq) => $sq->with([
                'nonConfirmance', 'confirmance', 'children.nonConfirmance',
                'children.children' => fn($c) => $c->with([
                    'nonConfirmance', 'children' => fn($cc) => $cc->with('nonConfirmance'),
                ]),
            ]),
        ])->get();

        $rows = [];
        foreach ($audits as $audit) {
            $target = $total = 0;
            $krit = $mayor = $minor = 0;
            $ncrIds = [];
            $walk = function ($nodes) use (&$walk, &$target, &$total, &$krit, &$mayor, &$minor, &$ncrIds) {
                foreach ($nodes as $n) {
                    if ($n->has_point) {
                        $target += (float) $n->target_point;
                        $total += (float) $n->point;
                    }
                    if ($ncr = $n->nonConfirmance) {
                        $ncrIds[] = $ncr->id;
                        if ($ncr->category === 'critical') $krit++;
                        elseif ($ncr->category === 'mayor') $mayor++;
                        elseif ($ncr->category === 'minor') $minor++;
                    }
                    $walk($n->children ?? []);
                }
            };
            $kesesuaian = $ofi = 0;
            $walkConfirm = function ($nodes) use (&$walkConfirm, &$kesesuaian, &$ofi) {
                foreach ($nodes as $n) {
                    if ($n->confirmance) {
                        $kesesuaian++;
                        if (!empty($n->confirmance->fix_recommendation)) $ofi++;
                    }
                    $walkConfirm($n->children ?? []);
                }
            };
            foreach ($audit->criteriaModule?->criteria ?? [] as $criterion) {
                $walk($criterion->subCriteria ?? []);
                $walkConfirm($criterion->subCriteria ?? []);
            }
            $picaOpen = $picaClosed = 0;
            if (!empty($ncrIds) && class_exists(\Modules\Pica\Entities\PicaDocument::class)) {
                $picaOpen = \Modules\Pica\Entities\PicaDocument::where('source', 'Audit')
                    ->whereIn('source_id', $ncrIds)->where('status', '!=', 'Closed')->count();
                $picaClosed = \Modules\Pica\Entities\PicaDocument::where('source', 'Audit')
                    ->whereIn('source_id', $ncrIds)->where('status', 'Closed')->count();
            }
            $rows[] = [
                'audit_id' => $audit->id,
                'audit_number' => $audit->audit_number,
                'company_id' => $audit->company_id,
                'company_name' => $audit->company?->company_name ?? '-',
                'percent' => $target > 0 ? round($total / $target * 100, 2) : 0,
                'kritikal' => $krit, 'mayor' => $mayor, 'minor' => $minor,
                'ketidaksesuaian' => $krit + $mayor + $minor,
                'kesesuaian' => $kesesuaian, 'ofi' => $ofi,
                'pica_open' => $picaOpen, 'pica_closed' => $picaClosed,
            ];
        }

        $byCompany = [];
        foreach ($rows as $r) {
            $k = $r['company_id'] ?? '-';
            $byCompany[$k] ??= ['company_id' => $r['company_id'], 'company_name' => $r['company_name'],
                'audits' => 0, 'percents' => [], 'kritikal' => 0, 'mayor' => 0, 'minor' => 0,
                'ketidaksesuaian' => 0, 'kesesuaian' => 0, 'ofi' => 0, 'pica_open' => 0, 'pica_closed' => 0];
            $byCompany[$k]['audits']++;
            $byCompany[$k]['percents'][] = $r['percent'];
            foreach (['kritikal', 'mayor', 'minor', 'ketidaksesuaian', 'kesesuaian', 'ofi', 'pica_open', 'pica_closed'] as $f) {
                $byCompany[$k][$f] += $r[$f];
            }
        }
        $companies = array_values(array_map(function ($c) {
            $c['avg_percent'] = count($c['percents']) > 0 ? round(array_sum($c['percents']) / count($c['percents']), 2) : 0;
            unset($c['percents']);
            return $c;
        }, $byCompany));
        usort($companies, fn($a, $b) => strcmp($a['company_name'], $b['company_name']));

        $sum = fn($f) => array_sum(array_column($rows, $f));
        return ResponseFormatter::success([
            'filters' => ['years' => $year, 'company_id' => $companyId],
            'companies' => $companies,
            'audits' => $rows,
            'summary' => [
                'audits' => count($rows),
                'avg_percent' => count($rows) > 0 ? round(array_sum(array_column($rows, 'percent')) / count($rows), 2) : 0,
                'kritikal' => $sum('kritikal'), 'mayor' => $sum('mayor'), 'minor' => $sum('minor'),
                'ketidaksesuaian' => $sum('ketidaksesuaian'), 'kesesuaian' => $sum('kesesuaian'), 'ofi' => $sum('ofi'),
                'pica_open' => $sum('pica_open'), 'pica_closed' => $sum('pica_closed'),
            ],
        ], 'Dashboard SMKP retrieved');
    }

    public function mandayCalc(Request $request)
    {
        $validated = $request->validate([
            'manPower' => 'required|integer|min:1',
            'severity' => 'required|uuid',
            'auditor' => 'required|integer|min:1',
            'adjustment' => 'nullable|integer',
            'reduction' => 'nullable|boolean',
        ]);
        try {
            $result = $this->calculateMandays(
                $validated['manPower'],
                $validated['severity'],
                $validated['auditor'],
                (int) ($validated['adjustment'] ?? 0),
                (bool) ($validated['reduction'] ?? false)
            );
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Kombinasi mandays tidak ditemukan', 404);
        }
        return ResponseFormatter::success($result, 'Mandays calculated');
    }

    // ── MANDAYS CRUD ──
    public function indexMandays(Request $request)
    {
        return ResponseFormatter::success(
            // FIX-013 UAT: selalu berurutan jumlah tenaga kerja.
            AuditManDays::with('severities')->orderBy('minimum_people')->orderBy('maximum_people')->paginate($request->query('limit', 100)),
            'Mandays retrieved'
        );
    }

    public function storeMandays(Request $request)
    {
        $validated = $request->validate([
            'minimum_people' => 'required|integer|min:0',
            'maximum_people' => 'required|integer|gte:minimum_people',
            'high_risk' => 'required|numeric',
            'medium_risk' => 'required|numeric',
            'low_risk' => 'required|numeric',
        ]);
        DB::beginTransaction();
        try {
            $row = AuditManDays::create([
                'minimum_people' => $validated['minimum_people'],
                'maximum_people' => $validated['maximum_people'],
            ]);
            $map = ['high_risk' => ['Tinggi', 'High'], 'medium_risk' => ['Sedang', 'Medium'], 'low_risk' => ['Rendah', 'Low']];
            foreach ($map as $key => $labels) {
                $severity = AuditRiskSeverity::where(function ($q) use ($labels) {
                    foreach ($labels as $label) $q->orWhere('name', 'like', "%{$label}%");
                })->first();
                if ($severity) {
                    $row->severities()->attach($severity->id, ['value' => $validated[$key]]);
                }
            }
            DB::commit();
            return ResponseFormatter::success($row->fresh('severities'), 'Mandays created', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal simpan mandays: ' . $e->getMessage(), 500);
        }
    }

    public function updateMandays(Request $request, string $id)
    {
        $row = AuditManDays::find($id);
        if (!$row) return ResponseFormatter::error('Mandays not found', 404);
        $validated = $request->validate([
            'minimum_people' => 'sometimes|integer|min:0',
            'maximum_people' => 'sometimes|integer|gte:minimum_people',
            'high_risk' => 'sometimes|numeric',
            'medium_risk' => 'sometimes|numeric',
            'low_risk' => 'sometimes|numeric',
        ]);
        DB::beginTransaction();
        try {
            $row->update(collect($validated)->only(['minimum_people', 'maximum_people'])->toArray());
            $map = ['high_risk' => ['Tinggi', 'High'], 'medium_risk' => ['Sedang', 'Medium'], 'low_risk' => ['Rendah', 'Low']];
            foreach ($map as $key => $labels) {
                if (array_key_exists($key, $validated)) {
                    $severity = AuditRiskSeverity::where(function ($q) use ($labels) {
                        foreach ($labels as $label) $q->orWhere('name', 'like', "%{$label}%");
                    })->first();
                    if ($severity) $row->severities()->syncWithoutDetaching([$severity->id => ['value' => $validated[$key]]]);
                }
            }
            DB::commit();
            return ResponseFormatter::success($row->fresh('severities'), 'Mandays updated');
        } catch (\Throwable $e) {
            DB::rollBack();
            return ResponseFormatter::error('Gagal update mandays: ' . $e->getMessage(), 500);
        }
    }

    public function destroyMandays(string $id)
    {
        $row = AuditManDays::find($id);
        if (!$row) return ResponseFormatter::error('Mandays not found', 404);
        $row->severities()->detach();
        $row->delete();
        return ResponseFormatter::success(null, 'Mandays deleted');
    }

    // ── LOCATIONS ──
    public function indexLocations(string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        return ResponseFormatter::success(AuditLocation::where('audit_id', $id)->get(), 'Locations retrieved');
    }

    public function storeLocation(Request $request, string $id)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['location' => 'required|string|max:255']);
        if (!Audit::where('id', $id)->exists()) return ResponseFormatter::error('Audit not found', 404);
        $loc = AuditLocation::create(['audit_id' => $id, 'location' => $validated['location']]);
        return ResponseFormatter::success($loc, 'Location added', 201);
    }

    public function updateLocation(Request $request, string $id, string $locId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $validated = $request->validate(['location' => 'required|string|max:255']);
        $loc = AuditLocation::where('audit_id', $id)->where('id', $locId)->first();
        if (!$loc) return ResponseFormatter::error('Location not found', 404);
        $loc->update(['location' => $validated['location']]);
        return ResponseFormatter::success($loc->fresh(), 'Location updated');
    }

    public function destroyLocation(string $id, string $locId)
    {
        if ($deny = $this->denyOutOfScope($id)) return $deny;
        $loc = AuditLocation::where('audit_id', $id)->where('id', $locId)->first();
        if (!$loc) return ResponseFormatter::error('Location not found', 404);
        $loc->delete();
        return ResponseFormatter::success(null, 'Location deleted');
    }
}
