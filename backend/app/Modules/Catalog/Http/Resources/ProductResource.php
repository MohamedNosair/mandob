<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Shared\Numbers\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
final class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'unit_price_minor' => Decimal::minor($this->unit_price),
            'is_active' => $this->is_active,
            'restock_at_milli' => $this->restock_at === null ? null : Decimal::milli($this->restock_at),
        ];
    }
}
