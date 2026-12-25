<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

final readonly class LoginResult
{
    public function __construct(public Account $account, public DeviceAccess $access) {}
}
