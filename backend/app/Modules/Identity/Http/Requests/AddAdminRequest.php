<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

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
        ];
    }
}
