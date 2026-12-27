<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

use SensitiveParameter;

final readonly class NewAdmin
{
    public function __construct(
        public string $name,
        public string $phone,
        #[SensitiveParameter] public string $password,
        public bool $maySell,
    ) {}
}
