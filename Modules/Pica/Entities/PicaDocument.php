<?php

namespace Modules\Pica\Entities;

use App\Models\AreaLocation;
use App\Models\AreaManager;
use App\Models\Company;
use App\Models\Section;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PicaDocument extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'identity_id',
        'source',
        'source_id',
        'type',
        'date',
        'ccow_id',
        'company_id',
        'department_id',
        'section_id',
        'location_id',
        'location_detail',
        'company_detail',
        'pja_id',
        'pjo_id',
        'auditor',
        'non_compliance',
        'non_compliance_root_cause',
        'corrective_action',
        'target_settlement_date',
        'settlement_date',
        'remarks',
        'requested',
        'rejected_by_stage',
        'published',
        'status',
        'created_by',
    ];

    protected $casts = [
        'date'                   => 'date',
        'target_settlement_date' => 'date',
        'settlement_date'        => 'date',
    ];

    protected $appends = ['is_overdue', 'auditor_name'];

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    public function ccow()
    {
        return $this->belongsTo(Company::class, 'ccow_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function areaLocation()
    {
        return $this->belongsTo(AreaLocation::class, 'location_id');
    }

    public function pja()
    {
        return $this->belongsTo(AreaManager::class, 'pja_id');
    }

    public function pjo()
    {
        return $this->belongsTo(User::class, 'pjo_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activities()
    {
        return $this->hasMany(PicaActivity::class, 'pica_id');
    }

    public function picaFiles()
    {
        return $this->hasMany(PicaFile::class, 'pica_id');
    }

    public function auditors()
    {
        return $this->hasMany(PicaAuditor::class, 'pica_id');
    }

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    public function getIsOverdueAttribute(): bool
    {
        if (! $this->target_settlement_date) {
            return false;
        }
        if (in_array($this->status, ['Closed', 'Draft'])) {
            return false;
        }
        return Carbon::parse($this->target_settlement_date)->isPast();
    }

    public function getAuditorNameAttribute(): ?string
    {
        if ($this->auditor) {
            return $this->auditor;
        }
        // Fallback ke relasi multi-auditor jika kolom legacy kosong
        if ($this->relationLoaded('auditors') && $this->auditors->isNotEmpty()) {
            return $this->auditors->map(fn($a) => $a->user?->name ?? $a->name)->filter()->implode(', ');
        }
        if (!$this->relationLoaded('auditors') && $this->auditors()->exists()) {
            return $this->auditors()->pluck('name')->filter()->implode(', ');
        }
        return $this->pjo?->name
            ?? $this->pja?->user?->name
            ?? null;
    }

    // -------------------------------------------------------------------------
    // Scopes & Filter Helpers
    // -------------------------------------------------------------------------

    /**
     * Normalisasi input ID bertipe array atau string comma-separated menjadi list unik non-kosong.
     */
    public static function parseIdList(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), $items),
            fn ($v) => $v !== ''
        )));
    }

    /**
     * Filter dokumen PICA berdasarkan location_id dan/atau multi-departemen (department_ids).
     */
    public function scopeFilterByLocationAndDepartments($query, ?string $locationId, mixed $departmentIds)
    {
        $cleanLocation = trim((string) ($locationId ?? ''));
        if ($cleanLocation !== '') {
            $query->where('location_id', $cleanLocation);
        }

        $deptIds = self::parseIdList($departmentIds);
        if (count($deptIds) === 1) {
            $query->where('department_id', $deptIds[0]);
        } elseif (count($deptIds) > 1) {
            $query->whereIn('department_id', $deptIds);
        }

        return $query;
    }
}
