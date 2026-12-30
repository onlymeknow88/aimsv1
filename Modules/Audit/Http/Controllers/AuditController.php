<?php

namespace Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Audit\Entities\Audit;

class AuditController extends Controller
{
    /**
     * Semua standar me-render komponen generik yang sama + prop category/base.
     * SMKP = superset (location, method, report). 4 standar lain menyembunyikan
     * menu tersebut di sidebar FE (lihat Modules/Audit/resources/js/Layouts/Partials/Sidebar.jsx).
     */
    private function page(string $component, string $category, string $base, array $props = []): Response
    {
        return Inertia::render($component, array_merge([
            'category' => $category,
            'base' => $base,
        ], $props));
    }

    private function detail(string $component, string $category, string $base, string $id, array $props = []): Response
    {
        if (!Audit::where('id', $id)->exists()) abort(404);
        return $this->page($component, $category, $base, array_merge(['id' => $id], $props));
    }

    public function dashboard(): Response
    {
        return Inertia::render('Audit/Dashboard/Index', ['category' => 'ALL', 'base' => '/audit']);
    }

    // ── SMKP ──
    public function smkpIndex(): Response { return $this->page('Audit/Bundle/Index', 'SMKP', '/audit/smkp'); }
    public function smkpCreate(): Response { return $this->page('Audit/Bundle/Create', 'SMKP', '/audit/smkp'); }
    public function smkpDetail(string $id): Response { return $this->detail('Audit/Bundle/Detail', 'SMKP', '/audit/smkp', $id); }
    public function smkpDashboard(): Response { return $this->page('Audit/Dashboard/Index', 'SMKP', '/audit/smkp'); }
    public function smkpPlan(string $id): Response { return $this->detail('Audit/Plan/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpSchedule(string $id): Response { return $this->detail('Audit/Schedule/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpLocation(string $id): Response { return $this->detail('Audit/Location/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpMethod(string $id): Response { return $this->detail('Audit/Method/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpMethodDetail(string $id, string $criteriaId): Response { return $this->detail('Audit/Method/Detail', 'SMKP', '/audit/smkp', $id, ['criteriaId' => $criteriaId]); }
    public function smkpCriteria(string $id): Response { return $this->detail('Audit/Criteria/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpCriteriaDetail(string $id, string $criteriaId): Response { return $this->detail('Audit/Criteria/Detail', 'SMKP', '/audit/smkp', $id, ['criteriaId' => $criteriaId]); }
    public function smkpConformance(string $id): Response { return $this->detail('Audit/Conformance/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpNonConformance(string $id): Response { return $this->detail('Audit/NonConformance/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpNonConformanceDetail(string $id, string $ncrId): Response { return $this->detail('Audit/NonConformance/Detail', 'SMKP', '/audit/smkp', $id, ['ncrId' => $ncrId]); }
    public function smkpFixPlan(string $id): Response { return $this->detail('Audit/NonConformance/FixPlan', 'SMKP', '/audit/smkp', $id); }
    public function smkpFixRecommendation(string $id): Response { return $this->detail('Audit/Fix/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpReport(string $id): Response { return $this->detail('Audit/Report/Index', 'SMKP', '/audit/smkp', $id); }
    public function smkpDocs(string $id, string $kind, string $title): Response { return $this->detail('Audit/Documents/Index', 'SMKP', '/audit/smkp', $id, ['kind' => $kind, 'title' => $title]); }
    public function smkpOpening(string $id): Response { return $this->smkpDocs($id, 'opening-attendance', 'Daftar Hadir Pembukaan'); }
    public function smkpClosing(string $id): Response { return $this->smkpDocs($id, 'closing-attendance', 'Daftar Hadir Penutupan'); }
    public function smkpResponse(string $id): Response { return $this->smkpDocs($id, 'response-audit', 'Respon Audit'); }
    public function smkpReportResult(string $id): Response { return $this->smkpDocs($id, 'report-result', 'Laporan Hasil'); }
    public function smkpAttachment(string $id): Response { return $this->smkpDocs($id, 'another-attachment', 'Lampiran Lainnya'); }
    public function smkpNotice(string $id): Response { return $this->smkpDocs($id, 'notice-letter', 'Surat Pemberitahuan'); }

    // ── SMK3 / ISO45001 / ISO9001 / ISO14001 ──
    public function stdIndex(string $std): Response { return $this->page('Audit/Bundle/Index', $std, "/audit/{$this->prefix($std)}"); }
    public function stdCreate(string $std): Response { return $this->page('Audit/Bundle/Create', $std, "/audit/{$this->prefix($std)}"); }
    public function stdDetail(string $std, string $id): Response { return $this->detail('Audit/Bundle/Detail', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdDashboard(string $std): Response { return $this->page('Audit/Dashboard/Index', $std, "/audit/{$this->prefix($std)}"); }
    public function stdPlan(string $std, string $id): Response { return $this->detail('Audit/Plan/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdSchedule(string $std, string $id): Response { return $this->detail('Audit/Schedule/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdCriteria(string $std, string $id): Response { return $this->detail('Audit/Criteria/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdCriteriaDetail(string $std, string $id, string $criteriaId): Response { return $this->detail('Audit/Criteria/Detail', $std, "/audit/{$this->prefix($std)}", $id, ['criteriaId' => $criteriaId]); }
    public function stdConformance(string $std, string $id): Response { return $this->detail('Audit/Conformance/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdNonConformance(string $std, string $id): Response { return $this->detail('Audit/NonConformance/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdNonConformanceDetail(string $std, string $id, string $ncrId): Response { return $this->detail('Audit/NonConformance/Detail', $std, "/audit/{$this->prefix($std)}", $id, ['ncrId' => $ncrId]); }
    public function stdFixPlan(string $std, string $id): Response { return $this->detail('Audit/NonConformance/FixPlan', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdFixRecommendation(string $std, string $id): Response { return $this->detail('Audit/Fix/Index', $std, "/audit/{$this->prefix($std)}", $id); }
    public function stdDocs(string $std, string $id, string $kind, string $title): Response { return $this->detail('Audit/Documents/Index', $std, "/audit/{$this->prefix($std)}", $id, ['kind' => $kind, 'title' => $title]); }

    private function prefix(string $std): string
    {
        return match ($std) {
            'SMK3' => 'smk3',
            'ISO45001' => 'iso45001',
            'ISO9001' => 'iso9001',
            'ISO14001' => 'iso14001',
            default => 'smkp',
        };
    }

    public function mandayIndex(): Response { return Inertia::render('Audit/Manday/Index'); }
    public function mandayCreate(): Response { return Inertia::render('Audit/Manday/Create'); }
    public function mandayEdit(string $id): Response { return Inertia::render('Audit/Manday/Edit', ['id' => $id]); }
    public function glossary(string $category): Response { return Inertia::render('Audit/Glossary/Index', ['category' => strtoupper($category)]); }
}
