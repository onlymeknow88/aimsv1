<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Model;

class AuditManDaysRiskSeverity extends Model
{
    protected $table = 'audit_man_days_risk_severity';

    public $timestamps = false;

    protected $fillable = ['audit_man_days_id', 'audit_risk_severity_id', 'value'];
}
