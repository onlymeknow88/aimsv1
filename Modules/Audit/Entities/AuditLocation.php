<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLocation extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_locations';

    protected $fillable = ['audit_id', 'location'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
