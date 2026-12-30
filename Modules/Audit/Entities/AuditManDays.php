<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditManDays extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_man_days';

    protected $fillable = ['minimum_people', 'maximum_people'];

    public function severities()
    {
        return $this->belongsToMany(AuditRiskSeverity::class, 'audit_man_days_risk_severity', 'audit_man_days_id', 'audit_risk_severity_id')
            ->withPivot('value')
            ->orderBy('name');
    }
}
