<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditSubCriteriaPoint extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_sub_criteria_points';

    protected $fillable = ['audit_sub_criteria_id', 'point', 'tooltip'];

    public function subCriteria()
    {
        return $this->belongsTo(AuditSubCriteria::class, 'audit_sub_criteria_id');
    }
}
