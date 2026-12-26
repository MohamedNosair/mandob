<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class MoveInvoicesRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'from_seller_id' => ['required', 'integer'],
            'to_seller_id' => ['required', 'integer', 'different:from_seller_id'],
        ];
    }
}
