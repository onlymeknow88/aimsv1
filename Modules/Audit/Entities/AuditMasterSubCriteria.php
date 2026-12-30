<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMasterSubCriteria extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_master_sub_criteria';

    protected $fillable = [
        'audit_master_criteria_id', 'parent_id', 'title',
        'has_point', 'max_point', 'target_point', 'smk3_level',
    ];

    protected $casts = ['has_point' => 'boolean'];

    public function criteria()
    {
        return $this->belongsTo(AuditMasterCriteria::class, 'audit_master_criteria_id');
    }

    public function parent()
    {
        return $this->belongsTo(AuditMasterSubCriteria::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(AuditMasterSubCriteria::class, 'parent_id');
    }

    public function listPoints()
    {
        return $this->hasMany(AuditMasterSubCriteriaPoint::class, 'audit_master_sub_criteria_id');
    }
}
