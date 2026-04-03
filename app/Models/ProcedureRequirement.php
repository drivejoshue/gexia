<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureRequirement extends Model
{
    protected $fillable = [
        'procedure_id',
        'requirement_definition_id',
        'status',
        'observation',
        'validated_by',
        'validated_at',
    ];

    public function procedure()
    {
        return $this->belongsTo(Procedure::class);
    }

    public function definition()
    {
        return $this->belongsTo(RequirementDefinition::class, 'requirement_definition_id');
    }
}