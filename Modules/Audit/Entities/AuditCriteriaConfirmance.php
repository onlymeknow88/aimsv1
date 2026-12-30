<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditCriteriaConfirmance extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_criteria_confirmances';

    protected $fillable = [
        'audit_sub_criteria_id',
        'audit_team_id',
        'auditor_date',
        'auditee',
        'auditee_date',
        'fix_recommendation',
    ];

    protected $casts = ['auditor_date' => 'date', 'auditee_date' => 'date'];

    public function subCriteria()
    {
        return $this->belongsTo(AuditSubCriteria::class, 'audit_sub_criteria_id');
    }

    public function team()
    {
        return $this->belongsTo(AuditTeam::class, 'audit_team_id');
    }
}
