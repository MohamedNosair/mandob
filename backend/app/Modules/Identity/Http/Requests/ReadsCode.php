<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Codes are typed with spaces or in Arabic digits.
 *
 * @phpstan-require-extends FormRequest
 */
trait ReadsCode
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => preg_replace('/\s/u', '', strtr($this->input('code'), array_combine(mb_str_split('٠١٢٣٤٥٦٧٨٩'), range('0', '9'))))]);
        }
    }
}
