<?php

use Illuminate\Support\Facades\Route;
use Modules\Audit\Http\Controllers\Api\AuditBundleApiController;
use Modules\Audit\Http\Controllers\Api\AuditDocumentApiController;
use Modules\Audit\Http\Controllers\Api\AuditExportApiController;
use Modules\Audit\Http\Controllers\Api\AuditMasterApiController;
use Modules\Audit\Http\Controllers\Api\AuditWorkflowApiController;

Route::prefix('audit')->group(function () {
    Route::get('/dashboard-stats', [AuditMasterApiController::class, 'dashboardStats']);
    Route::get('/dashboard-smkp', [AuditMasterApiController::class, 'dashboardSmkp']);
    Route::get('/master-data', [AuditMasterApiController::class, 'masterData']);
    Route::get('/manday-calc', [AuditMasterApiController::class, 'mandayCalc']);

    // Bundles
    Route::get('/bundles', [AuditBundleApiController::class, 'index'])->middleware('module.permission:audit,can_view,audit.smkp');
    Route::post('/bundles', [AuditBundleApiController::class, 'store'])->middleware('module.permission:audit,can_create,audit.smkp');
    Route::post('/bundles/bulk-delete', [AuditBundleApiController::class, 'bulkDestroy'])->middleware('module.permission:audit,can_delete,audit.smkp');
    Route::get('/bundles/{id}', [AuditBundleApiController::class, 'show'])->middleware('module.permission:audit,can_view,audit.smkp');
    Route::put('/bundles/{id}', [AuditBundleApiController::class, 'update'])->middleware('module.permission:audit,can_edit,audit.smkp');
    Route::delete('/bundles/{id}', [AuditBundleApiController::class, 'destroy'])->middleware('module.permission:audit,can_delete,audit.smkp');
    Route::post('/bundles/{id}/status', [AuditBundleApiController::class, 'updateStatus'])->middleware('module.permission:audit,can_edit,audit.smkp');
    Route::post('/bundles/{id}/teams', [AuditBundleApiController::class, 'storeTeam'])->middleware('module.permission:audit,can_edit,audit.smkp');
    Route::delete('/bundles/{id}/teams/{teamId}', [AuditBundleApiController::class, 'destroyTeam'])->middleware('module.permission:audit,can_edit,audit.smkp');

    // Plan + Schedule
    Route::get('/bundles/{id}/plan', [AuditWorkflowApiController::class, 'getPlan'])->middleware('module.permission:audit,can_view,audit.smkp.plan');
    Route::put('/bundles/{id}/plan', [AuditWorkflowApiController::class, 'updatePlan'])->middleware('module.permission:audit,can_edit,audit.smkp.plan');
    Route::get('/bundles/{id}/schedule', [AuditWorkflowApiController::class, 'getSchedule'])->middleware('module.permission:audit,can_view,audit.smkp.schedule');
    Route::post('/bundles/{id}/schedule/dates', [AuditWorkflowApiController::class, 'storeScheduleDate'])->middleware('module.permission:audit,can_edit,audit.smkp.schedule');
    Route::delete('/bundles/{id}/schedule/dates/{dateId}', [AuditWorkflowApiController::class, 'destroyScheduleDate'])->middleware('module.permission:audit,can_edit,audit.smkp.schedule');
    Route::post('/bundles/{id}/schedule/dates/{dateId}/items', [AuditWorkflowApiController::class, 'storeSchedule'])->middleware('module.permission:audit,can_edit,audit.smkp.schedule');
    Route::put('/bundles/{id}/schedule/items/{scheduleId}', [AuditWorkflowApiController::class, 'updateSchedule'])->middleware('module.permission:audit,can_edit,audit.smkp.schedule');
    Route::delete('/bundles/{id}/schedule/items/{scheduleId}', [AuditWorkflowApiController::class, 'destroySchedule'])->middleware('module.permission:audit,can_edit,audit.smkp.schedule');

    // Criteria
    Route::get('/bundles/{id}/criteria', [AuditWorkflowApiController::class, 'getCriteria'])->middleware('module.permission:audit,can_view,audit.smkp.criteria');
    Route::post('/bundles/{id}/criteria/import', [AuditBundleApiController::class, 'importCriteria'])->middleware('module.permission:audit,can_edit,audit.smkp.criteria');
    Route::get('/bundles/{id}/criteria/{subId}', [AuditWorkflowApiController::class, 'getSubCriteria'])->middleware('module.permission:audit,can_view,audit.smkp.criteria');
    Route::put('/bundles/{id}/criteria/{subId}', [AuditWorkflowApiController::class, 'scoreSubCriteria'])->middleware('module.permission:audit,can_edit,audit.smkp.criteria');
    Route::put('/bundles/{id}/criteria/{subId}/locations/{locId}', [AuditWorkflowApiController::class, 'scoreSubCriteriaLocation'])->middleware('module.permission:audit,can_edit,audit.smkp.criteria');
    Route::post('/bundles/{id}/criteria/{subId}/samples', [AuditWorkflowApiController::class, 'storeSampleMethod'])->middleware('module.permission:audit,can_edit,audit.smkp.method');
    Route::put('/bundles/{id}/criteria/{subId}/samples/{methodId}', [AuditWorkflowApiController::class, 'updateSampleMethod'])->middleware('module.permission:audit,can_edit,audit.smkp.method');
    Route::delete('/bundles/{id}/criteria/{subId}/samples/{methodId}', [AuditWorkflowApiController::class, 'destroySampleMethod'])->middleware('module.permission:audit,can_edit,audit.smkp.method');
    Route::put('/bundles/{id}/conformance', [AuditWorkflowApiController::class, 'updateConformance'])->middleware('module.permission:audit,can_edit,audit.smkp.conformance');
    Route::get('/bundles/{id}/conformances', [AuditWorkflowApiController::class, 'getConformances'])->middleware('module.permission:audit,can_view,audit.smkp.conformance');
    Route::put('/bundles/{id}/fix-recommendation', [AuditWorkflowApiController::class, 'updateFixRecommendation'])->middleware('module.permission:audit,can_edit,audit.smkp.fix');

    // Ekspor PDF & Word (FIX-019 UAT): {doc} = plan|schedule|report|method, {format} = pdf|doc
    Route::get('/bundles/{id}/export/{doc}/{format}', [AuditExportApiController::class, 'export'])->middleware('module.permission:audit,can_view,audit.smkp');

    // Generic upload-documents: notice-letter | response-audit | report-result | opening-attendance | closing-attendance | another-attachment
    Route::get('/bundles/{id}/docs/{kind}', [AuditDocumentApiController::class, 'index'])->middleware('module.permission:audit,can_view,audit.smkp');
    Route::post('/bundles/{id}/docs/{kind}', [AuditDocumentApiController::class, 'store'])->middleware('module.permission:audit,can_create,audit.smkp');
    Route::delete('/bundles/{id}/docs/{kind}/{docId}', [AuditDocumentApiController::class, 'destroy'])->middleware('module.permission:audit,can_delete,audit.smkp');
    Route::get('/bundles/{id}/docs/{kind}/{docId}/preview', [AuditDocumentApiController::class, 'preview'])->middleware('module.permission:audit,can_view,audit.smkp');
    Route::get('/bundles/{id}/docs/{kind}/{docId}/download', [AuditDocumentApiController::class, 'download'])->middleware('module.permission:audit,can_view,audit.smkp');

    // Glossary
    Route::get('/glossaries', [AuditDocumentApiController::class, 'indexGlossary'])->middleware('module.permission:audit,can_view,audit.glossary');
    Route::post('/glossaries', [AuditDocumentApiController::class, 'storeGlossary'])->middleware('module.permission:audit,can_create,audit.glossary');
    Route::delete('/glossaries/{docId}', [AuditDocumentApiController::class, 'destroyGlossary'])->middleware('module.permission:audit,can_delete,audit.glossary');
    Route::get('/glossaries/{docId}/download', [AuditDocumentApiController::class, 'downloadGlossary']);
    Route::get('/glossaries/{docId}/preview', [AuditDocumentApiController::class, 'previewGlossary']);

    // Mandays
    Route::get('/mandays', [AuditMasterApiController::class, 'indexMandays'])->middleware('module.permission:audit,can_view,audit.mandays');
    Route::post('/mandays', [AuditMasterApiController::class, 'storeMandays'])->middleware('module.permission:audit,can_create,audit.mandays');
    Route::put('/mandays/{id}', [AuditMasterApiController::class, 'updateMandays'])->middleware('module.permission:audit,can_edit,audit.mandays');
    Route::delete('/mandays/{id}', [AuditMasterApiController::class, 'destroyMandays'])->middleware('module.permission:audit,can_delete,audit.mandays');

    // Locations (SMKP)
    Route::get('/bundles/{id}/locations', [AuditMasterApiController::class, 'indexLocations'])->middleware('module.permission:audit,can_view,audit.smkp.location');
    Route::post('/bundles/{id}/locations', [AuditMasterApiController::class, 'storeLocation'])->middleware('module.permission:audit,can_create,audit.smkp.location');
    Route::put('/bundles/{id}/locations/{locId}', [AuditMasterApiController::class, 'updateLocation'])->middleware('module.permission:audit,can_edit,audit.smkp.location');
    Route::delete('/bundles/{id}/locations/{locId}', [AuditMasterApiController::class, 'destroyLocation'])->middleware('module.permission:audit,can_delete,audit.smkp.location');

    // Implementation report (SMKP)
    Route::get('/bundles/{id}/report', [AuditWorkflowApiController::class, 'getReport'])->middleware('module.permission:audit,can_view,audit.smkp.report');
    Route::put('/bundles/{id}/report', [AuditWorkflowApiController::class, 'updateReport'])->middleware('module.permission:audit,can_edit,audit.smkp.report');
});
