<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $table = 'attachments';

    protected $fillable = [
        'tenant_id',
        'project_id',
        'procedure_id',
        'procedure_stage_state_id',
        'procedure_requirement_id',
        'requirement_definition_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'document_type',
        'document_key',
        'scope_type',
        'owner_user_id',
        'uploaded_via_link_id',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'project_id' => 'integer',
        'procedure_id' => 'integer',
        'procedure_stage_state_id' => 'integer',
        'procedure_requirement_id' => 'integer',
        'requirement_definition_id' => 'integer',
        'uploaded_by' => 'integer',
        'file_size' => 'integer',
        'owner_user_id' => 'integer',
        'uploaded_via_link_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}