<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CorrectCustodyRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'list', 'max:'.HandCustodyRequest::MAX_ITEMS],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.was_milli' => ['required', 'integer', 'min:0'],
            'items.*.quantity_milli' => ['required', 'integer', 'min:0', 'max:'.HandCustodyRequest::MAX_QUANTITY_MILLI],
        ];
    }

    /** @return array<int, int> by product id */
    public function seenMilli(): array
    {
        return array_column($this->validated('items'), 'was_milli', 'product_id');
    }

    /** @return array<int, int> by product id */
    public function wantedMilli(): array
    {
        return array_column($this->validated('items'), 'quantity_milli', 'product_id');
    }
}
