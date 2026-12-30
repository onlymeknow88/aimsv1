<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditCriteriaModule extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_criteria_modules';

    protected $fillable = ['audit_id'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function criteria()
    {
        return $this->hasMany(AuditCriteria::class, 'audit_criteria_module_id');
    }
}
