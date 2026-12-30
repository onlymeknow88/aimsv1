<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EmpDbSyncService;
use Inertia\Inertia;
use Inertia\Response;

class SyncEmpDbController extends Controller
{
    /**
     * Render the Backoffice Sync EMPDB page.
     */
    public function index(EmpDbSyncService $syncService): Response
    {
        $config = $syncService->getConfig();

        return Inertia::render('Admin/SyncEmpDb/Index', [
            'initialConfig' => $config,
        ]);
    }
}
