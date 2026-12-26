<?php

declare(strict_types=1);

namespace App\Modules\Media\Infrastructure;

use App\Modules\Media\Application\Contracts\UploadTicket;
use App\Modules\Media\Application\Ports\ObjectStorage;
use Illuminate\Support\Facades\Storage;

final class DiskObjectStorage implements ObjectStorage
{
    public function disk(): string
    {
        return (string) config('media.disk');
    }

    public function uploadTicket(string $key, string $mime): UploadTicket
    {
        $expiresAt = now()->addMinutes((int) config('media.upload_url_minutes'));
        $signed = Storage::disk($this->disk())->temporaryUploadUrl($key, $expiresAt, ['ContentType' => $mime]);

        // The signed list also names the host, which a browser sets itself and refuses to take from a script.
        return new UploadTicket($this->reachable($this->disk(), $signed['url']), ['Content-Type' => $mime]);
    }

    public function viewUrl(string $disk, string $key): string
    {
        return $this->reachable($disk, Storage::disk($disk)->temporaryUrl($key, now()->addMinutes((int) config('media.view_url_minutes'))));
    }

    public function read(string $disk, string $key, int $maxBytes): ?string
    {
        $storage = Storage::disk($disk);

        // The size is asked first: a client could upload far more than it announced.
        return $storage->exists($key) && $storage->size($key) <= $maxBytes ? $storage->get($key) : null;
    }

    /** Files on this machine are reached through each app's own address, which only the browser knows: it gets the path alone. */
    private function reachable(string $disk, string $url): string
    {
        return config("filesystems.disks.{$disk}.driver") === 'local'
            ? parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY)
            : $url;
    }
}
