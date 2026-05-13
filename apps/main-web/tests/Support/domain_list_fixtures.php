<?php

/**
 * @return array<string, mixed>
 */
function emptyDomainRow(int $id, string $domain): array
{
    return [
        'id' => $id,
        'domain' => $domain,
        'nameserver_1' => null,
        'nameserver_2' => null,
        'nameserver_3' => null,
        'nameserver_4' => null,
        'mx_record' => null,
        'a_record' => null,
        'created_at' => '2026-01-01T00:00:00.000000Z',
        'updated_at' => '2026-01-01T00:00:00.000000Z',
        'has_content' => false,
        'last_written_by_user_id' => null,
    ];
}

/**
 * @param  list<array<string, mixed>>  $data
 * @return array<string, mixed>
 */
function paginatedDomainsBody(int $total, int $perPage, int $page, array $data): array
{
    $lastPage = max(1, (int) ceil($total / max($perPage, 1)));

    return [
        'data' => $data,
        'meta' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
            'from' => $total === 0 ? null : (($page - 1) * $perPage) + 1,
            'to' => $total === 0 ? null : min($page * $perPage, $total),
        ],
    ];
}
