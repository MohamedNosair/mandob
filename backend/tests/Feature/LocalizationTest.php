<?php

declare(strict_types=1);

use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

it('answers in the language of the app, and in Arabic by default', function (?string $header, string $message): void {
    Tenant::factory()->create();

    $this->withHeaders(array_filter(['Accept-Language' => $header]))
        ->postJson('api/v1/auth/login', ['phone' => '01012345678', 'password' => 'x', 'device_uuid' => (string) Str::uuid()])
        ->assertJsonPath('errors.phone.0', $message);
})->with([
    'French' => ['fr', 'Numéro de téléphone ou mot de passe incorrect.'],
    'Arabic' => ['ar', 'رقم التليفون أو الباسورد غلط.'],
    'unsupported' => ['de', 'رقم التليفون أو الباسورد غلط.'],
]);

test('Arabic and French have the same message keys', function (): void {
    $keys = fn (string $locale): array => collect(glob(lang_path("{$locale}/*.php")) ?: [])
        ->mapWithKeys(fn (string $file): array => [basename($file) => array_keys(Arr::dot(require $file))])
        ->all();

    expect($keys('ar'))->not->toBeEmpty()->toEqual($keys('fr'));
});
