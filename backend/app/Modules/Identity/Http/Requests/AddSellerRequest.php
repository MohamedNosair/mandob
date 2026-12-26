<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

final class AddSellerRequest extends SellerRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [...parent::rules(), 'password' => ['required', 'string', 'min:'.config('identity.min_password_length'), 'max:72']];
    }
}
