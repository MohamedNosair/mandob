<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Media\Application\Ports\ObjectStorage;
use App\Modules\Media\Infrastructure\Models\InvoicePhoto;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\SellerWorld;

function picture(int $width = 40, int $height = 30): string
{
    ob_start();
    imagewebp(imagecreatetruecolor($width, $height));

    return (string) ob_get_clean();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function photoOf(string $contents, array $overrides = []): array
{
    return [
        'type' => 'paper_invoice', 'mime' => 'image/webp', 'size_bytes' => strlen($contents), 'width' => 40, 'height' => 30,
        'sha256' => hash('sha256', $contents), 'captured_at' => '2026-12-26T08:00:00.000Z', ...$overrides,
    ];
}

beforeEach(function (): void {
    Storage::fake('s3');
    $this->world = new SellerWorld;
    $invoice = $this->world->invoice();
    $this->withToken($this->world->token)->postJson('api/v1/sync/invoices', ['invoices' => [$invoice]])->assertOk();
    $this->url = "api/v1/sync/invoices/{$invoice['uuid']}/photos/";
    $this->uuid = (string) Str::uuid();
    $this->request = fn (array $photo, ?string $uuid = null): TestResponse => $this->postJson($this->url.($uuid ?? $this->uuid).'/upload-url', $photo);
    $this->complete = fn (): TestResponse => $this->postJson("{$this->url}{$this->uuid}/complete");
    $this->key = "tenants/{$this->world->tenant->id}/invoices/{$invoice['uuid']}/{$this->uuid}.webp";
});

it('stores a photo once the uploaded file is checked', function (): void {
    ($this->request)(photoOf(picture()))->assertOk()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.upload.headers', ['Content-Type' => 'image/webp']);
    expect($this->world->inside(fn () => InvoicePhoto::query()->sole()->uploaded_at))->toBeNull();

    Storage::disk('s3')->put($this->key, picture());
    ($this->complete)()->assertOk()->assertJsonPath('data.status', 'uploaded');

    expect($this->world->inside(fn () => InvoicePhoto::query()->sole()->uploaded_at))->not->toBeNull();
});

it('gives the same photo one row and one file however often it is asked for', function (): void {
    $first = ($this->request)(photoOf(picture()))->json('data.upload.url');
    $second = ($this->request)(photoOf(picture()))->json('data.upload.url');

    expect(strtok((string) $second, '?'))->toBe(strtok((string) $first, '?'));
    $this->assertDatabaseCount('invoice_photos', 1);
    $this->assertDatabaseHas('invoice_photos', ['object_key' => $this->key, 'storage_disk' => 's3']);
});

it('gives no new link for a stored photo, so it cannot be replaced', function (): void {
    ($this->request)(photoOf(picture()));
    Storage::disk('s3')->put($this->key, picture());
    ($this->complete)();

    ($this->request)(photoOf(picture()))->assertOk()->assertExactJson(['data' => ['status' => 'uploaded', 'upload' => null]]);
    ($this->complete)()->assertOk();
});

it('refuses a file that is not the announced picture', function (?string $stored, array $announced): void {
    ($this->request)(photoOf($stored ?? picture(), $announced))->assertOk();

    if ($stored !== null) {
        Storage::disk('s3')->put($this->key, $stored);
    }

    ($this->complete)()->assertUnprocessable()->assertJsonValidationErrors(['photo' => 'الصورة ما وصلتش سليمة.']);
    $this->assertDatabaseHas('invoice_photos', ['uuid' => $this->uuid, 'uploaded_at' => null]);
})->with([
    'nothing was uploaded' => [null, []],
    'another checksum' => fn (): array => [picture(), ['sha256' => str_repeat('a', 64)]],
    'a cut-off file' => fn (): array => [picture(), ['size_bytes' => strlen(picture()) + 1]],
    'more than announced' => fn (): array => [picture(), ['size_bytes' => 10]],
    'not an image' => fn (): array => ['<script>alert(1)</script>', []],
    'other dimensions' => fn (): array => [picture(), ['width' => 41]],
    'another format' => fn (): array => [picture(), ['mime' => 'image/jpeg']],
]);

it('accepts the photo when a failed upload is sent again', function (): void {
    ($this->request)(photoOf(picture()));
    Storage::disk('s3')->put($this->key, substr(picture(), 0, 20));
    ($this->complete)()->assertUnprocessable();

    Storage::disk('s3')->put($this->key, picture());
    ($this->complete)()->assertOk();
    expect(Storage::disk('s3')->allFiles())->toBe([$this->key]);
});

it('keeps one photo of each type per invoice', function (): void {
    ($this->request)(photoOf(picture()));

    ($this->request)(photoOf(picture()), (string) Str::uuid())->assertJsonValidationErrors(['type' => 'صورة من النوع ده']);
    ($this->request)(photoOf(picture(), ['type' => 'place']), (string) Str::uuid())->assertOk();
    $this->assertDatabaseCount('invoice_photos', 2);
});

it('hides other sellers and unknown invoices behind the same answer', function (): void {
    ($this->request)(photoOf(picture()));
    $colleague = $this->world->inside(fn () => app(Devices::class)->grantAccess(User::factory()->create()->id, (string) Str::uuid(), null)->token);

    foreach ([$colleague, new SellerWorld()->token] as $token) {
        $this->app['auth']->forgetGuards();
        $this->withToken($token);
        ($this->request)(photoOf(picture()))->assertJsonValidationErrors(['invoice' => 'مش موجودة']);
        ($this->complete)()->assertJsonValidationErrors(['invoice' => 'مش موجودة']);
    }

    $this->postJson('api/v1/sync/invoices/'.Str::uuid()."/photos/{$this->uuid}/complete")->assertJsonValidationErrors(['invoice' => 'مش موجودة']);
});

it('still takes the photos of a deactivated seller', function (): void {
    $this->world->inside(fn () => $this->world->seller->forceFill(['is_active' => false])->save());
    $this->app['auth']->forgetGuards();

    ($this->request)(photoOf(picture()))->assertOk();
});

it('validates what the device says about the photo', function (array $wrong, string $field): void {
    ($this->request)(photoOf(picture(), $wrong))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['type' => 'selfie'], 'type'],
    [['mime' => 'image/svg+xml'], 'mime'],
    [['size_bytes' => 5 * 1024 * 1024 + 1], 'size_bytes'],
    [['width' => 1601], 'width'],
    [['sha256' => 'xyz'], 'sha256'],
    [['captured_at' => 'yesterday-ish'], 'captured_at'],
]);

it('needs a token', function (): void {
    $this->app['auth']->forgetGuards();
    $this->flushHeaders();

    ($this->request)(photoOf(picture()))->assertUnauthorized();
});

it('signs a link for a private S3 bucket that carries no secret and expires', function (): void {
    Storage::forgetDisk('s3');
    config(['filesystems.disks.s3' => [...config('filesystems.disks.s3'), 'driver' => 's3', 'key' => 'key-id', 'secret' => 'top-secret', 'region' => 'eu-west-1',
        'bucket' => 'invoice-photos', 'endpoint' => 'https://ref.storage.supabase.co/storage/v1/s3', 'use_path_style_endpoint' => true]]);

    $url = (string) ($this->request)(photoOf(picture()))->assertOk()->json('data.upload.url');

    expect($url)->toStartWith("https://ref.storage.supabase.co/storage/v1/s3/invoice-photos/{$this->key}?")
        // The signer reads the real clock, so a second may pass in between.
        ->toMatch('/X-Amz-Expires=(600|59\d)&/')
        ->toContain('X-Amz-Signature=')
        ->not->toContain('top-secret', 'checksum');
});

it('takes, checks and shows a photo without a bucket, through links that work under any address', function (): void {
    config(['media.disk' => 'local_photos', 'filesystems.disks.local_photos.root' => Storage::fake('photos-test')->path('')]);

    $url = (string) ($this->request)(photoOf(picture()))->assertOk()->json('data.upload.url');
    expect($url)->toStartWith("/api/local-photos/{$this->key}?");

    $this->call('PUT', strtok($url, '?').'?upload=1&signature=wrong', content: picture())->assertForbidden();
    $this->call('PUT', $url, content: picture())->assertNoContent();
    ($this->complete)()->assertOk()->assertJsonPath('data.status', 'uploaded');

    $view = app(ObjectStorage::class)->viewUrl('local_photos', $this->key);
    expect($this->get($view)->assertOk()->streamedContent())->toBe(picture());
    $this->get("/api/local-photos/{$this->key}")->assertForbidden();
});

it('ADR 0016: takes no photos and misses none while they are switched off', function (): void {
    config(['media.enabled' => false]);

    ($this->request)(photoOf(picture()))->assertNotFound();
    ($this->complete)()->assertNotFound();
    expect($this->world->inside(fn () => InvoicePhoto::query()->count()))->toBe(0);
});
