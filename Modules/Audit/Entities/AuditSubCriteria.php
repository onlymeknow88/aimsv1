<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditSubCriteria extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_sub_criteria';

    protected $fillable = [
        'audit_criteria_id',
        'parent_id',
        'title',
        'max_point',
        'point',
        'target_point',
        'has_point',
        'excluded',
        'is_critical',
        'is_critical_done',
        'status',
        'description',
        'system_references',
        'current_system_verification',
    ];

    protected $casts = [
        'excluded' => 'boolean',
        'is_critical' => 'boolean',
        'is_critical_done' => 'boolean',
        'has_point' => 'boolean',
    ];

    public function criteria()
    {
        return $this->belongsTo(AuditCriteria::class, 'audit_criteria_id');
    }

    public function parent()
    {
        return $this->belongsTo(AuditSubCriteria::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(AuditSubCriteria::class, 'parent_id')->where('excluded', false);
    }

    public function allChildren()
    {
        return $this->hasMany(AuditSubCriteria::class, 'parent_id');
    }

    public function points()
    {
        return $this->hasMany(AuditSubCriteriaPoint::class, 'audit_sub_criteria_id');
    }

    public function locations()
    {
        return $this->hasMany(AuditSubCriteriaLocation::class, 'audit_sub_criteria_id');
    }

    public function confirmance()
    {
        return $this->hasOne(AuditCriteriaConfirmance::class, 'audit_sub_criteria_id');
    }

    public function nonConfirmance()
    {
        return $this->hasOne(AuditCriteriaNonConfirmance::class, 'audit_sub_criteria_id');
    }

    public function sampleMethods()
    {
        return $this->belongsToMany(AuditMethod::class, 'audit_sub_criteria_sample_methods', 'audit_sub_criteria_id', 'audit_method_id')
            ->withPivot('sample');
    }
}
