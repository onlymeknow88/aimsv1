<?php

namespace Modules\FieldLeadership\App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FieldLeadershipTemplateExport implements WithMultipleSheets
{
    protected array $metaCounts;

    public function __construct(array $metaCounts = [])
    {
        $this->metaCounts = $metaCounts;
    }

    public function sheets(): array
    {
        $refSheet = new FieldLeadershipTemplateReferenceSheet();
        $counts = $refSheet->getCounts();

        return [
            new FieldLeadershipTemplateMainSheet($counts),
            $refSheet,
        ];
    }
}
