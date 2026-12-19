<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Domain\Enums\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

final class SyncRolesAndPermissionsAction
{
    public function __construct(private PermissionRegistrar $registrar) {}

    /**
     * Make the roles and permissions tables match the Role enum. Idempotent: run it on
     * every deploy (`auth:sync-roles`, also run by the seeder) after adding a permission or changing a role.
     */
    public function execute(): void
    {
        $guard = (string) config('auth.defaults.guard');

        $this->registrar->forgetCachedPermissions();
        foreach (Role::allPermissions() as $permission) {
            Permission::findOrCreate($permission, $guard);
        }

        // The seeder runs without model events, which normally clear the cache, so the roles would not see
        // the permissions just created.
        $this->registrar->forgetCachedPermissions();
        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, $guard)->syncPermissions($role->permissions());
        }

        $this->registrar->forgetCachedPermissions();
    }
}
