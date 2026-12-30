<?php

namespace App\Http\Controllers\Admin\Api;

use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AdminActivityLogService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    /**
     * API: List companies (paginated, searchable).
     */
    public function index(Request $request)
    {
        try {
            $limit  = $request->query('limit', 10);
            $search = $request->query('search', '');

            $query = Company::with([
                'manager',
                'ccow',
                'contractor',
                'subcontractor',
                'subsubcontractor',
                'parentCompany',
            ]);

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                      ->orWhere('document_code', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('type', 'like', "%{$search}%");
                });
            }

            $companies = $query->orderBy('company_name')->paginate($limit);

            return ResponseFormatter::success($companies, 'Companies retrieved successfully');
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error retrieving companies: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Create a new company.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'company_name'         => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('companies', 'company_name')->whereNull('deleted_at'),
                ],
                'document_code'        => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('companies', 'document_code')->whereNull('deleted_at'),
                ],
                'address'              => 'nullable|string',
                'email'                => 'nullable|email|max:255',
                'phone_number'         => 'nullable|string|max:50',
                'type'                 => 'nullable|string|max:100',
                'ccow_id'              => 'nullable|exists:companies,id',
                'contractor_id'        => 'nullable|exists:companies,id',
                'subcontractor_id'     => 'nullable|exists:companies,id',
                'subsubcontractor_id'  => 'nullable|exists:companies,id',
                'parent_company_id'    => 'nullable|exists:companies,id',
                'user_id'              => 'nullable|exists:users,id',
            ]);

            // Normalisasi empty strings pada foreign key menjadi null
            $foreignKeys = ['ccow_id', 'contractor_id', 'subcontractor_id', 'subsubcontractor_id', 'user_id', 'parent_company_id'];
            foreach ($foreignKeys as $fk) {
                if (array_key_exists($fk, $validated) && $validated[$fk] === '') {
                    $validated[$fk] = null;
                }
            }

            if (empty($validated['ccow_id']) && !empty($validated['parent_company_id'])) {
                $validated['ccow_id'] = $validated['parent_company_id'];
            }
            unset($validated['parent_company_id']);

            $company = Company::create($validated);

            AdminActivityLogService::log(
                action: 'create',
                resource: 'Company',
                resourceId: $company->id,
                description: "Membuat company baru '{$company->company_name}'",
                newData: $company->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($company, 'Company created successfully');
        } catch (ValidationException $e) {
            return ResponseFormatter::error($e->validator->errors(), 422);
        } catch (\Exception $e) {
            Log::error('Error creating company: ' . $e->getMessage(), ['exception' => $e]);
            return ResponseFormatter::error('Error creating company: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Update an existing company.
     */
    public function update(Request $request, $id)
    {
        try {
            $company = Company::findOrFail($id);
            $oldData = $company->toArray();

            $validated = $request->validate([
                'company_name'         => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('companies', 'company_name')->ignore($id)->whereNull('deleted_at'),
                ],
                'document_code'        => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('companies', 'document_code')->ignore($id)->whereNull('deleted_at'),
                ],
                'address'              => 'nullable|string',
                'email'                => 'nullable|email|max:255',
                'phone_number'         => 'nullable|string|max:50',
                'type'                 => 'nullable|string|max:100',
                'ccow_id'              => 'nullable|exists:companies,id',
                'contractor_id'        => 'nullable|exists:companies,id',
                'subcontractor_id'     => 'nullable|exists:companies,id',
                'subsubcontractor_id'  => 'nullable|exists:companies,id',
                'parent_company_id'    => 'nullable|exists:companies,id',
                'user_id'              => 'nullable|exists:users,id',
            ]);

            // Normalisasi empty strings pada foreign key menjadi null
            $foreignKeys = ['ccow_id', 'contractor_id', 'subcontractor_id', 'subsubcontractor_id', 'user_id', 'parent_company_id'];
            foreach ($foreignKeys as $fk) {
                if (array_key_exists($fk, $validated) && $validated[$fk] === '') {
                    $validated[$fk] = null;
                }
            }

            if (!array_key_exists('ccow_id', $validated) && array_key_exists('parent_company_id', $validated)) {
                $validated['ccow_id'] = $validated['parent_company_id'];
            }
            unset($validated['parent_company_id']);

            $company->update($validated);

            AdminActivityLogService::log(
                action: 'update',
                resource: 'Company',
                resourceId: $company->id,
                description: "Memperbarui company '{$company->company_name}'",
                oldData: $oldData,
                newData: $company->fresh()->toArray(),
                request: $request,
            );

            return ResponseFormatter::success($company, 'Company updated successfully');
        } catch (ModelNotFoundException $e) {
            return ResponseFormatter::error('Perusahaan tidak ditemukan.', 404);
        } catch (ValidationException $e) {
            return ResponseFormatter::error($e->validator->errors(), 422);
        } catch (\Exception $e) {
            Log::error('Error updating company: ' . $e->getMessage(), ['exception' => $e]);
            return ResponseFormatter::error('Error updating company: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Delete a company.
     */
    public function destroy(Request $request, $id)
    {
        try {
            $company = Company::findOrFail($id);
            $oldData = $company->toArray();
            $company->delete();

            AdminActivityLogService::log(
                action: 'delete',
                resource: 'Company',
                resourceId: (string) $id,
                description: "Menghapus company '{$oldData['company_name']}'",
                oldData: $oldData,
                request: $request,
            );

            return ResponseFormatter::success(null, 'Company deleted successfully');
        } catch (ModelNotFoundException $e) {
            return ResponseFormatter::error('Perusahaan tidak ditemukan.', 404);
        } catch (\Exception $e) {
            return ResponseFormatter::error('Error deleting company: ' . $e->getMessage(), 500);
        }
    }
}
