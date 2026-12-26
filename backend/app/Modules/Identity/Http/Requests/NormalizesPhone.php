<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Domain\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/** @phpstan-require-extends FormRequest */
trait NormalizesPhone
{
    /** @return list<string> */
    protected function phoneRules(): array
    {
        return ['required', 'string', 'regex:/^\+[1-9]\d{6,14}$/D'];
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $normalized = PhoneNumber::tryFrom($phone, config('identity.default_country_code'));
            $this->merge(['phone' => $normalized === null ? $phone : $normalized->e164]);
        }
    }
}
