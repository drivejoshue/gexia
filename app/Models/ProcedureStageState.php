<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureStageState extends Model
{
    protected $fillable = [
        'procedure_id',
        'procedure_type_stage_id',
        'stage_key',
        'stage_name',
        'sort_order',
        'responsible_role_id',
        'status',
        'sla_days',
        'use_business_days',
        'due_at',
        'started_at',
        'completed_at',
        'rejected_at',
        'rejected_reason',
        'current_cycle',
        'is_current',
        'meta',
    ];

    protected $casts = [
        'use_business_days' => 'boolean',
        'is_current'        => 'boolean',
        'started_at'        => 'datetime',
        'due_at'            => 'datetime',
        'completed_at'      => 'datetime',
        'rejected_at'       => 'datetime',
        'meta'              => 'array',
    ];
}