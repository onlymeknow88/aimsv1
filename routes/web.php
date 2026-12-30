<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $widgetSettings = \DB::table('app_settings')
        ->where('id', 'like', 'widget_%')
        ->pluck('val', 'id')
        ->toArray();

    return Inertia::render('Dashboard/Dashboard', [
        'widgetSettings' => $widgetSettings
    ]);
})->middleware(['auth', '2fa'])->name('dashboard');

// ── News & Update pages (main dashboard widget) ──────────────────────────────
Route::get('/news', [\App\Http\Controllers\NewsController::class, 'index'])
    ->middleware(['auth', '2fa'])->name('news.index');
Route::get('/news/{id}', [\App\Http\Controllers\NewsController::class, 'show'])
    ->middleware(['auth', '2fa'])->name('news.show');

Route::middleware('admin.session')->group(function () {
    Route::get('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'login']);
    Route::post('/admin/logout', [\App\Http\Controllers\Admin\AdminLoginController::class, 'logout'])->name('admin.logout');

    Route::get('/admin/two-factor-challenge', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'show'])->name('admin.two-factor.show');
    Route::post('/admin/two-factor-challenge/otp', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'verifyOtp'])->name('admin.two-factor.otp');
    Route::post('/admin/two-factor-challenge/send-otp', [\App\Http\Controllers\Admin\AdminTwoFactorController::class, 'sendOtp'])->name('admin.two-factor.send-otp');
});

Route::middleware(['admin.session', 'auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['admin.session', 'auth:admin', 'admin.auth'])->prefix('admin')->group(function () {
    Route::get('/', function() {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');

    // Business Entities CRUD
    Route::get('/business-entities', [\App\Http\Controllers\Admin\BusinessEntityController::class, 'index'])->name('admin.business-entities');
    // Route::post('/business-entities', [\App\Http\Controllers\Admin\BusinessEntityController::class, 'store']);
    // Route::put('/business-entities/{id}', [\App\Http\Controllers\Admin\BusinessEntityController::class, 'update']);
    // Route::delete('/business-entities/{id}', [\App\Http\Controllers\Admin\BusinessEntityController::class, 'destroy']);

    // Roles & Permission Matrix Matrix CRUD
    Route::get('/role-permissions', [\App\Http\Controllers\RolePermissionController::class, 'index'])->name('admin.role-permissions');
    // Route::post('/role-permissions/update', [\App\Http\Controllers\RolePermissionController::class, 'update']);
    // Route::post('/role-permissions/bulk-update', [\App\Http\Controllers\RolePermissionController::class, 'bulkUpdate']);
    // Route::post('/role-permissions/roles', [\App\Http\Controllers\RolePermissionController::class, 'storeRole']);
    // Route::put('/role-permissions/roles/{id}', [\App\Http\Controllers\RolePermissionController::class, 'updateRole']);
    // Route::delete('/role-permissions/roles/{id}', [\App\Http\Controllers\RolePermissionController::class, 'destroyRole']);

    // Users & Employee CRUD
    Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('admin.users');
    Route::get('/users/download-template', [\App\Http\Controllers\Admin\UserController::class, 'downloadTemplate'])->name('admin.users.template');
    // Route::post('/users', [\App\Http\Controllers\Admin\UserController::class, 'store']);
    // Route::put('/users/{id}', [\App\Http\Controllers\Admin\UserController::class, 'update']);
    // Route::delete('/users/{id}', [\App\Http\Controllers\Admin\UserController::class, 'destroy']);

    // Companies CRUD
    Route::get('/companies', [\App\Http\Controllers\Admin\CompanyController::class, 'index'])->name('admin.companies');
    // Route::post('/companies', [\App\Http\Controllers\Admin\CompanyController::class, 'store']);
    // Route::put('/companies/{id}', [\App\Http\Controllers\Admin\CompanyController::class, 'update']);
    // Route::delete('/companies/{id}', [\App\Http\Controllers\Admin\CompanyController::class, 'destroy']);

    // Departments CRUD
    Route::get('/departments', [\App\Http\Controllers\Admin\DepartmentController::class, 'index'])->name('admin.departments');
    // Route::post('/departments', [\App\Http\Controllers\Admin\DepartmentController::class, 'store']);
    // Route::put('/departments/{id}', [\App\Http\Controllers\Admin\DepartmentController::class, 'update']);
    // Route::delete('/departments/{id}', [\App\Http\Controllers\Admin\DepartmentController::class, 'destroy']);

    // Business Processes CRUD
    Route::get('/business-processes', [\App\Http\Controllers\Admin\BusinessProcessController::class, 'index'])->name('admin.business-processes');

    // Sections CRUD
    Route::get('/sections', [\App\Http\Controllers\Admin\SectionController::class, 'index'])->name('admin.sections');
    // Route::post('/sections', [\App\Http\Controllers\Admin\SectionController::class, 'store']);
    // Route::put('/sections/{id}', [\App\Http\Controllers\Admin\SectionController::class, 'update']);
    // Route::delete('/sections/{id}', [\App\Http\Controllers\Admin\SectionController::class, 'destroy']);

    // AIMS Menu — Inertia Page
    Route::get('/aims-menu', [\App\Http\Controllers\Admin\AimsMenuController::class, 'index'])->name('admin.aims-menu');

    // AIMS Modules — Inertia Page
    Route::get('/modules', [\App\Http\Controllers\Admin\AimsModuleController::class, 'index'])->name('admin.modules');

    // Sync Employee DB — Inertia Page
    Route::get('/sync-empdb', [\App\Http\Controllers\Admin\SyncEmpDbController::class, 'index'])->name('admin.sync-empdb');

    // Login Logs — Inertia Page
    Route::get('/login-logs', function () {
        return Inertia::render('Admin/LoginLog/Index');
    })->name('admin.login-logs');

    // Activity Logs — Inertia Page
    Route::get('/activity-logs', function () {
        return Inertia::render('Admin/ActivityLog/Index');
    })->name('admin.activity-logs');

    // User Activity Logs — Inertia Page
    Route::get('/user-activity-logs', function () {
        return Inertia::render('Admin/UserActivityLog/Index');
    })->name('admin.user-activity-logs');

    // Office 365 Email Token & Cron Management Page
    Route::get('/office365-settings', [\App\Http\Controllers\Admin\Office365SettingController::class, 'index'])->name('admin.office365-settings');
    Route::get('/office365', [\App\Http\Controllers\Admin\Office365AuthController::class, 'index'])->name('admin.office365.index');
    Route::get('/office365/authorize/{id?}', [\App\Http\Controllers\Admin\Office365AuthController::class, 'authorizeO365'])->name('admin.office365.authorize');
    Route::post('/office365/{id}', [\App\Http\Controllers\Admin\Office365AuthController::class, 'update'])->name('admin.office365.update');
});

// ── Office 365 OAuth (sama seperti di proposal-api) ───────────────────────
Route::get('/getcode', [\App\Http\Controllers\Admin\Office365AuthController::class, 'authorizeO365'])
    ->name('office365.getcode');
Route::get('/office365', [\App\Http\Controllers\Admin\Office365AuthController::class, 'callback'])
    ->name('office365.callback');

require __DIR__.'/auth.php';
