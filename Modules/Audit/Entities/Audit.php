<?php

namespace Modules\Audit\Entities;

use App\Models\Company;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audits';

    protected $fillable = [
        'audit_category',
        'company_id',
        'audit_number',
        'audit_type',
        'title',
        'smk3_level',
        'smk3_level_text',
        'start_at',
        'end_at',
        'status',
        'created_by',
    ];

    protected $casts = [
        'start_at' => 'date',
        'end_at' => 'date',
    ];

    protected $appends = ['smk3_level_text'];

    public function getSmk3LevelTextAttribute(): ?string
    {
        return match ((string) ($this->attributes['smk3_level'] ?? '')) {
            '1' => 'Tingkat Awal',
            '2' => 'Tingkat Transisi',
            '3' => 'Tingkat Lanjutan',
            default => null,
        };
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function auditors()
    {
        return $this->hasMany(AuditTeam::class, 'audit_id');
    }

    public function evaluators()
    {
        return $this->hasMany(AuditEvaluator::class, 'audit_id');
    }

    public function noticeLetters()
    {
        return $this->hasMany(AuditNoticeLetter::class, 'audit_id');
    }

    public function openingAttendances()
    {
        return $this->hasMany(AuditOpeningAttendance::class, 'audit_id');
    }

    public function closingAttendances()
    {
        return $this->hasMany(AuditClosingAttendance::class, 'audit_id');
    }

    public function responseAudits()
    {
        return $this->hasMany(AuditResponseAudit::class, 'audit_id');
    }

    public function reportResults()
    {
        return $this->hasMany(AuditReportResult::class, 'audit_id');
    }

    public function anotherAttachments()
    {
        return $this->hasMany(AuditAnotherAttachment::class, 'audit_id');
    }

    public function locations()
    {
        return $this->hasMany(AuditLocation::class, 'audit_id');
    }

    public function auditPlan()
    {
        return $this->hasOne(AuditPlan::class, 'audit_id');
    }

    public function implementationActivity()
    {
        return $this->hasOne(AuditImplementationActivity::class, 'audit_id');
    }

    public function criteriaModule()
    {
        return $this->hasOne(AuditCriteriaModule::class, 'audit_id');
    }

    public function implementationReport()
    {
        return $this->hasOne(AuditImplementationReportModule::class, 'audit_id');
    }
}
