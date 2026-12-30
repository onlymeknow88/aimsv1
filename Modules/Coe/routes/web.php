<?php

use Illuminate\Support\Facades\Route;
use Modules\Coe\Http\Controllers\CoeController;

// Public CoE Routes
Route::middleware(['web'])->prefix('coe')->group(function () {
    Route::get('/calendar', [CoeController::class, 'calendarIndex'])->name('coe.calendar');
});

// Protected CoE Routes
Route::middleware(['web', 'auth'])->prefix('coe')->group(function () {
    Route::get('/', [CoeController::class, 'dashboardIndex'])
        ->middleware('module.permission:calender-of-event-coe,can_view,calender-of-event-coe.dashboard')
        ->name('coe.dashboard');

    Route::get('/categories', [CoeController::class, 'categoryIndex'])
        ->middleware('module.permission:calender-of-event-coe,can_view,calender-of-event-coe.categories')
        ->name('coe.categories');

    Route::get('/list', [CoeController::class, 'listIndex'])
        ->middleware('module.permission:calender-of-event-coe,can_view,calender-of-event-coe.list')
        ->name('coe.list');

    Route::get('/events/download-template', [CoeController::class, 'downloadTemplate'])
        ->name('coe.events.template');
});
