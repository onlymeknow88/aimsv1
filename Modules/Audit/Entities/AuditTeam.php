<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditTeam extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_teams';

    protected $fillable = ['audit_id', 'audit_team_role_id', 'name', 'registration_number'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function role()
    {
        return $this->belongsTo(AuditTeamRole::class, 'audit_team_role_id');
    }
}
