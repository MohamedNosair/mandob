<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Requests;

use App\Modules\Payments\Application\Data\Correction;
use Illuminate\Foundation\Http\FormRequest;

final class CorrectCollectionRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'was_minor' => ['required', 'integer'],
            'amount_minor' => ['required', 'integer', 'min:0', 'different:was_minor'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function correction(): Correction
    {
        return new Correction($this->user()->id, $this->integer('amount_minor'), $this->validated('reason'));
    }
}
