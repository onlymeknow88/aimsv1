<?php

namespace Modules\Pica\App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PicaTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new PicaTemplateMainSheet(),
            new PicaTemplateReferenceSheet(),
        ];
    }
}
