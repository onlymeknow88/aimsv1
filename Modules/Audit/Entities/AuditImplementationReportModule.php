<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditImplementationReportModule extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_implementation_report_modules';

    protected $fillable = ['audit_id'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function detail()
    {
        return $this->hasOne(AuditImplementationReportDetail::class, 'audit_implementation_report_module_id');
    }
}
