<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Database\Factories;

use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Takes its tenant from TenantContext, or from an explicit inTenant().
 *
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    protected $model = User::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('+2010########'),
            'password' => 'secret-for-tests',
            'role' => UserRole::Seller,
            'is_active' => true,
        ];
    }

    public function inTenant(int $tenantId): static
    {
        return $this->state(['tenant_id' => $tenantId]);
    }

    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
