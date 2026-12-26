<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Contracts\InvoiceSummary;
use App\Modules\Invoicing\Application\Contracts\RefusedInvoices;

/**
 * What an invoice was each time the server refused it.
 * The data may be the very thing that was wrong, so whatever cannot be read is left out.
 */
final readonly class RefusedVersions
{
    public function __construct(private RefusedInvoices $refused, private CustomerDirectory $customers, private ProductCatalog $catalog) {}

    /** @return list<array<string, mixed>> oldest first */
    public function of(InvoiceSummary $invoice): array
    {
        return array_map(fn (array $version): array => [
            'refused_at' => $version['refused_at'],
            'errors' => $version['errors'],
            ...$this->customer($version['data']),
            'payment_type' => $this->text($version['data']['payment_type'] ?? null),
            'total_minor' => $this->whole($version['data']['total_minor'] ?? null),
            'paid_minor' => $this->whole($version['data']['paid_minor'] ?? null),
            'items' => $this->items($version['data']['items'] ?? null),
        ], $this->refused->versionsOf($invoice->sellerId, $invoice->uuid));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{customer_id: int|null, customer_name: string|null}
     */
    private function customer(array $data): array
    {
        $id = $this->whole($data['customer_id'] ?? null);
        $known = $id === null ? null : ($this->customers->names([$id])[$id] ?? null);

        // A customer the server does not have is only known by the name on the phone.
        return ['customer_id' => $id, 'customer_name' => $known ?? $this->text(data_get($data, 'new_customer.name')) ?? $this->text($data['customer_name'] ?? null)];
    }

    /** @return list<array{product_id: int, product_name: string|null, quantity_milli: int, unit_price_minor: int}> */
    private function items(mixed $items): array
    {
        $lines = [];

        foreach (is_array($items) ? $items : [] as $item) {
            [$id, $quantity, $price] = array_map(fn (string $key): ?int => $this->whole(data_get($item, $key)), ['product_id', 'quantity_milli', 'unit_price_minor']);

            if ($id !== null && $quantity !== null && $price !== null) {
                $lines[] = ['product_id' => $id, 'product_name' => null, 'quantity_milli' => $quantity, 'unit_price_minor' => $price];
            }
        }

        $products = $this->catalog->find(array_column($lines, 'product_id'));

        return array_map(fn (array $line): array => [...$line, 'product_name' => isset($products[$line['product_id']]) ? $products[$line['product_id']]->name : null], $lines);
    }

    private function whole(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
