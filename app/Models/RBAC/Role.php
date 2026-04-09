<?php

namespace App\Models\RBAC;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function users ()
    {
        return $this->belongsToMany(User::class);
    }

    public function permissions ()
    {
        return $this->belongsToMany(Permission::class);
    }

    public function givePermissionTo (Permission $permission)
    {
        if (is_string($permission)) {
            $permission = Permission::whereName($permission)->firstOrFail();
        }
        return $this->permissions()->syncWithoutDetaching($permission);
    }

    public function hasPermission (Permission $permission) : bool
    {
        if (is_string($permission)) {
            return $this->permissions->contains('name', $permission);
        }
        return (bool)$this->permissions->intersect($permission)->count();
    }
}
