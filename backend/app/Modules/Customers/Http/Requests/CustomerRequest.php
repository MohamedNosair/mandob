<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

use App\Shared\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CustomerRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(TenantContext $tenant): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('tenant_id', $tenant->id())],
            'phone' => ['present', 'nullable', 'string', 'max:30'],
            'address' => ['present', 'nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
