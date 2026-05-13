<?php

namespace App\Gateways;

interface NetworkGatewayInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getDomains(?string $search, int $perPage, int $page): array;

    /**
     * @param  list<array{domain_id: int, content: string}>  $items
     * @return array<string, mixed>
     */
    public function bulkUpdate(int $updatedBy, array $items): array;
}
