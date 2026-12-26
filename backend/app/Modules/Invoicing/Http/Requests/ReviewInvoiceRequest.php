<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReviewInvoiceRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'reasons' => ['required', 'list', 'max:20'],
            'reasons.*' => ['required', 'string', 'max:40'],
        ];
    }
}
