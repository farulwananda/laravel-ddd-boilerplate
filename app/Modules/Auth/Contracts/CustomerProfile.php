<?php

namespace App\Modules\Auth\Contracts;

final readonly class CustomerProfile
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $name,
        public string $email,
    ) {}
}
