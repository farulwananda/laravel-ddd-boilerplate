<?php

namespace App\Modules\Auth\Domain\Data;

final readonly class GoogleProfile
{
    public function __construct(
        public string $id,
        public string $email,
        public string $name,
    ) {}
}
