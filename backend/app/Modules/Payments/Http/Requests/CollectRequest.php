<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CollectRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Made by the browser once per form, so a repeated click or a lost answer does not collect twice.
            'uuid' => ['required', 'uuid'],
            'amount_minor' => ['required', 'integer', 'min:1'],
        ];
    }
}
