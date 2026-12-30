<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditImplementationActivityDetail extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_implementation_activity_details';

    protected $fillable = ['audit_implementation_activity_id', 'date'];

    protected $casts = ['date' => 'date'];

    public function activity()
    {
        return $this->belongsTo(AuditImplementationActivity::class, 'audit_implementation_activity_id');
    }

    public function schedules()
    {
        return $this->hasMany(AuditImplementationActivityDetailSchedule::class, 'audit_implementation_activity_detail_id');
    }
}
