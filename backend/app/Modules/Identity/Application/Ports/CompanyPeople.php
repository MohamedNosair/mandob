<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

interface CompanyPeople
{
    /**
     * Who works in each company, for the platform's own screens. Nothing of what they sell.
     *
     * @return list<array{company_id: int, admins: list<array{id: int, name: string, phone: string, may_sell: bool}>, sellers_count: int, last_seen_at: string|null}>
     */
    public function all(): array;
}
