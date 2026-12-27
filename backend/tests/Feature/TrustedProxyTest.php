<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('api/ip', fn (): string => (string) request()->ip());
    $this->seenIp = fn (): string => (string) $this->get('api/ip', ['X-Forwarded-For' => '203.0.113.9'])->getContent();
});

it('ignores a forwarded address unless the host is trusted', function (): void {
    expect(($this->seenIp)())->toBe('127.0.0.1');
});

it('sees the visitor behind a trusted host, so visitors do not share one login limit', function (): void {
    config(['trustedproxy.proxies' => '*']);

    expect(($this->seenIp)())->toBe('203.0.113.9');
});
