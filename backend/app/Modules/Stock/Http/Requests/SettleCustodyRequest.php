<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use App\Modules\Stock\Application\Data\Count;
use Illuminate\Foundation\Http\FormRequest;

final class SettleCustodyRequest extends FormRequest
{
    /** The most a DECIMAL(12, 2) holds. */
    private const int MAX_CASH_MINOR = 999_999_999_999;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Empty when a correction took everything back before anything was sold.
            'items' => ['present', 'list', 'max:'.HandCustodyRequest::MAX_ITEMS],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.expected_milli' => ['required', 'integer'],
            'items.*.returned_milli' => ['required', 'integer', 'min:0', 'max:'.HandCustodyRequest::MAX_QUANTITY_MILLI],
            'cash_expected_minor' => ['required', 'integer'],
            'cash_received_minor' => ['required', 'integer', 'min:0', 'max:'.self::MAX_CASH_MINOR],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function count(): Count
    {
        $items = $this->validated('items');

        return new Count(
            array_column($items, 'expected_milli', 'product_id'),
            array_column($items, 'returned_milli', 'product_id'),
            $this->integer('cash_expected_minor'),
            $this->integer('cash_received_minor'),
            $this->validated('notes'),
        );
    }
}
