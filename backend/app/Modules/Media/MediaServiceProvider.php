<?php

declare(strict_types=1);

namespace App\Modules\Media;

use App\Modules\Media\Application\Contracts\InvoicePhotos;
use App\Modules\Media\Application\Contracts\PhotoIntake;
use App\Modules\Media\Application\Ports\ObjectStorage;
use App\Modules\Media\Application\Ports\PhotoStore;
use App\Modules\Media\Application\UseCases\ReceivePhoto;
use App\Modules\Media\Infrastructure\DiskObjectStorage;
use App\Modules\Media\Infrastructure\EloquentInvoicePhotos;
use App\Modules\Media\Infrastructure\EloquentPhotoStore;
use App\Shared\Providers\ModuleServiceProvider;

final class MediaServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        InvoicePhotos::class => EloquentInvoicePhotos::class,
        PhotoIntake::class => ReceivePhoto::class,
        PhotoStore::class => EloquentPhotoStore::class,
        ObjectStorage::class => DiskObjectStorage::class,
    ];
}
