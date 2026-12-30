<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMasterCriteria extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_master_criteria';

    protected $fillable = ['audit_category', 'title', 'subtitle', 'element_value'];

    public function subCriteria()
    {
        return $this->hasMany(AuditMasterSubCriteria::class, 'audit_master_criteria_id');
    }
}
