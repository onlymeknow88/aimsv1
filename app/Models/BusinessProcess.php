<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessProcess extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'business_processes';

    protected $fillable = [
        'head_id',
        'code',
        'document_code',
        'name',
    ];

    public function head()
    {
        return $this->belongsTo(Employee::class, 'head_id', 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'head_id', 'id');
    }
}
