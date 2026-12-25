<?php

declare(strict_types=1);

use App\Shared\Tenancy\TenantContext;
use App\Shared\Tenancy\TenantViolation;

it('refuses to give a tenant id when none is set', function (): void {
    new TenantContext()->id();
})->throws(TenantViolation::class);

it('restores the previous tenant after runAs, even when the callback fails', function (): void {
    $context = new TenantContext;
    $context->set(1);

    expect($context->runAs(2, fn (): int => $context->id()))->toBe(2)
        ->and($context->id())->toBe(1)
        ->and(fn () => $context->runAs(3, fn () => throw new RuntimeException('boom')))->toThrow(RuntimeException::class)
        ->and($context->id())->toBe(1);
});
