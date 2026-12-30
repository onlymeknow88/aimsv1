<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditCriteria extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_criteria';

    protected $fillable = ['audit_criteria_module_id', 'title', 'element_value'];

    public function module()
    {
        return $this->belongsTo(AuditCriteriaModule::class, 'audit_criteria_module_id');
    }

    public function subCriteria()
    {
        return $this->hasMany(AuditSubCriteria::class, 'audit_criteria_id')->where('excluded', false)->whereNull('parent_id');
    }

    public function allSubCriteria()
    {
        return $this->hasMany(AuditSubCriteria::class, 'audit_criteria_id');
    }
}
