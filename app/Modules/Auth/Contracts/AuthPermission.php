<?php

namespace App\Modules\Auth\Contracts;

enum AuthPermission: string
{
    /** Required for every /api/backoffice route. */
    case AccessBackoffice = 'backoffice.access';
    case ViewUsers = 'users.view';
    case ManageUsers = 'users.manage';
}
