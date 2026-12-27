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
            $this->merge(['phone' => $this->normalized($phone)]);
        }
    }

    /** A number that cannot be read stays as typed, for the rules to refuse. */
    private function normalized(string $phone): string
    {
        return PhoneNumber::tryFrom($phone, config('identity.default_country_code'))->e164 ?? $phone;
    }
}
