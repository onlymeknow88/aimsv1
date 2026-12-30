<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMasterSubCriteriaPoint extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_master_sub_criteria_points';

    protected $fillable = ['audit_master_sub_criteria_id', 'point', 'tooltip'];

    public function subCriteria()
    {
        return $this->belongsTo(AuditMasterSubCriteria::class, 'audit_master_sub_criteria_id');
    }
}
