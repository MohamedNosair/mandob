<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

use SensitiveParameter;

final readonly class LoginAttempt
{
    public function __construct(
        public string $phone,
        #[SensitiveParameter] public string $password,
        public string $deviceUuid,
        public ?string $tenantCode,
        public ?string $appVersion,
        #[SensitiveParameter] public ?string $code,
    ) {}
}
