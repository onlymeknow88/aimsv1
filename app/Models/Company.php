<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_name',
        'document_code',
        'address',
        'email',
        'phone_number',
        'type',
        'ccow_id',
        'contractor_id',
        'subcontractor_id',
        'subsubcontractor_id',
        'parent_company_id',
        'user_id',
    ];

    public function ccow()
    {
        return $this->belongsTo(Company::class, 'ccow_id');
    }

    public function contractor()
    {
        return $this->belongsTo(Company::class, 'contractor_id');
    }

    public function subcontractor()
    {
        return $this->belongsTo(Company::class, 'subcontractor_id');
    }

    public function subsubcontractor()
    {
        return $this->belongsTo(Company::class, 'subsubcontractor_id');
    }

    public function parentCompany()
    {
        return $this->ccow();
    }

    public function getParentCompanyIdAttribute()
    {
        return $this->attributes['ccow_id'] ?? null;
    }

    public function setParentCompanyIdAttribute($value)
    {
        $this->attributes['ccow_id'] = $value;
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function departments()
    {
        return $this->hasMany(Department::class, 'company_id');
    }
}
