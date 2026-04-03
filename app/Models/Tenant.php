<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'code',
        'name',
        'slug',
        'status',
    ];

    public function memberships()
    {
        return $this->hasMany(TenantUserMembership::class);
    }

    public function procedures()
    {
        return $this->hasMany(Procedure::class);
    }

    public function sites()
    {
        return $this->hasMany(Site::class);
    }
}