<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\Contracts;

interface NewCompanies
{
    /** Typed at login, on phones too. */
    public const string CODE_PATTERN = '/^[a-z0-9][a-z0-9-]{1,62}$/D';

    /** Fails when the code is taken or the last paid day has passed. */
    public function add(string $name, string $code, string $endsOn): int;
}
