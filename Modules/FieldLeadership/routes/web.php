<?php

use Illuminate\Support\Facades\Route;
use Modules\FieldLeadership\Http\Controllers\FieldLeadershipWebController;

// ── Direct Review via Signed URL (Public / No Auth Middleware, validated by signature) ──
Route::middleware(['web'])->prefix('field-leadership')->group(function () {
    Route::get('/review-direct/{id}', [FieldLeadershipWebController::class, 'reviewDirect'])
        ->whereUuid('id')
        ->name('fls.review-direct');
});

Route::middleware(['web', 'auth'])->prefix('field-leadership')->group(function () {
    // ── 1. Dashboard ──────────────────────────────────────────────────────────
    Route::get('/dashboard', [FieldLeadershipWebController::class, 'index'])
        ->middleware('module.permission:field-leadership,can_view,fls.dashboard')
        ->name('fls.dashboard');

    // ── 2. Field Leadership ───────────────────────────────────────────────────
    Route::get('/', [FieldLeadershipWebController::class, 'fieldLeadership'])
        ->middleware('module.permission:field-leadership,can_view,fls.field-leadership')
        ->name('fls.field-leadership');
    Route::get('/create', [FieldLeadershipWebController::class, 'create'])
        ->middleware('module.permission:field-leadership,can_create,fls.field-leadership')
        ->name('fls.field-leadership.create');

    // ── 3. Penanggung Jawab Area (PJA) ────────────────────────────────────────
    Route::get('/pja/request-review', [FieldLeadershipWebController::class, 'pjaRequestReview'])
        ->middleware('module.permission:field-leadership,can_view,fls.pja.request-review')
        ->name('fls.pja.request-review');
    Route::get('/pja/draft', [FieldLeadershipWebController::class, 'pjaDraft'])
        ->middleware('module.permission:field-leadership,can_view,fls.pja.draft')
        ->name('fls.pja.draft');

    // ── 4. Approval PJA ───────────────────────────────────────────────────────
    Route::get('/approval-pja', [FieldLeadershipWebController::class, 'approvalPja'])
        ->middleware('module.permission:field-leadership,can_view,fls.approval-pja')
        ->name('fls.approval-pja');

    // ── 5. SAP Achievement ───────────────────────────────────────────────────
    Route::get('/sap', [FieldLeadershipWebController::class, 'sap'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap')
        ->name('fls.sap');

    Route::get('/sap/attendance', [FieldLeadershipWebController::class, 'sapAttendance'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.kehadiran')
        ->name('fls.sap.kehadiran');

    // ── 5b. Realisasi SAP Terpadu (Single Menu) ──────────────────────────────
    Route::get('/sap/realisasi', [FieldLeadershipWebController::class, 'sapRealisasi'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap')
        ->name('fls.sap.realisasi');

    Route::get('/realisasi/{program?}', [FieldLeadershipWebController::class, 'sapRealisasi'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap')
        ->name('fls.realisasi');

    Route::get('/sap/ospek', [FieldLeadershipWebController::class, 'sapOspek'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap')
        ->name('fls.sap.ospek');

    Route::get('/sap/grades', [FieldLeadershipWebController::class, 'sapGrade'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.grade')
        ->name('fls.sap.grade');

    Route::get('/sap/setup', [FieldLeadershipWebController::class, 'sapSetup'])
        ->middleware('module.permission:field-leadership,can_view,fls.sap.setup')
        ->name('fls.sap.setup');

    // ── 6. Master Library ─────────────────────────────────────────────────────
    Route::get('/master', [FieldLeadershipWebController::class, 'master'])
        ->middleware('module.permission:field-leadership,can_view,fls.master')
        ->name('fls.master');

    // ── 7. Risks (Risk Finding) ───────────────────────────────────────────────
    Route::get('/risks', [FieldLeadershipWebController::class, 'risks'])
        ->middleware('module.permission:field-leadership,can_view,fls.risks')
        ->name('fls.risks');

    // ── Dynamic {id} routes MUST be last to avoid swallowing static routes ────
    Route::get('/{id}/edit', [FieldLeadershipWebController::class, 'edit'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_edit,fls.field-leadership')
        ->name('fls.field-leadership.edit');
    Route::get('/{id}', [FieldLeadershipWebController::class, 'detail'])
        ->whereUuid('id')
        ->middleware('module.permission:field-leadership,can_view,fls.field-leadership')
        ->name('fls.field-leadership.detail');
});
