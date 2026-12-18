<?php

namespace App\Modules\Auth\Http\Backoffice\Controllers;

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Container\Attributes\CurrentUser;

class MeController extends Controller
{
    /**
     * The signed-in staff member with their roles and effective permissions, so the admin
     * panel can show or hide menus.
     */
    public function __invoke(#[CurrentUser] User $user): ApiResource
    {
        $isSuperAdmin = $user->hasRole(Role::SuperAdmin->value);

        return ApiResource::make(['data' => [
            'id' => $user->public_id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames(),
            'permissions' => $isSuperAdmin ? Role::allPermissions() : $user->getAllPermissions()->pluck('name')->values(),
        ]]);
    }
}
