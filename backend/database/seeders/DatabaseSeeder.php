<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Customers\Infrastructure\Models\Area;
use App\Modules\Customers\Infrastructure\Models\Customer;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stock\Infrastructure\Models\StockAssignment;
use App\Modules\Stock\Infrastructure\Models\StockMovement;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** A small company to try both apps with. Local machines only. */
final class DatabaseSeeder extends Seeder
{
    private const string ADMIN_PHONE = '+201000000000';

    private const string SELLER_PHONE = '+201012345678';

    public function run(TenantContext $context): void
    {
        if (! app()->environment('local')) {
            $this->command->error('Demo data is for local machines only.');

            return;
        }

        $tenant = Tenant::query()->firstOrCreate(['slug' => 'demo'], ['name' => 'شركة التجربة']);
        $context->runAs($tenant->id, $this->seedCompany(...));
    }

    private function seedCompany(): void
    {
        $password = (string) random_int(100000, 999999);
        $adminPassword = Str::password(12, symbols: false);
        $admin = $this->user('الأدمن', self::ADMIN_PHONE, 'admin', $adminPassword);
        $seller = $this->user('سيد عبد الرحمن', self::SELLER_PHONE, 'seller', $password);

        foreach (['المعادي' => ['سوبر ماركت النور', 'بقالة الحاج محمود'], 'حلوان' => ['كشك المحطة', 'ماركت السلام']] as $area => $customers) {
            $areaId = Area::query()->firstOrCreate(['name' => $area])->id;

            foreach ($customers as $customer) {
                Customer::query()->firstOrCreate(['area_id' => $areaId, 'name' => $customer]);
            }
        }

        $this->assignStock($seller, $admin);
        $this->command->info('Seller login: '.self::SELLER_PHONE." / {$password}");
        $this->command->info('Admin login: '.self::ADMIN_PHONE." / {$adminPassword}");
    }

    private function user(string $name, string $phone, string $role, string $password): User
    {
        $user = User::query()->firstOrNew(['phone' => $phone]);
        $user->forceFill(['name' => $name, 'role' => $role, 'password' => $password])->save();

        return $user;
    }

    private function assignStock(User $seller, User $admin): void
    {
        $assignment = StockAssignment::query()->firstOrCreate(
            ['seller_id' => $seller->id, 'business_date' => today()->toDateString()],
            ['assigned_by' => $admin->id, 'assigned_at' => now()],
        );

        foreach ([['زيت 1 لتر', '72.50', '24'], ['سكر 1 كيلو', '31.00', '50'], ['شاي 250 جرام', '58.75', '30'], ['أرز 1 كيلو', '29.50', '40']] as $index => [$name, $price, $quantity]) {
            $product = Product::query()->firstOrCreate(['sku' => 'P'.($index + 1)], ['name' => $name, 'unit_price' => $price]);

            StockMovement::query()->firstOrCreate(
                ['assignment_id' => $assignment->id, 'product_id' => $product->id, 'type' => 'assign'],
                ['seller_id' => $seller->id, 'quantity' => $quantity, 'occurred_at' => now(), 'created_at' => now()],
            );
        }
    }
}
