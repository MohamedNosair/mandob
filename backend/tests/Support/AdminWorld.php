<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Infrastructure\Models\User;

/** SellerWorld seen by its admin, who is logged in to the panel. */
final class AdminWorld
{
    public readonly SellerWorld $company;

    public readonly User $admin;

    public readonly string $token;

    public function __construct()
    {
        $this->company = new SellerWorld;
        $this->admin = $this->company->inside(fn (): User => User::query()->where('role', 'admin')->sole());
        $this->token = $this->company->inside(fn (): string => app(Accounts::class)->issueExpiringToken($this->admin->id));
    }
}
