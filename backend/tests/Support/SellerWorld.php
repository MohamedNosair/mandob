<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Support\Str;

/** One company with a seller on a phone, one customer, and one product at 10.50 of which the seller holds 5. */
final class SellerWorld
{
    public Tenant $tenant;

    public User $seller;

    public string $token;

    public string $prefix;

    public Customer $customer;

    public Product $product;

    public StockAssignment $assignment;

    private int $nextNumber = 1;

    public function __construct()
    {
        $this->tenant = Tenant::factory()->create();
        $this->inside(function (): void {
            $admin = User::factory()->admin()->create();
            $this->seller = User::factory()->create();
            $access = app(Devices::class)->grantAccess($this->seller->id, (string) Str::uuid(), null);
            $this->token = $access->token;
            $this->prefix = $access->invoicePrefix;
            $area = Area::query()->create(['name' => 'المعادي']);
            $this->customer = Customer::query()->create(['area_id' => $area->id, 'name' => 'سوبر ماركت النور']);
            $this->product = Product::query()->create(['sku' => 'P1', 'name' => 'منتج 1', 'unit_price' => '10.50']);
            $this->assignment = StockAssignment::query()->create([
                'seller_id' => $this->seller->id, 'business_date' => '2026-12-26', 'assigned_by' => $admin->id, 'assigned_at' => now(),
            ])->refresh();
            StockMovement::query()->create([
                'seller_id' => $this->seller->id, 'product_id' => $this->product->id, 'assignment_id' => $this->assignment->id,
                'type' => 'assign', 'quantity' => '5.000', 'occurred_at' => now(), 'created_at' => now(),
            ]);
        });
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function inside(Closure $callback): mixed
    {
        return app(TenantContext::class)->runAs($this->tenant->id, $callback);
    }

    /**
     * A valid cash invoice for 2 units: 21.00.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function invoice(array $overrides = []): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'device_number' => sprintf('%s-%06d', $this->prefix, $this->nextNumber++),
            'customer_id' => $this->customer->id,
            'assignment_id' => $this->assignment->id,
            'business_date' => '2026-12-26',
            'issued_at' => now()->subHour()->toIso8601String(),
            'payment_type' => 'cash',
            'total_minor' => 2100,
            'paid_minor' => 2100,
            'items' => [$this->item(2000)],
            'installments' => [],
            'location' => ['status' => 'captured', 'latitude' => 30.0444196, 'longitude' => 31.2357116, 'accuracy_m' => 12.5, 'captured_at' => now()->subHour()->toIso8601String()],
            ...$overrides,
        ];
    }

    /** @return array<string, int> */
    public function item(int $quantityMilli, int $unitPriceMinor = 1050): array
    {
        return [
            'product_id' => $this->product->id,
            'quantity_milli' => $quantityMilli,
            'unit_price_minor' => $unitPriceMinor,
            'line_total_minor' => (int) round($quantityMilli * $unitPriceMinor / 1000),
        ];
    }

    public function stockBalance(): string
    {
        return $this->inside(fn (): string => (string) StockMovement::query()->where('assignment_id', $this->assignment->id)->sum('quantity'));
    }
}
