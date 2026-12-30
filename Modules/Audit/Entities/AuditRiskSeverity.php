<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditRiskSeverity extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_risk_severities';

    protected $fillable = ['name'];

    public function manDays()
    {
        return $this->belongsToMany(AuditManDays::class, 'audit_man_days_risk_severity', 'audit_risk_severity_id', 'audit_man_days_id')
            ->withPivot('value');
    }
}
