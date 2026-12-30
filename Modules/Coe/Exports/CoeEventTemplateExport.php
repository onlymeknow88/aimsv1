<?php

namespace Modules\Coe\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class CoeEventTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new CoeEventTemplateMainSheet(),
            new CoeEventTemplateReferenceSheet(),
        ];
    }
}
