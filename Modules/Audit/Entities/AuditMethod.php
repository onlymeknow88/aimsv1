<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMethod extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_methods';

    protected $fillable = ['name'];

    public function subCriteria()
    {
        return $this->belongsToMany(AuditSubCriteria::class, 'audit_sub_criteria_sample_methods', 'audit_method_id', 'audit_sub_criteria_id')
            ->withPivot('sample');
    }
}
