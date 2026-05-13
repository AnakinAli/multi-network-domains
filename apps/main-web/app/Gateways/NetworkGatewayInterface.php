<?php

namespace App\Gateways;

use Illuminate\Http\Client\Pool;

interface NetworkGatewayInterface
{
    public function registerDomainsPool(Pool $pool, string $poolKey, ?string $search, int $perPage, int $page): void;

    /**
     * @return array<string, mixed>
     */
    public function getDomain(int $domainId): array;

    /**
     * @param  list<array{domain_id: int, content: string}>  $items
     * @return array<string, mixed>
     */
    public function bulkUpdate(int $updatedBy, array $items): array;
}
