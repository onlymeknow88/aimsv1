<?php

namespace Modules\Audit\Enums;

enum AuditType: string
{
    case Internal = 'Audit Internal';
    case External = 'Audit External';
}
