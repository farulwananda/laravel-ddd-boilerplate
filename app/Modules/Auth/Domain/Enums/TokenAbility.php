<?php

namespace App\Modules\Auth\Domain\Enums;

enum TokenAbility: string
{
    /** Calls the API. Short-lived. */
    case Access = 'access';

    /** Only exchanges itself for a new token pair. Long-lived, single use. */
    case Refresh = 'refresh';
}
