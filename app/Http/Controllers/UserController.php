<?php

namespace App\Http\Controllers;

use App\Models\RBAC\Role;
use App\Models\User;
use Illuminate\Http\Request;
use function when;

class UserController extends Controller
{
    public function assignRole(Request $request)
    {
        $user = User::find($request->user_id);
        $role = Role::where('name', $request->role)->first();

        $user->roles()->sync([$role->id]);
    }
}
