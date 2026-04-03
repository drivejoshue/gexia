<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequirementDefinition extends Model
{
    protected $table = 'requirement_definitions';

    protected $guarded = [];

    public function procedureRequirements(): HasMany
    {
        return $this->hasMany(ProcedureRequirement::class, 'requirement_definition_id');
    }
}