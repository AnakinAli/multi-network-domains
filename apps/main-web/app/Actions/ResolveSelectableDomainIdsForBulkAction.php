<?php

namespace App\Actions;

class ResolveSelectableDomainIdsForBulkAction
{
    public function __construct(
        private readonly ListDomainsAction $listDomainsAction,
    ) {}

    /**
     * Walk every merged list page (same rules as the dashboard) and collect composite ids
     * for rows the user may bulk-edit, minus explicit exclusions.
     */
    public function handle(?string $search, int $userId, array $excludeIds): array
    {
        $perPage = 30;
        $excludeSet = array_fill_keys($excludeIds, true);
        $ids = [];
        $page = 1;
        $lastPage = 1;

        do {
            $result = $this->listDomainsAction->handle($search, $perPage, $page, $userId);
            $lastPage = max(1, (int) ($result['pagination']['last_page'] ?? 1));

            foreach ($result['data'] as $row) {
                if (! is_array($row) || ! isset($row['id']) || ! ($row['can_select'] ?? false)) {
                    continue;
                }

                $id = (string) $row['id'];

                if (! isset($excludeSet[$id])) {
                    $ids[] = $id;
                }
            }

            $page++;
        } while ($page <= $lastPage);

        return array_values(array_unique($ids));
    }
}
