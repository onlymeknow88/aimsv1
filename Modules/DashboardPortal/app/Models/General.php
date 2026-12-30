<?php

namespace Modules\DashboardPortal\app\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class General extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $table = 'dashboard_general';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'project_to_date',
        'project_to_date_mark',
        'manhours',
        'manhours_mark',
        'manhours_ytd',
        'manhours_ytd_mark',
        'manhours_mtd',
        'manhours_mtd_mark',
        'day_after_last_lti',
        'day_after_last_lti_mark',
        'day_after_last_lti_ytd',
        'day_after_last_lti_ytd_mark',
        'day_after_last_lti_mtd',
        'day_after_last_lti_mtd_mark',
        'manpower',
        'manpower_mark',
        'manpower_ytd',
        'manpower_ytd_mark',
        'manpower_mtd',
        'manpower_mtd_mark',
    ];

    protected $casts = [
        'project_to_date'        => 'integer',
        'manhours'               => 'integer',
        'manhours_ytd'           => 'integer',
        'manhours_mtd'           => 'integer',
        'day_after_last_lti'     => 'integer',
        'day_after_last_lti_ytd' => 'integer',
        'day_after_last_lti_mtd' => 'integer',
        'manpower'               => 'integer',
        'manpower_ytd'           => 'integer',
        'manpower_mtd'           => 'integer',
    ];

    /**
     * Get the user who last updated this record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}