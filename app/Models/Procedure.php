<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Procedure extends Model
{
    protected $fillable = [
        'tenant_id',
        'organization_id',
        'site_id',
        'project_id',
        'procedure_type_id',
        'folio',
        'title',
        'status',
        'current_stage_key',
        'requested_by',
        'assigned_to',
        'priority',
        'submitted_at',
        'due_at',
        'concluded_at',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function type()
    {
        return $this->belongsTo(ProcedureType::class, 'procedure_type_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function requirements()
    {
        return $this->hasMany(ProcedureRequirement::class);
    }

    public function stageLogs()
    {
        return $this->hasMany(ProcedureStageLog::class)->latest('id');
    }
}