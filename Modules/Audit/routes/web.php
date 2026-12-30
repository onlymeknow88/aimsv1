<?php

use Illuminate\Support\Facades\Route;
use Modules\Audit\Http\Controllers\AuditController;

Route::middleware(['web', 'auth'])->prefix('audit')->as('audit.')->group(function () {
    Route::get('/', fn() => redirect()->route('audit.dashboard'));
    Route::get('/dashboard', [AuditController::class, 'dashboard'])
        ->middleware('module.permission:audit,can_view,audit.dashboard')
        ->name('dashboard');

    // ── SMKP (superset) ──
    Route::prefix('smkp')->as('smkp.')->group(function () {
        Route::get('/', [AuditController::class, 'smkpIndex'])->middleware('module.permission:audit,can_view,audit.smkp')->name('index');
        Route::get('/dashboard', [AuditController::class, 'smkpDashboard'])->middleware('module.permission:audit,can_view,audit.smkp.dashboard')->name('dashboard');
        Route::get('/create', [AuditController::class, 'smkpCreate'])->middleware('module.permission:audit,can_create,audit.smkp')->name('create');
        Route::prefix('detail/{id}')->as('detail.')->group(function () {
            Route::get('/', [AuditController::class, 'smkpDetail'])->middleware('module.permission:audit,can_view,audit.smkp')->name('index');
            Route::get('/notice-letter', [AuditController::class, 'smkpNotice'])->middleware('module.permission:audit,can_view,audit.smkp')->name('notice');
            Route::get('/plan', [AuditController::class, 'smkpPlan'])->middleware('module.permission:audit,can_view,audit.smkp.plan')->name('plan');
            Route::get('/schedule', [AuditController::class, 'smkpSchedule'])->middleware('module.permission:audit,can_view,audit.smkp.schedule')->name('schedule');
            Route::get('/location', [AuditController::class, 'smkpLocation'])->middleware('module.permission:audit,can_view,audit.smkp.location')->name('location');
            Route::get('/method', [AuditController::class, 'smkpMethod'])->middleware('module.permission:audit,can_view,audit.smkp.method')->name('method');
            Route::get('/method/{criteriaId}', [AuditController::class, 'smkpMethodDetail'])->middleware('module.permission:audit,can_view,audit.smkp.method')->name('method.detail');
            Route::get('/criteria', [AuditController::class, 'smkpCriteria'])->middleware('module.permission:audit,can_view,audit.smkp.criteria')->name('criteria');
            Route::get('/criteria/{criteriaId}', [AuditController::class, 'smkpCriteriaDetail'])->middleware('module.permission:audit,can_view,audit.smkp.criteria')->name('criteria.detail');
            Route::get('/conformance', [AuditController::class, 'smkpConformance'])->middleware('module.permission:audit,can_view,audit.smkp.conformance')->name('conformance');
            Route::get('/non-conformance', [AuditController::class, 'smkpNonConformance'])->middleware('module.permission:audit,can_view,audit.smkp.nonconformance')->name('nonconformance');
            Route::get('/non-conformance/{ncrId}', [AuditController::class, 'smkpNonConformanceDetail'])->middleware('module.permission:audit,can_view,audit.smkp.nonconformance')->name('nonconformance.detail');
            Route::get('/fix-plan', [AuditController::class, 'smkpFixPlan'])->middleware('module.permission:audit,can_view,audit.smkp.fixplan')->name('fixplan');
            Route::get('/fix-recommendation', [AuditController::class, 'smkpFixRecommendation'])->middleware('module.permission:audit,can_view,audit.smkp.fix')->name('fix');
            Route::get('/report', [AuditController::class, 'smkpReport'])->middleware('module.permission:audit,can_view,audit.smkp.report')->name('report');
            Route::get('/opening', [AuditController::class, 'smkpOpening'])->middleware('module.permission:audit,can_view,audit.smkp.opening')->name('opening');
            Route::get('/closing', [AuditController::class, 'smkpClosing'])->middleware('module.permission:audit,can_view,audit.smkp.closing')->name('closing');
            Route::get('/response', [AuditController::class, 'smkpResponse'])->middleware('module.permission:audit,can_view,audit.smkp.response')->name('response');
            Route::get('/report-result', [AuditController::class, 'smkpReportResult'])->middleware('module.permission:audit,can_view,audit.smkp.reportresult')->name('reportresult');
            Route::get('/attachment', [AuditController::class, 'smkpAttachment'])->middleware('module.permission:audit,can_view,audit.smkp.attachment')->name('attachment');
        });
    });

    // ── SMK3 / ISO45001 / ISO9001 / ISO14001 (klon tanpa location/method/report) ──
    foreach (['smk3' => 'SMK3', 'iso45001' => 'ISO45001', 'iso9001' => 'ISO9001', 'iso14001' => 'ISO14001'] as $prefix => $std) {
        Route::prefix($prefix)->as("{$prefix}.")->group(function () use ($std) {
            Route::get('/', fn() => app(AuditController::class)->stdIndex($std))->middleware('module.permission:audit,can_view,audit.' . strtolower($std))->name('index');
            Route::get('/dashboard', fn() => app(AuditController::class)->stdDashboard($std))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.dashboard')->name('dashboard');
            Route::get('/create', fn() => app(AuditController::class)->stdCreate($std))->middleware('module.permission:audit,can_create,audit.' . strtolower($std))->name('create');
            Route::prefix('detail/{id}')->as('detail.')->group(function () use ($std) {
                Route::get('/', fn($id) => app(AuditController::class)->stdDetail($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std))->name('index');
                Route::get('/plan', fn($id) => app(AuditController::class)->stdPlan($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.plan')->name('plan');
                Route::get('/schedule', fn($id) => app(AuditController::class)->stdSchedule($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.schedule')->name('schedule');
                Route::get('/criteria', fn($id) => app(AuditController::class)->stdCriteria($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.criteria')->name('criteria');
                Route::get('/criteria/{criteriaId}', fn($id, $criteriaId) => app(AuditController::class)->stdCriteriaDetail($std, $id, $criteriaId))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.criteria')->name('criteria.detail');
                Route::get('/conformance', fn($id) => app(AuditController::class)->stdConformance($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.conformance')->name('conformance');
                Route::get('/non-conformance', fn($id) => app(AuditController::class)->stdNonConformance($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.nonconformance')->name('nonconformance');
                Route::get('/non-conformance/{ncrId}', fn($id, $ncrId) => app(AuditController::class)->stdNonConformanceDetail($std, $id, $ncrId))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.nonconformance')->name('nonconformance.detail');
                Route::get('/fix-plan', fn($id) => app(AuditController::class)->stdFixPlan($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.fixplan')->name('fixplan');
                Route::get('/fix-recommendation', fn($id) => app(AuditController::class)->stdFixRecommendation($std, $id))->middleware('module.permission:audit,can_view,audit.' . strtolower($std) . '.fix')->name('fix');
                foreach (['notice-letter' => 'Surat Pemberitahuan', 'response-audit' => 'Respon Audit', 'report-result' => 'Laporan Hasil', 'opening-attendance' => 'Daftar Hadir Pembukaan', 'closing-attendance' => 'Daftar Hadir Penutupan', 'another-attachment' => 'Lampiran Lainnya'] as $kind => $title) {
                    Route::get("/{$kind}", fn($id) => app(AuditController::class)->stdDocs($std, $id, $kind, $title))->middleware('module.permission:audit,can_view,audit.' . strtolower($std))->name(str_replace('-', '', $kind));
                }
            });
        });
    }

    // ── Master + Glossary ──
    Route::prefix('mandays')->as('mandays.')->group(function () {
        Route::get('/', [AuditController::class, 'mandayIndex'])->middleware('module.permission:audit,can_view,audit.mandays')->name('index');
        Route::get('/create', [AuditController::class, 'mandayCreate'])->middleware('module.permission:audit,can_create,audit.mandays')->name('create');
        Route::get('/edit/{id}', [AuditController::class, 'mandayEdit'])->middleware('module.permission:audit,can_edit,audit.mandays')->name('edit');
    });
    Route::get('/glossary/{category}', [AuditController::class, 'glossary'])->middleware('module.permission:audit,can_view,audit.glossary')->name('glossary');
});
