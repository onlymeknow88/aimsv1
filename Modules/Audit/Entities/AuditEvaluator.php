<?php

namespace Modules\Audit\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditEvaluator extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_evaluators';

    protected $fillable = ['audit_id', 'user_id'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
