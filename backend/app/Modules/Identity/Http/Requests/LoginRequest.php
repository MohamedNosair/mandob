<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Data\LoginAttempt;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    use NormalizesPhone, ReadsCode {
        NormalizesPhone::prepareForValidation as private normalizePhone;
        ReadsCode::prepareForValidation as private readCode;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        $this->readCode();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => $this->phoneRules(),
            'password' => ['required', 'string', 'max:72'],
            'device_uuid' => ['required', 'uuid'],
            'tenant_code' => ['nullable', 'string', 'max:63'],
            'app_version' => ['nullable', 'string', 'max:20'],
            'code' => ['nullable', 'string', 'max:20'],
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
            code: $this->validated('code'),
        );
    }
}
