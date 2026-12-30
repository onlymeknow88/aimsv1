<?php

namespace Modules\Audit\Enums;

enum AuditMethodKind: string
{
    case Interview = 'Wawancara';
    case Observation = 'Observasi';
    case DocumentReview = 'Tinjauan Dokumen';
    case NA = 'N/A';
}
