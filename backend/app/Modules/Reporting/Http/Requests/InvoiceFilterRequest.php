<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Http\Requests;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Contracts\InvoiceFilter;
use Illuminate\Foundation\Http\FormRequest;

final class InvoiceFilterRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'seller_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:open,paid'],
            'payment_type' => ['nullable', 'in:cash,installments,deferred'],
            'needs_review' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filter(CustomerDirectory $customers): InvoiceFilter
    {
        $search = $this->validated('search');

        return new InvoiceFilter(
            $this->validated('from'),
            $this->validated('to'),
            $this->integer('seller_id') ?: null,
            $this->integer('area_id') ?: null,
            $this->integer('customer_id') ?: null,
            $search,
            $search === null ? [] : $customers->matching($search),
            match ($this->validated('status')) {
                'open' => false,
                'paid' => true,
                default => null,
            },
            $this->boolean('needs_review'),
            $this->validated('payment_type'),
        );
    }
}
