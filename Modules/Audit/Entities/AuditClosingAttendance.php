<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditClosingAttendance extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_closing_attendances';

    protected $fillable = ['audit_id', 'original_name', 'url', 'blob_url', 'size', 'status'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
