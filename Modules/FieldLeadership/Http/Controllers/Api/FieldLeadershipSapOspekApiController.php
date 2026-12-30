<?php

namespace Modules\FieldLeadership\Http\Controllers\Api;

use Illuminate\Http\Request;

/**
 * Controller pembungkus untuk realisasi OSPEK agar endpoint legacy
 * `/api/field-leadership/sap/ospek` tetap berfungsi 100% kompatibel.
 */
class FieldLeadershipSapOspekApiController extends FieldLeadershipSapRealisasiApiController
{
    public function matrix(Request $request, ?string $program = null)
    {
        return parent::matrix($request, $program ?? 'ospek');
    }

    public function update(Request $request, ?string $program = null)
    {
        return parent::update($request, $program ?? 'ospek');
    }

    public function bulkUpdate(Request $request, ?string $program = null)
    {
        return parent::bulkUpdate($request, $program ?? 'ospek');
    }
}
