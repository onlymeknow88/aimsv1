<?php

namespace Modules\Audit\Http\Controllers\Api;

use App\Helpers\ResponseFormatter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Modules\Audit\Entities\Audit;
use Modules\Audit\Entities\AuditImplementationActivity;

/**
 * FIX-019 UAT: ekspor PDF & Word untuk 4 dokumen SMKP
 * (Rencana Audit, Susunan Kegiatan, BA Tahap Awal, Metode & Sampel).
 *
 * GET /api/audit/bundles/{id}/export/{plan|schedule|report|method}/{pdf|doc}
 */
class AuditExportApiController extends AuditBaseApiController
{
    public function export(Request $request, string $id, string $doc, string $format)
    {
        $doc = strtolower($doc);
        $format = strtolower($format);
        if (!in_array($doc, ['plan', 'schedule', 'report', 'method'], true)) {
            return ResponseFormatter::error('Dokumen tidak dikenal', 404);
        }
        if (!in_array($format, ['pdf', 'doc'], true)) {
            return ResponseFormatter::error('Format harus pdf atau doc', 422);
        }

        $audit = Audit::with('company')->find($id);
        if (!$audit) return ResponseFormatter::error('Audit not found', 404);
        if ($deny = $this->denyOutOfScope($id)) return $deny;

        $data = array_merge($this->baseData($audit), $this->docData($audit, $doc), ['export_format' => $format]);
        $safe = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $audit->audit_number ?? $id);
        $filename = "SMKP-{$doc}-{$safe}.{$format}";

        try {
            if ($format === 'pdf') {
                $pdf = Pdf::loadView("audit::exports.{$doc}", $data)->setPaper('a4', 'portrait');
                return $pdf->download($filename);
            }
            return response()->view("audit::exports.{$doc}", $data, 200, [
                'Content-Type' => 'application/msword',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        } catch (\Throwable $e) {
            return ResponseFormatter::error('Gagal ekspor: ' . $e->getMessage(), 500);
        }
    }

    private function baseData(Audit $audit): array
    {
        return [
            'audit' => $audit,
            'generated_at' => now()->locale('id')->isoFormat('D MMMM YYYY HH:mm'),
        ];
    }

    private function docData(Audit $audit, string $doc): array
    {
        return match ($doc) {
            'plan' => $this->planData($audit),
            'schedule' => $this->scheduleData($audit),
            'report' => $this->reportData($audit),
            'method' => $this->methodData($audit),
        };
    }

    private function planData(Audit $audit): array
    {
        $audit->loadMissing(['auditPlan.detail']);
        $excluded = \Modules\Audit\Entities\AuditSubCriteria::where('excluded', true)
            ->whereHas('criteria.module', fn($q) => $q->where('audit_id', $audit->id))
            ->orderBy('title')->pluck('title');
        return ['plan' => $audit->auditPlan, 'excluded_titles' => $excluded];
    }

    private function scheduleData(Audit $audit): array
    {
        $activity = AuditImplementationActivity::with([
            'details.schedules.auditors', 'details.schedules.subCriteria', 'details.schedules.locations',
        ])->where('audit_id', $audit->id)->first();
        return ['activity' => $activity];
    }

    private function reportData(Audit $audit): array
    {
        $audit->loadMissing([
            'implementationReport.detail.safetyPerformances',
            'implementationReport.detail.adjustmentFactors',
            'implementationReport.detail.auditManDays',
        ]);
        $tables = collect();
        if ($audit->implementationReport?->detail) {
            $tables = \Illuminate\Support\Facades\DB::table('audit_report_data_tables')
                ->where('report_detail_id', $audit->implementationReport->detail->id)
                ->pluck('rows', 'table_key')
                ->map(fn($r) => json_decode($r, true) ?? []);
        }
        return [
            'report' => $audit->implementationReport,
            'data_tables' => $tables,
            'riskTables' => [
                'top_risks_present' => 'Data Top Risks (Present)',
                'top_risks_future' => 'Data Top Risks (Future)',
            ],
            'trendTables' => [
                'trend_faktor' => 'Trend Faktor Penyebab',
                'trend_lokasi' => 'Trend Lokasi',
                'trend_kegiatan' => 'Trend Jenis Kegiatan',
                'trend_jabatan' => 'Trend Jenis Jabatan',
                'trend_deviasi' => 'Trend Deviasi',
                'trend_pak' => 'Trend Faktor Penyebab PAK',
            ],
        ];
    }

    private function methodData(Audit $audit): array
    {
        // Muat hingga 4 level + metode tiap level.
        $deep = ['sampleMethods', 'children.sampleMethods', 'children.children.sampleMethods', 'children.children.children.sampleMethods'];
        $module = \Modules\Audit\Entities\AuditCriteriaModule::with(["criteria.subCriteria" => function ($q) use ($deep) {
            $q->where('excluded', false)->with($deep)->orderBy('created_at');
        }])->where('audit_id', $audit->id)->first();
        return ['module' => $module];
    }
}
