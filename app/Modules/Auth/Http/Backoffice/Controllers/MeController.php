<?php

namespace App\Modules\Auth\Http\Backoffice\Controllers;

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Http\Backoffice\Resources\UserResource;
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
        return ApiResource::make(['data' => [
            ...UserResource::make($user->load('roles'))->resolve(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
        ]]);
    }
}
