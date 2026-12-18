<?php

namespace App\Modules\Auth\Domain\Enums;

use App\Modules\Auth\Contracts\AuthPermission;
use App\Modules\Catalog\Contracts\CatalogPermission;
use App\Modules\Order\Contracts\OrderPermission;
use App\Modules\Payment\Contracts\PaymentPermission;

/**
 * Backoffice roles. Customers have no role. Code checks permissions, never roles,
 * except for the super admin bypass in Gate::before.
 */
enum Role: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case CatalogManager = 'catalog-manager';
    case Support = 'support';

    /**
     * Every permission the application knows, one enum per module.
     *
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return self::values([
            ...AuthPermission::cases(),
            ...CatalogPermission::cases(),
            ...OrderPermission::cases(),
            ...PaymentPermission::cases(),
        ]);
    }

    /**
     * Permissions granted to the role. The super admin gets none here: Gate::before allows it everything.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => [],
            self::Admin => self::allPermissions(),
            self::CatalogManager => self::values([
                AuthPermission::AccessBackoffice,
                CatalogPermission::View,
                CatalogPermission::Manage,
            ]),
            self::Support => self::values([
                AuthPermission::AccessBackoffice,
                AuthPermission::ViewUsers,
                CatalogPermission::View,
                OrderPermission::View,
                PaymentPermission::View,
            ]),
        };
    }

    /**
     * @param  list<AuthPermission|CatalogPermission|OrderPermission|PaymentPermission>  $permissions
     * @return list<string>
     */
    private static function values(array $permissions): array
    {
        return array_map(fn (AuthPermission|CatalogPermission|OrderPermission|PaymentPermission $permission): string => $permission->value, $permissions);
    }
}
