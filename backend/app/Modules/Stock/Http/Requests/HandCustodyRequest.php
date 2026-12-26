<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class HandCustodyRequest extends FormRequest
{
    private const int MAX_ITEMS = 500;

    /** 999,999 units: more than anyone carries, and it catches a slipped key. */
    private const int MAX_QUANTITY_MILLI = 999_999_000;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'seller_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'list', 'max:'.self::MAX_ITEMS],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity_milli' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY_MILLI],
        ];
    }

    /** @return non-empty-array<int, int> keyed by product id */
    public function quantitiesMilli(): array
    {
        return array_column($this->validated('items'), 'quantity_milli', 'product_id');
    }
}
