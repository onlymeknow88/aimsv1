<?php

namespace Modules\DocumentSystem\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Document extends Model
{
    use HasUuids;

    const DRAFT = '2';
    const ACTIVE = '5';
    const EXPIRED = '7';
    const OBSOLETE = '8';

    protected $table = 'document_system_documents';

    protected $fillable = [
        'company_id',
        'business_process_id',
        'department_id',
        'department_code_id',
        'mapping_id',
        'module_id',
        'category_id',
        'area_manager_id',
        'user_id',
        'created_by',
        'related_document_id',
        'parent_document',
        'upload_type',
        'document_level',
        'status',
        'revision',
        'title',
        'description',
        'sop_number',
        'sop_add_win',
        'sop_add_form',
        'document_number',
        'prefix_code',
        'file_path',
        'uncontrolled_file_path',
        'uncontrolled_blob_url',
        'uncontrolled_blob_respon',
        'approved_by_crs',
        'approved_at_crs',
        'approved_by_dc_ims',
        'approved_at_dc_ims',
        'doc_created',
        'is_obsolate',
    ];

    protected $casts = [
        'doc_created'     => 'date',
        'is_obsolate'     => 'boolean',
        // Cast datetime agar diserialisasi ISO 8601 (UTC + "Z"), sehingga browser menampilkan jam WIB yang benar
        'approved_at_crs' => 'datetime',
        'approved_at_dc_ims' => 'datetime',
    ];

    public function mapping()
    {
        return $this->belongsTo(Mapping::class, 'mapping_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function relatedDocument()
    {
        return $this->belongsTo(Document::class, 'related_document_id');
    }

    public function parentDocument()
    {
        return $this->belongsTo(Document::class, 'parent_document');
    }

    public function childDocuments()
    {
        return $this->hasMany(Document::class, 'parent_document');
    }

    public function revisions()
    {
        return $this->hasMany(Document::class, 'related_document_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'document_id');
    }

    public function invitedPeople()
    {
        return $this->hasMany(InvitedPeople::class, 'document_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'document_id')->latest();
    }

    public function owner()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function areaManager()
    {
        return $this->belongsTo(\App\Models\AreaManager::class, 'area_manager_id');
    }

    public function businessProcess()
    {
        return $this->belongsTo(\App\Models\BusinessProcess::class, 'business_process_id');
    }

    public function department()
    {
        return $this->belongsTo(\App\Models\Department::class, 'department_id');
    }

    public function company()
    {
        return $this->belongsTo(\App\Models\Company::class, 'company_id');
    }

    public function approvedByCrsUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by_crs');
    }

    // Approval final (Approve to Publish) oleh DC IMS
    public function approvedByDcImsUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by_dc_ims');
    }
}
