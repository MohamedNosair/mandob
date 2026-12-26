<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class AddCompanyRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Typed at login, on phones too.
            'code' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,62}$/D'],
            'ends_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['code' => __('validation.attributes.tenant_code')];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.regex' => __('tenancy.code_format')];
    }
}
