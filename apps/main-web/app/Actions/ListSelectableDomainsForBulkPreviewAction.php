<?php

namespace App\Actions;

use Illuminate\Validation\ValidationException;

class ListSelectableDomainsForBulkPreviewAction
{
    /**
     * Merged-list page size for preview walks. Larger than the dashboard table (30) to cut
     * sequential Http::pool round-trips to both networks when counting/selecting domains.
     */
    private const int LIST_PAGE_SIZE = 100;

    public function __construct(
        private readonly ListDomainsAction $listDomainsAction,
    ) {}

    /**
     * @param  list<string>  $excludeIds
     * @param  list<string>|null  $manualIds  composite ids when not using select-all
     * @return array{items: list<array{id: string, domain: string}>, total: int, preview_limit: int, has_more: bool}
     */
    public function handle(
        ?string $search,
        int $userId,
        bool $selectAll,
        array $excludeIds,
        ?array $manualIds,
        int $previewLimit = 100,
    ): array {
        $previewLimit = min(100, max(1, $previewLimit));

        if ($selectAll) {
            return $this->previewSelectAll($search, $userId, $excludeIds, $previewLimit);
        }

        $targetIds = array_values(array_unique($manualIds ?? []));

        if ($targetIds === []) {
            return [
                'items' => [],
                'total' => 0,
                'preview_limit' => $previewLimit,
                'has_more' => false,
            ];
        }

        if (count($targetIds) > 5000) {
            throw ValidationException::withMessages([
                'select_all' => [__('Too many selectable domains match this action. Use a narrower search.')],
            ]);
        }

        $idSet = array_fill_keys($targetIds, true);
        /** @var array<string, array{id: string, domain: string}> $byId */
        $byId = [];
        $listPerPage = self::LIST_PAGE_SIZE;
        $listPage = 1;
        $listLastPage = 1;

        do {
            $result = $this->listDomainsAction->handle($search, $listPerPage, $listPage, $userId);
            $listLastPage = max(1, (int) ($result['pagination']['last_page'] ?? 1));

            foreach ($result['data'] as $row) {
                if (! is_array($row) || ! ($row['can_select'] ?? false)) {
                    continue;
                }

                $id = (string) ($row['id'] ?? '');

                if ($id === '' || ! isset($idSet[$id])) {
                    continue;
                }

                $byId[$id] = [
                    'id' => $id,
                    'domain' => (string) ($row['domain'] ?? ''),
                ];
            }

            if (count($byId) === count($idSet)) {
                break;
            }

            $listPage++;
        } while ($listPage <= $listLastPage);

        /** @var list<array{id: string, domain: string}> $ordered */
        $ordered = [];

        foreach ($targetIds as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        $total = count($ordered);

        return [
            'items' => array_slice($ordered, 0, $previewLimit),
            'total' => $total,
            'preview_limit' => $previewLimit,
            'has_more' => $total > $previewLimit,
        ];
    }

    /**
     * @param  list<string>  $excludeIds
     * @return array{items: list<array{id: string, domain: string}>, total: int, preview_limit: int, has_more: bool}
     */
    private function previewSelectAll(?string $search, int $userId, array $excludeIds, int $previewLimit): array
    {
        $excludeSet = array_fill_keys($excludeIds, true);
        /** @var list<array{id: string, domain: string}> $items */
        $items = [];
        $total = 0;

        $listPerPage = self::LIST_PAGE_SIZE;
        $listPage = 1;
        $listLastPage = 1;

        do {
            $result = $this->listDomainsAction->handle($search, $listPerPage, $listPage, $userId);
            $listLastPage = max(1, (int) ($result['pagination']['last_page'] ?? 1));

            foreach ($result['data'] as $row) {
                if (! is_array($row) || ! ($row['can_select'] ?? false)) {
                    continue;
                }

                $id = (string) ($row['id'] ?? '');

                if ($id === '' || isset($excludeSet[$id])) {
                    continue;
                }

                $total++;

                if ($total > 5000) {
                    throw ValidationException::withMessages([
                        'select_all' => [__('Too many selectable domains match this action. Use a narrower search.')],
                    ]);
                }

                if (count($items) < $previewLimit) {
                    $items[] = [
                        'id' => $id,
                        'domain' => (string) ($row['domain'] ?? ''),
                    ];
                }
            }

            $listPage++;
        } while ($listPage <= $listLastPage);

        return [
            'items' => $items,
            'total' => $total,
            'preview_limit' => $previewLimit,
            'has_more' => $total > $previewLimit,
        ];
    }
}
