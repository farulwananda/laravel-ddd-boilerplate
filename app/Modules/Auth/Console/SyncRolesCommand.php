<?php

namespace App\Modules\Auth\Console;

use App\Modules\Auth\Application\Actions\SyncRolesAndPermissionsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('auth:sync-roles')]
#[Description('Make the roles and permissions tables match the Role enum (run on every deploy)')]
class SyncRolesCommand extends Command
{
    public function handle(SyncRolesAndPermissionsAction $syncRolesAndPermissions): int
    {
        $syncRolesAndPermissions->execute();
        $this->info('Roles and permissions are up to date.');

        return self::SUCCESS;
    }
}
