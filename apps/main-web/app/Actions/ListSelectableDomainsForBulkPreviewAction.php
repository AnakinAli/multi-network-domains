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
     * @return list<array{id: string, domain: string}>
     */
    public function handle(
        ?string $search,
        int $userId,
        bool $selectAll,
        array $excludeIds,
        ?array $manualIds,
    ): array {
        if ($selectAll) {
            /** @var list<string> $targetIds */
            $targetIds = $this->resolveSelectableDomainIdsForBulkAction->handle($search, $userId, $excludeIds);
        } else {
            $targetIds = array_values(array_unique($manualIds ?? []));
        }

        if ($targetIds === []) {
            return [];
        }

        if (count($targetIds) > 5000) {
            throw ValidationException::withMessages([
                'select_all' => [__('Too many selectable domains match this action. Use a narrower search.')],
            ]);
        }

        $idSet = array_fill_keys($targetIds, true);
        /** @var array<string, array{id: string, domain: string}> $byId */
        $byId = [];
        $perPage = 30;
        $page = 1;
        $lastPage = 1;

        do {
            $result = $this->listDomainsAction->handle($search, $perPage, $page, $userId);
            $lastPage = max(1, (int) ($result['pagination']['last_page'] ?? 1));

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

            $page++;
        } while ($page <= $lastPage);

        /** @var list<array{id: string, domain: string}> $ordered */
        $ordered = [];

        foreach ($targetIds as $id) {
            if (isset($byId[$id])) {
                $ordered[] = $byId[$id];
            }
        }

        return $ordered;
    }
}
