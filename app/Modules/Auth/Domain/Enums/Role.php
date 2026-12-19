<?php

namespace App\Modules\Auth\Domain\Enums;

use App\Modules\Auth\Contracts\AuthPermission;
use App\Modules\Catalog\Contracts\CatalogPermission;
use App\Modules\Order\Contracts\OrderPermission;
use App\Modules\Payment\Contracts\PaymentPermission;
use BackedEnum;

/**
 * Backoffice roles. Customers have no role. Code checks permissions, never roles; the super admin differs from an
 * admin only in who may grant or take away the super admin role (AssignRolesAction).
 */
enum Role: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case CatalogManager = 'catalog-manager';
    case Support = 'support';

    /**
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
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => self::allPermissions(),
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
     * @param  list<BackedEnum>  $permissions
     * @return list<string>
     */
    private static function values(array $permissions): array
    {
        return array_map(fn (BackedEnum $permission): string => (string) $permission->value, $permissions);
    }
}
