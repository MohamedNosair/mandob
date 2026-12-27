<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Data\NewAdmin;
use Illuminate\Foundation\Http\FormRequest;

final class AddAdminRequest extends FormRequest
{
    use NormalizesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => $this->phoneRules(),
            'password' => ['required', 'string', 'min:'.config('identity.min_admin_password_length'), 'max:72'],
            'may_sell' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['may_sell.required' => __('identity.choose_kind')];
    }

    public function admin(): NewAdmin
    {
        return new NewAdmin($this->validated('name'), $this->validated('phone'), $this->validated('password'), $this->boolean('may_sell'));
    }
}
