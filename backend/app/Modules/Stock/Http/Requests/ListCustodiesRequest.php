<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListCustodiesRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['date' => ['nullable', 'date_format:Y-m-d']];
    }
}
