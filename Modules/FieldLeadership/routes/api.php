<?php

use Illuminate\Support\Facades\Route;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipApprovalApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipMasterApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipRisksApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapAttendanceApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapGradeApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapOspekApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapRealisasiApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapSetupApiController;

/*
|--------------------------------------------------------------------------
| FieldLeadership API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('field-leadership')->group(function () {

    // ── Master data for create/edit form (single endpoint) ───────────────────
    Route::get('/master-data',               [FieldLeadershipApiController::class, 'masterData'])
        ->middleware('module.permission:field-leadership,can_view');

    // ── Notifications (Bell Feed) ─────────────────────────────────────────────
    Route::get('/notifications',             [FieldLeadershipApiController::class, 'notifications'])
        ->middleware('module.permission:field-leadership,can_view');

    // ── Dashboard Analytics ───────────────────────────────────────────────────
    Route::get('/analytics',                 [FieldLeadershipApiController::class, 'analytics'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/dashboard-overview',        [FieldLeadershipApiController::class, 'dashboardOverview'])
        ->middleware('module.permission:field-leadership,can_view');

    // ── SAP Achievement Matrix ───────────────────────────────────────────────
    Route::get('/sap/matrix',                [FieldLeadershipSapApiController::class, 'matrix'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/sap/export',                [FieldLeadershipSapApiController::class, 'export'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/sap/template',              [FieldLeadershipSapApiController::class, 'downloadTemplate'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('/sap/import',               [FieldLeadershipSapApiController::class, 'import'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::put('/sap/target',                [FieldLeadershipSapApiController::class, 'updateTarget'])
        ->middleware('module.permission:field-leadership,can_edit');
    Route::post('/sap/recalculate',          [FieldLeadershipSapApiController::class, 'recalculate'])
        ->middleware('module.permission:field-leadership,can_create');

    // ── SAP Setup Target (bobot per grade per tahun) ──────────────────────────
    Route::get('/sap/setup',                 [FieldLeadershipSapSetupApiController::class, 'index'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.setup');
    Route::get('/sap/setup/grade-summary',   [FieldLeadershipSapSetupApiController::class, 'gradeSummary'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.setup');
    Route::post('/sap/setup/bulk',           [FieldLeadershipSapSetupApiController::class, 'bulkUpsert'])
        ->middleware('module.permission:field-leadership,can_create,fls.sap.setup');
    Route::post('/sap/setup',                [FieldLeadershipSapSetupApiController::class, 'store'])
        ->middleware('module.permission:field-leadership,can_create,fls.sap.setup');
    Route::put('/sap/setup/{id}',            [FieldLeadershipSapSetupApiController::class, 'update'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit,fls.sap.setup');
    Route::delete('/sap/setup/{id}',         [FieldLeadershipSapSetupApiController::class, 'destroy'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_delete,fls.sap.setup');
    Route::put('/sap/setup/{id}/toggle',     [FieldLeadershipSapSetupApiController::class, 'toggleActive'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit,fls.sap.setup');

    // ── SAP Kehadiran & Roster Harian ────────────────────────────────────────
    Route::get('/sap/attendance',                  [FieldLeadershipSapAttendanceApiController::class, 'matrix'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran');
    Route::get('/sap/attendance/full-year',        [FieldLeadershipSapAttendanceApiController::class, 'fullYearRoster'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran');
    Route::get('/sap/attendance/monthly',          [FieldLeadershipSapAttendanceApiController::class, 'monthlyRoster'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran');
    Route::put('/sap/attendance/cell',             [FieldLeadershipSapAttendanceApiController::class, 'updateCell'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::put('/sap/attendance/correct-range',    [FieldLeadershipSapAttendanceApiController::class, 'correctRange'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::post('/sap/attendance/site-pattern',    [FieldLeadershipSapAttendanceApiController::class, 'applySitePattern'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::put('/sap/attendance/target',           [FieldLeadershipSapAttendanceApiController::class, 'updateTarget'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::get('/sap/attendance/export',           [FieldLeadershipSapAttendanceApiController::class, 'exportCsv'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran');
    Route::get('/sap/attendance/template',         [FieldLeadershipSapAttendanceApiController::class, 'downloadTemplate'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran');
    Route::post('/sap/attendance/import',          [FieldLeadershipSapAttendanceApiController::class, 'importRoster'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::put('/sap/attendance',                  [FieldLeadershipSapAttendanceApiController::class, 'update'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');
    Route::put('/sap/attendance/bulk',             [FieldLeadershipSapAttendanceApiController::class, 'bulkUpdate'])
        ->middleware('module.permission:field-leadership,can_edit|can_create,fls.sap.kehadiran');

    // ── SAP Realisasi Program K3 Terpadu (Single Menu) ──────────────────────
    Route::get('/sap/realisasi/programs',            [FieldLeadershipSapRealisasiApiController::class, 'programs'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::get('/sap/realisasi/matrix',              [FieldLeadershipSapRealisasiApiController::class, 'matrix'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::get('/sap/realisasi/template',            [FieldLeadershipSapRealisasiApiController::class, 'downloadTemplate'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::get('/sap/realisasi/export',              [FieldLeadershipSapRealisasiApiController::class, 'export'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::post('/sap/realisasi/import',             [FieldLeadershipSapRealisasiApiController::class, 'import'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');
    Route::put('/sap/realisasi/cell',                [FieldLeadershipSapRealisasiApiController::class, 'update'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');
    Route::put('/sap/realisasi/bulk',                [FieldLeadershipSapRealisasiApiController::class, 'bulkUpdate'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');

    // Backward-compatible parameter routes
    Route::get('/sap/realisasi/{program}',           [FieldLeadershipSapRealisasiApiController::class, 'matrix'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::put('/sap/realisasi/{program}',           [FieldLeadershipSapRealisasiApiController::class, 'update'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');
    Route::put('/sap/realisasi/{program}/bulk',      [FieldLeadershipSapRealisasiApiController::class, 'bulkUpdate'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');

    // ── SAP Realisasi OSPEK (legacy forwarder) ────────────────────────────────
    Route::get('/sap/ospek',                 [FieldLeadershipSapOspekApiController::class, 'matrix'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap');
    Route::put('/sap/ospek',                 [FieldLeadershipSapOspekApiController::class, 'update'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');
    Route::put('/sap/ospek/bulk',            [FieldLeadershipSapOspekApiController::class, 'bulkUpdate'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap');

    // ── SAP Pemetaan Grade (karyawan → pjo/pja/maker) ─────────────────────────
    Route::get('/sap/grades',                [FieldLeadershipSapGradeApiController::class, 'index'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.grade');
    Route::get('/sap/grades/options',        [FieldLeadershipSapGradeApiController::class, 'gradeOptions'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.grade');
    Route::put('/sap/grades',                [FieldLeadershipSapGradeApiController::class, 'update'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap.grade');
    Route::put('/sap/grades/bulk',           [FieldLeadershipSapGradeApiController::class, 'bulkUpdate'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap.grade');
    Route::post('/sap/grades/sync-pica-pengawas', [FieldLeadershipSapGradeApiController::class, 'syncPicaPengawas'])
        ->middleware('module.permission:field-leadership,can_edit,fls.sap.grade');

    // ── Risks ─────────────────────────────────────────────────────────────────
    Route::get('/risks',         [FieldLeadershipRisksApiController::class, 'index'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/risks/{id}',    [FieldLeadershipRisksApiController::class, 'show'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::put('/risks/{id}',    [FieldLeadershipRisksApiController::class, 'update'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit');

    // ── Master data dropdowns for forms ───────────────────────────────────────
    Route::get('/masters/departments',   [FieldLeadershipMasterApiController::class, 'getDepartments'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/masters/sections',      [FieldLeadershipMasterApiController::class, 'getSections'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/masters/locations',     [FieldLeadershipMasterApiController::class, 'getLocations'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/masters/pja',           [FieldLeadershipMasterApiController::class, 'getPja'])
        ->middleware('module.permission:field-leadership,can_view');

    // ── Risk Files (preview/download) ─────────────────────────────────────────
    Route::get('/risk-files/{id}/sas-url',       [FieldLeadershipApiController::class, 'sasUrlRiskFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/risk-files/{id}/preview',      [FieldLeadershipApiController::class, 'previewRiskFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/risk-files/{id}/download',     [FieldLeadershipApiController::class, 'downloadRiskFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');

    // ── Activity Files (preview/download) ────────────────────────────────────
    Route::get('/activity-files/{id}/sas-url',  [FieldLeadershipApiController::class, 'sasUrlActivityFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/activity-files/{id}/preview',  [FieldLeadershipApiController::class, 'previewActivityFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/activity-files/{id}/download', [FieldLeadershipApiController::class, 'downloadActivityFile'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');

    // ── Master Library CRUD ───────────────────────────────────────────────────
    // Limit Parameters (single-row upsert — no {id} needed on PUT)
    Route::get('/masters/limit-parameters',      [FieldLeadershipMasterApiController::class, 'getParameters'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::put('/masters/limit-parameters',      [FieldLeadershipMasterApiController::class, 'updateParameters'])
        ->middleware('module.permission:field-leadership,can_edit');

    // Jenis KTA & TTA
    Route::get('/masters/kta-tta',               [FieldLeadershipMasterApiController::class, 'getKtaTta'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('/masters/kta-tta',              [FieldLeadershipMasterApiController::class, 'storeKtaTta'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::put('/masters/kta-tta/{id}',          [FieldLeadershipMasterApiController::class, 'updateKtaTta'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit');
    Route::delete('/masters/kta-tta/{id}',       [FieldLeadershipMasterApiController::class, 'destroyKtaTta'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_delete');

    // Potensi Konsekuensi
    Route::get('/masters/potencies',             [FieldLeadershipMasterApiController::class, 'getPotency'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('/masters/potencies',            [FieldLeadershipMasterApiController::class, 'storePotency'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::put('/masters/potencies/{id}',        [FieldLeadershipMasterApiController::class, 'updatePotency'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit');
    Route::delete('/masters/potencies/{id}',     [FieldLeadershipMasterApiController::class, 'destroyPotency'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_delete');

    // Categories
    Route::get('/masters/categories',            [FieldLeadershipMasterApiController::class, 'getCategories'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('/masters/categories',           [FieldLeadershipMasterApiController::class, 'storeCategory'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::put('/masters/categories/{id}',       [FieldLeadershipMasterApiController::class, 'updateCategory'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit');
    Route::delete('/masters/categories/{id}',    [FieldLeadershipMasterApiController::class, 'destroyCategory'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_delete');

    // ── FieldLeadership (CRUD) ───────────────────────────────────────────────────
    Route::get('/export',        [FieldLeadershipApiController::class, 'export'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::get('/template',      [FieldLeadershipApiController::class, 'downloadTemplate'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('/import',       [FieldLeadershipApiController::class, 'import'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::get('/',              [FieldLeadershipApiController::class, 'index'])
        ->middleware('module.permission:field-leadership,can_view');
    Route::post('',             [FieldLeadershipApiController::class, 'store'])
        ->middleware('module.permission:field-leadership,can_create');
    Route::get('/{id}',         [FieldLeadershipApiController::class, 'show'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view');
    Route::put('/{id}',         [FieldLeadershipApiController::class, 'update'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit');
    Route::delete('',           [FieldLeadershipApiController::class, 'destroy'])
        ->middleware('module.permission:field-leadership,can_delete');
    // IIS bulk-delete alias
    Route::post('/bulk-delete', [FieldLeadershipApiController::class, 'destroy'])
        ->middleware('module.permission:field-leadership,can_delete');

    // ── Approval routing (workflow baru) ────────────────────────────────────
    // Batch approval sekali klik via checkbox
    Route::post('/batch-approve',   [FieldLeadershipApprovalApiController::class, 'batchApprove'])
        ->middleware('module.permission:field-leadership,can_view');

    // Otorisasi peran (maker/PJA/CRS) divalidasi di dalam controller
    Route::post('/{id}/submit',     [FieldLeadershipApprovalApiController::class, 'submit'])->whereUuid('id');
    Route::post('/{id}/pja-review', [FieldLeadershipApprovalApiController::class, 'pjaReview'])->whereUuid('id');
    Route::post('/{id}/crs-action', [FieldLeadershipApprovalApiController::class, 'crsAction'])->whereUuid('id');
    Route::post('/{id}/crs-verify', [FieldLeadershipApprovalApiController::class, 'crsVerify'])->whereUuid('id');
    Route::post('/{id}/return',     [FieldLeadershipApprovalApiController::class, 'returnWithComment'])->whereUuid('id');
});
