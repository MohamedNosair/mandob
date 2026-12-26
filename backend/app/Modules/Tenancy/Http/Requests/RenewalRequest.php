<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RenewalRequest extends FormRequest
{
    private const int MAX_AMOUNT_MINOR = 999_999_999;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'ends_on' => ['required', 'date_format:Y-m-d'],
            // Zero for a free month.
            'amount_minor' => ['required', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT_MINOR],
        ];
    }
}
