<?php

namespace Database\Seeders;

use App\Modules\Auth\Application\Actions\SyncRolesAndPermissionsAction;
use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Database\Seeder;

/**
 * Roles, permissions and local/demo accounts. Every account uses the password "password".
 */
class AuthSeeder extends Seeder
{
    public function run(SyncRolesAndPermissionsAction $syncRolesAndPermissions): void
    {
        $syncRolesAndPermissions->execute();

        $staff = [
            'superadmin@example.com' => ['Super Admin', Role::SuperAdmin],
            'admin@example.com' => ['Admin', Role::Admin],
            'catalog@example.com' => ['Catalog Manager', Role::CatalogManager],
            'support@example.com' => ['Support', Role::Support],
        ];

        foreach ($staff as $email => [$name, $role]) {
            User::factory()->create(['name' => $name, 'email' => $email])->assignRole($role->value);
        }

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);
    }
}
