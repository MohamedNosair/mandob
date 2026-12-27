<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Data\NewAdmin;
use App\Modules\Tenancy\Application\Contracts\NewCompanies;
use Illuminate\Foundation\Http\FormRequest;

final class AddClientRequest extends FormRequest
{
    use NormalizesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'regex:'.NewCompanies::CODE_PATTERN],
            'ends_on' => ['required', 'date_format:Y-m-d'],
            'admin' => ['required', 'array:name,phone,password,may_sell'],
            'admin.name' => ['required', 'string', 'max:255'],
            'admin.phone' => $this->phoneRules(),
            'admin.password' => ['required', 'string', 'min:'.config('identity.min_admin_password_length'), 'max:72'],
            'admin.may_sell' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => __('validation.attributes.tenant_code'),
            'admin.name' => __('validation.attributes.name'),
            'admin.phone' => __('validation.attributes.phone'),
            'admin.password' => __('validation.attributes.password'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.regex' => __('tenancy.code_format'), 'admin.may_sell.required' => __('identity.choose_kind')];
    }

    public function admin(): NewAdmin
    {
        return new NewAdmin($this->validated('admin.name'), $this->validated('admin.phone'), $this->validated('admin.password'), $this->boolean('admin.may_sell'));
    }

    protected function prepareForValidation(): void
    {
        $admin = $this->input('admin');

        if (is_array($admin) && is_string($admin['phone'] ?? null)) {
            $this->merge(['admin' => [...$admin, 'phone' => $this->normalized($admin['phone'])]]);
        }
    }
}
