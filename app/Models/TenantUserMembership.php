<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantUserMembership extends Model
{
    protected $fillable = [
        'tenant_id',
        'organization_id',
        'user_id',
        'role_id',
        'status',
        'created_by',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}