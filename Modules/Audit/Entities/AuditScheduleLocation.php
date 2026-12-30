<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class AuditScheduleLocation extends Pivot
{
    use HasUuids;

    protected $table = 'audit_schedule_locations';

    public $incrementing = false;

    protected $keyType = 'string';
}
