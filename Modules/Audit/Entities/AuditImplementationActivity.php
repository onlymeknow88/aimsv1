<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditImplementationActivity extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_implementation_activities';

    protected $fillable = ['audit_id'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function details()
    {
        return $this->hasMany(AuditImplementationActivityDetail::class, 'audit_implementation_activity_id');
    }
}
