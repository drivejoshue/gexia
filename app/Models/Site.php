<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    protected $fillable = [
        'tenant_id',
        'organization_id',
        'code',
        'name',
        'site_type',
        'region',
        'address',
        'city',
        'state',
        'postal_code',
        'lat',
        'lng',
        'status',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}