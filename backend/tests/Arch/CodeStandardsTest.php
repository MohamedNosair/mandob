<?php

declare(strict_types=1);

arch('strict types everywhere')->expect('App')->toUseStrictTypes();

arch('no debugging leftovers')->expect(['dd', 'dump', 'ray', 'var_dump', 'die'])->not->toBeUsed();

arch('env() is read in config files only')->expect('env')->not->toBeUsedIn('App');

arch('input is validated in form requests')
    ->expect(['validator', 'Illuminate\Support\Facades\Validator'])
    ->not->toBeUsedIn('App\Modules')
    // Each item of a batch is validated on its own, which a form request cannot do.
    ->ignoring(['App\Modules\Sync\Http\InvoicePayload', 'App\Modules\Sync\Http\PaymentPayload']);
