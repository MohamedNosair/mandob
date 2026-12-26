<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Payments\Application\Contracts\PaymentCover;
use App\Modules\Payments\Application\Contracts\PaymentIntake;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Application\UseCases\CoverNewDebt;
use App\Modules\Payments\Application\UseCases\RecordPayment;
use App\Modules\Payments\Infrastructure\EloquentPaymentStore;
use App\Shared\Providers\ModuleServiceProvider;

final class PaymentsServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        Collections::class => EloquentPaymentStore::class,
        PaymentCover::class => CoverNewDebt::class,
        PaymentIntake::class => RecordPayment::class,
        PaymentStore::class => EloquentPaymentStore::class,
    ];
}
