<?php

namespace App\Modules\Auth\Http\Backoffice\Controllers;

use App\Modules\Auth\Domain\Enums\Role;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;

class RoleController extends Controller
{
    /**
     * Roles and the permissions each one grants. Roles are defined in code (Role enum).
     */
    public function index(): ApiResource
    {
        return ApiResource::make(['data' => array_map(fn (Role $role): array => [
            'name' => $role->value,
            'permissions' => $role === Role::SuperAdmin ? ['*'] : $role->permissions(),
        ], Role::cases())]);
    }
}
