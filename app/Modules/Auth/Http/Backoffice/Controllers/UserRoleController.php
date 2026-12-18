<?php

namespace App\Modules\Auth\Http\Backoffice\Controllers;

use App\Modules\Auth\Application\Actions\AssignRolesAction;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Http\Backoffice\Requests\AssignRolesRequest;
use App\Modules\Auth\Http\Backoffice\Resources\UserResource;
use App\Shared\Http\ApiException;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;

class UserRoleController extends Controller
{
    public function update(AssignRolesRequest $request, User $user, AssignRolesAction $assignRoles, #[CurrentUser] User $actor): ApiResource
    {
        try {
            $user = $assignRoles->execute($actor, $user, $request->roles());
        } catch (AuthorizationException $exception) {
            throw new ApiException(403, $exception->getMessage(), $exception);
        }

        return ApiResource::make(['data' => UserResource::make($user)])->message(__('api.auth.roles_updated'));
    }
}
