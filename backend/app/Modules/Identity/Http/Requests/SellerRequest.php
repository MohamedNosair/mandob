<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Application\Data\SellerProfile;
use Illuminate\Foundation\Http\FormRequest;

class SellerRequest extends FormRequest
{
    use NormalizesPhone;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'phone' => $this->phoneRules()];
    }

    public function profile(): SellerProfile
    {
        return new SellerProfile($this->validated('name'), $this->validated('phone'));
    }
}
