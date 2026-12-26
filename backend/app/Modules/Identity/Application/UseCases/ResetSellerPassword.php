<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\Ports\Sellers;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Logs the seller out everywhere. What is on the phone stays there until the seller logs in again. */
final readonly class ResetSellerPassword
{
    public function __construct(private Sellers $sellers, private Devices $devices) {}

    public function handle(int $sellerId, #[SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($sellerId, $password): void {
            // A deactivated seller cannot log in again, so logging the phone out would strand its unsent sales.
            if (! $this->sellers->resetPassword($sellerId, $password)) {
                throw BusinessRuleException::because('password', 'identity.activate_first');
            }

            $this->devices->revokeTokens($sellerId);
        });
    }
}
