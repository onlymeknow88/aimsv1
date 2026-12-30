<?php

namespace Modules\Audit\Enums;

enum AuditCategory: string
{
    case SMKP = 'SMKP';
    case SMK3 = 'SMK3';
    case ISO45001 = 'ISO45001';
    case ISO9001 = 'ISO9001';
    case ISO14001 = 'ISO14001';
}
