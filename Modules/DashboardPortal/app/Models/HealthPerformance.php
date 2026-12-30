<?php

namespace Modules\DashboardPortal\app\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Models\Company;

class HealthPerformance extends Model
{
    use HasUuids, SoftDeletes, HasFactory;

    protected $table = 'dashboard_health_performance';

    protected $fillable = [
        'user_id', 'ccow_id', 'visible', 'month',
        'rkk', 'rkk_ytd',
        'cmr', 'cmr_ytd',
        'mmr', 'mmr_ytd',
        'ssr', 'ssr_ytd',
        'asr', 'asr_ytd',
    ];

    protected $casts = [
        'rkk'     => 'float',
        'rkk_ytd' => 'float',
        'cmr'     => 'float',
        'cmr_ytd' => 'float',
        'mmr'     => 'float',
        'mmr_ytd' => 'float',
        'ssr'     => 'float',
        'ssr_ytd' => 'float',
        'asr'     => 'float',
        'asr_ytd' => 'float',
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
