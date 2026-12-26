<?php

declare(strict_types=1);

namespace App\Modules\Stock\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CountStoreRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'was_milli' => ['present', 'nullable', 'integer'],
            'quantity_milli' => ['required', 'integer', 'min:0', 'max:'.HandCustodyRequest::MAX_QUANTITY_MILLI],
        ];
    }

    public function seenMilli(): ?int
    {
        return $this->validated('was_milli') === null ? null : $this->integer('was_milli');
    }
}
