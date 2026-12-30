<?php

namespace Modules\DashboardPortal\app\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Models\Company;

class SafetyPerformance extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'dashboard_safety_performance';

    protected $fillable = [
        'user_id', 'ccow_id', 'visible', 'month',
        'aifr', 'aifr_ytd',
        'ainfr', 'ainfr_ytd',
        'lti_fr', 'lti_fr_ytd',
        'lti_sr', 'lti_sr_ytd',
    ];

    protected $casts = [
        'aifr'       => 'float',
        'aifr_ytd'   => 'float',
        'ainfr'      => 'float',
        'ainfr_ytd'  => 'float',
        'lti_fr'     => 'float',
        'lti_fr_ytd' => 'float',
        'lti_sr'     => 'float',
        'lti_sr_ytd' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ccow(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'ccow_id');
    }
}
