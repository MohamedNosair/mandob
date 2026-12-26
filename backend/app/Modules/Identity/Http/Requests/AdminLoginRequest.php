<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AdminLoginRequest extends FormRequest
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
            'tenant_code' => ['nullable', 'string', 'max:63'],
            'code' => ['nullable', 'string', 'max:20'],
        ];
    }
}
