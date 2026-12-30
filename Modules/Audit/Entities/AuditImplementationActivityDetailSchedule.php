<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditImplementationActivityDetailSchedule extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_implementation_activity_detail_schedules';

    protected $fillable = [
        'audit_implementation_activity_detail_id',
        'start_time',
        'end_time',
        'schedule_activity_type',
        'title',
        'description',
        'location',
        'method',
        'auditor',
        'auditee',
    ];

    public function detail()
    {
        return $this->belongsTo(AuditImplementationActivityDetail::class, 'audit_implementation_activity_detail_id');
    }

    public function auditors()
    {
        return $this->belongsToMany(AuditTeam::class, 'audit_schedule_auditors', 'schedule_id', 'audit_team_id');
    }

    public function subCriteria()
    {
        return $this->belongsToMany(AuditSubCriteria::class, 'audit_schedule_sub_criteria', 'schedule_id', 'audit_sub_criteria_id');
    }

    public function locations()
    {
        return $this->belongsToMany(AuditLocation::class, 'audit_schedule_locations', 'schedule_id', 'audit_location_id')
            ->using(AuditScheduleLocation::class);
    }
}
