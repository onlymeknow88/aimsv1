<?php

namespace Modules\Audit\Entities;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditGlossary extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'audit_glossaries';

    protected $fillable = ['audit_category', 'document_name', 'file', 'blob_url', 'size', 'created_by'];

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function scopeCategory($query, string $category)
    {
        return $query->where('audit_category', $category);
    }
}
