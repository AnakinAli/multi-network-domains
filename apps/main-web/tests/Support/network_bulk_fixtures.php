<?php

/**
 * @param  list<array{domain_id: int, content: string}>  $items
 * @return array{updated_by: int, items: list<array{domain_id: int, content: string}>}
 */
function bulkDomainContentRequestBody(int $updatedBy, array $items): array
{
    return [
        'updated_by' => $updatedBy,
        'items' => $items,
    ];
}

/**
 * Shape returned by downstream APIs via BulkDomainContentUpdateResource (wrapped in `data`).
 *
 * @param  list<array<string, mixed>>  $failed
 * @return array{data: array{created: int, updated: int, failed: list<array<string, mixed>>}}
 */
function bulkDomainContentResourceWrapped(int $created, int $updated, array $failed): array
{
    return [
        'data' => [
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
        ],
    ];
}

/**
 * Same resource fields at JSON root (main-web action accepts both via `$json['data'] ?? $json`).
 *
 * @param  list<array<string, mixed>>  $failed
 * @return array{created: int, updated: int, failed: list<array<string, mixed>>}
 */
function bulkDomainContentResourceAtRoot(int $created, int $updated, array $failed): array
{
    return [
        'created' => $created,
        'updated' => $updated,
        'failed' => $failed,
    ];
}
