<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Data\LoginAttempt;
use App\Modules\Identity\Domain\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{6,14}$/D'],
            'password' => ['required', 'string', 'max:72'],
            'device_uuid' => ['required', 'uuid'],
            'tenant_code' => ['nullable', 'string', 'max:63'],
            'app_version' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function toAttempt(): LoginAttempt
    {
        return new LoginAttempt(
            phone: $this->validated('phone'),
            password: $this->validated('password'),
            deviceUuid: $this->validated('device_uuid'),
            tenantCode: $this->validated('tenant_code'),
            appVersion: $this->validated('app_version'),
        );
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
