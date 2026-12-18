<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Enums\ActivityEvent;

final class AssignRolesAction
{
    /**
     * Replace the user's roles. Only a super admin may grant or take away the super admin role,
     * and nobody can remove their own super admin role (so the last one cannot lock everyone out).
     *
     * @param  list<Role>  $roles
     *
     * @throws AuthorizationException
     */
    public function execute(User $actor, User $user, array $roles): User
    {
        $grantsSuperAdmin = in_array(Role::SuperAdmin, $roles, true);
        $hasSuperAdmin = $user->hasRole(Role::SuperAdmin->value);

        if ($grantsSuperAdmin !== $hasSuperAdmin && ! $actor->hasRole(Role::SuperAdmin->value)) {
            throw new AuthorizationException(__('api.auth.super_admin_only'));
        }

        if ($hasSuperAdmin && ! $grantsSuperAdmin && $actor->is($user)) {
            throw new AuthorizationException(__('api.auth.own_super_admin'));
        }

        $oldRoles = $user->getRoleNames()->sort()->values()->all();
        $user->syncRoles(array_map(fn (Role $role): string => $role->value, $roles));
        $newRoles = $user->getRoleNames()->sort()->values()->all();

        if ($oldRoles !== $newRoles) {
            activity('auth')
                ->performedOn($user)
                ->causedBy($actor)
                ->event(ActivityEvent::Updated)
                ->withProperties(['old' => $oldRoles, 'attributes' => $newRoles])
                ->log('roles.updated');
        }

        return $user->load('roles');
    }
}
