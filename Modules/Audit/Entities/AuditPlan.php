<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditPlan extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_plans';

    protected $fillable = ['audit_id', 'status'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function detail()
    {
        return $this->hasOne(AuditPlanDetail::class, 'audit_plan_id');
    }
}
