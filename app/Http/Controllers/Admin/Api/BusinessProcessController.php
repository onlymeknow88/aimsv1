<?php

namespace App\Http\Controllers\Admin\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\BusinessProcess;
use App\Services\AdminActivityLogService;
use Illuminate\Http\Request;

class BusinessProcessController extends Controller
{
    /**
     * API: List business processes (paginated, searchable).
     */
    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');

            $query = BusinessProcess::with([
                'head:id,name,user_id',
                'head.user:id,name,email',
                'user:id,name,email'
            ]);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('document_code', 'like', "%{$search}%");
                });
            }

            $businessProcesses = $query->orderBy('name')->paginate($limit);

            return ResponseFormatter::success($businessProcesses, 'Business processes retrieved successfully');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Get master data (users list for head_id dropdown).
     */
    public function masterData()
    {
        try {
            $users = \App\Models\User::orderBy('name')->get(['id', 'name', 'email']);
            return ResponseFormatter::success([
                'users' => $users
            ], 'Master data retrieved successfully');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Create a new business process.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255|unique:business_processes,name',
            'code'          => 'nullable|string|max:50|unique:business_processes,code',
            'document_code' => 'nullable|string|max:50|unique:business_processes,document_code',
            'head_id'       => 'nullable|exists:users,id',
        ]);

        try {
            $bp = BusinessProcess::create($validated);

            AdminActivityLogService::log(
                action: 'create',
                resource: 'BusinessProcess',
                resourceId: $bp->id,
                description: "Membuat bisnis proses baru '{$bp->name}'",
                newData: $bp->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($bp, 'Bisnis proses berhasil dibuat.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal membuat bisnis proses: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Update an existing business process.
     */
    public function update(Request $request, $id)
    {
        $bp = BusinessProcess::find($id);
        if (!$bp) {
            return ResponseFormatter::error('Bisnis proses tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255|unique:business_processes,name,' . $id,
            'code'          => 'nullable|string|max:50|unique:business_processes,code,' . $id,
            'document_code' => 'nullable|string|max:50|unique:business_processes,document_code,' . $id,
            'head_id'       => 'nullable|exists:users,id',
        ]);

        $oldData = $bp->toArray();

        try {
            $bp->update($validated);

            AdminActivityLogService::log(
                action: 'update',
                resource: 'BusinessProcess',
                resourceId: $bp->id,
                description: "Memperbarui bisnis proses '{$bp->name}'",
                oldData: $oldData,
                newData: $bp->fresh()->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($bp, 'Bisnis proses berhasil diperbarui.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal memperbarui bisnis proses: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Delete a business process.
     */
    public function destroy(Request $request, $id)
    {
        $bp = BusinessProcess::find($id);
        if (!$bp) {
            return ResponseFormatter::error('Bisnis proses tidak ditemukan.', 404);
        }

        $oldData = $bp->toArray();

        try {
            $bp->delete();

            AdminActivityLogService::log(
                action: 'delete',
                resource: 'BusinessProcess',
                resourceId: (string) $id,
                description: "Menghapus bisnis proses '{$oldData['name']}'",
                oldData: $oldData,
                request: $request,
            );

            return ResponseFormatter::success(null, 'Bisnis proses berhasil dihapus.');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Gagal menghapus bisnis proses: ' . $e->getMessage(), 500);
        }
    }
}
