<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PasswordAndCodeRequest extends FormRequest
{
    use ReadsCode;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['current_password' => ['required', 'string', 'max:72'], 'code' => ['required', 'string', 'max:20']];
    }
}
