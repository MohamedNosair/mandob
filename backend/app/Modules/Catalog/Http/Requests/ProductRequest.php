<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Shared\Numbers\Decimal;
use Illuminate\Foundation\Http\FormRequest;

final class ProductRequest extends FormRequest
{
    /** The most a DECIMAL(12, 2) holds. */
    private const int MAX_PRICE_MINOR = 999_999_999_999;

    private const int MAX_QUANTITY_MILLI = 999_999_000;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'unit_price_minor' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PRICE_MINOR],
            'is_active' => ['required', 'boolean'],
            'restock_at_milli' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_QUANTITY_MILLI],
        ];
    }

    /** @return array<string, mixed> */
    public function attributesToSave(): array
    {
        $restockAt = $this->validated('restock_at_milli');

        return [
            'sku' => $this->validated('sku'),
            'name' => $this->validated('name'),
            'unit_price' => Decimal::money($this->integer('unit_price_minor')),
            'is_active' => $this->boolean('is_active'),
            'restock_at' => $restockAt === null ? null : Decimal::quantity((int) $restockAt),
        ];
    }
}
