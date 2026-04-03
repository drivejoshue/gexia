<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureTypeRequirement extends Model
{
    protected $fillable = [
        'procedure_type_id',
        'requirement_definition_id',
        'is_required',
        'sort_order',
    ];

    public function requirementDefinition()
    {
        return $this->belongsTo(RequirementDefinition::class);
    }
}