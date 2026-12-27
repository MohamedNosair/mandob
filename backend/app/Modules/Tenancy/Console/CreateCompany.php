<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Console;

use App\Modules\Tenancy\Application\Contracts\NewCompanies;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\text;

#[Signature('company:create')]
#[Description('Add a company')]
final class CreateCompany extends Command
{
    public function handle(): int
    {
        $name = text('Company name', required: true, validate: fn (string $value): ?string => mb_strlen($value) > 255 ? 'At most 255 characters.' : null);
        $code = text('Company code, typed at login when the server has several companies', required: true, validate: $this->refuseCode(...));
        Tenant::query()->create(['name' => $name, 'slug' => $code]);
        $this->info("Company {$code} is ready. Add its first admin with: php artisan admin:create");

        return self::SUCCESS;
    }

    private function refuseCode(string $code): ?string
    {
        if (preg_match(NewCompanies::CODE_PATTERN, $code) !== 1) {
            return 'Use 2 to 63 small English letters, digits or dashes.';
        }

        return Tenant::query()->where('slug', $code)->exists() ? 'This code is taken.' : null;
    }
}
