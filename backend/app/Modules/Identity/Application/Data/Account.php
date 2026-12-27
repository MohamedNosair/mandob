<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

final readonly class Account
{
    public function __construct(
        public int $id,
        public string $name,
        public string $phone,
        public string $role,
        public bool $isActive,
        public bool $maySell,
    ) {}
}
