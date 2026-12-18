<?php

namespace App\Modules\Catalog\Contracts;

enum CatalogPermission: string
{
    case View = 'catalog.view';
    case Manage = 'catalog.manage';
}
