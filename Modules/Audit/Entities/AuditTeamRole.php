<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditTeamRole extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_team_roles';

    protected $fillable = ['name'];

    public function teams()
    {
        return $this->hasMany(AuditTeam::class, 'audit_team_role_id');
    }
}
