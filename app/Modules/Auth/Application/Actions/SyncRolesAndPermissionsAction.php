<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Domain\Enums\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

final class SyncRolesAndPermissionsAction
{
    /**
     * Make the roles and permissions tables match the Role enum. Idempotent: run it on
     * every deploy (it runs in the seeder) after adding a permission or changing a role.
     */
    public function execute(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Role::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web')->syncPermissions($role->permissions());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
