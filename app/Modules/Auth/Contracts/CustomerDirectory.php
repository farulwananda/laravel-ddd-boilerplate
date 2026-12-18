<?php

namespace App\Modules\Auth\Contracts;

/**
 * Public API of the Auth module for reading customer details.
 */
interface CustomerDirectory
{
    public function find(int $customerId): CustomerProfile;
}
