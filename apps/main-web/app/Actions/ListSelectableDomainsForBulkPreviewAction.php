<?php

namespace App\Actions;

use Illuminate\Validation\ValidationException;

class ListSelectableDomainsForBulkPreviewAction
{
    public function __construct(
        private readonly ListDomainsAction $listDomainsAction,
        private readonly ResolveSelectableDomainIdsForBulkAction $resolveSelectableDomainIdsForBulkAction,
    ) {}

    /**
     * @param  list<string>  $excludeIds
     * @param  list<string>|null  $manualIds  composite ids when not using select-all
     * @return array{data: list<array{id: string, domain: string}>, total: int, pagination: array{current_page: int, per_page: int, total: int, last_page: int, from: int|null, to: int|null}}
     */
    public function handle(
        ?string $search,
        int $userId,
        bool $selectAll,
        array $excludeIds,
        ?array $manualIds,
        int $page = 1,
        int $perPage = 100,
    ): array {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        if ($selectAll) {
            /** @var list<string> $targetIds */
            $targetIds = $this->resolveSelectableDomainIdsForBulkAction->handle($search, $userId, $excludeIds);
        } else {
            $targetIds = array_values(array_unique($manualIds ?? []));
        }

        if ($targetIds === []) {
            return [
                'data' => [],
                'total' => 0,
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                    'last_page' => 1,
                    'from' => null,
                    'to' => null,
                ],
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
        $listPerPage = 30;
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
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $paged = array_slice($ordered, ($page - 1) * $perPage, $perPage);
        $from = $paged === [] ? null : (($page - 1) * $perPage) + 1;
        $to = $paged === [] ? null : min($from + count($paged) - 1, $total);

        return [
            'data' => $paged,
            'total' => $total,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'from' => $from,
                'to' => $to,
            ],
        ];
    }
}
