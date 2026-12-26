<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;

final class ChangePasswordRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $length = $this->user()->role === UserRole::Admin ? 'identity.min_admin_password_length' : 'identity.min_password_length';

        return [
            'current_password' => ['required', 'string', 'max:72'],
            'password' => ['required', 'string', 'min:'.config($length), 'max:72', 'different:current_password'],
        ];
    }
}
