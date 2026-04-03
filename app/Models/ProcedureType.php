<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureType extends Model
{
    protected $fillable = [
        'code',
        'name',
        'asset_type',
        'description',
        'has_annual_compliance',
        'requires_authority_filing',
        'requires_deliverable',
        'is_active',
    ];

    public function requirements()
    {
        return $this->hasMany(ProcedureTypeRequirement::class);
    }

    public function stages()
    {
        return $this->hasMany(ProcedureTypeStage::class)->orderBy('sort_order');
    }
}