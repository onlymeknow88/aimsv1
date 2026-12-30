<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditCategory extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_categories';

    protected $fillable = ['name'];
}
