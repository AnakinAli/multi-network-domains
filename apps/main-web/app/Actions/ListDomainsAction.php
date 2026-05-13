<?php

namespace App\Actions;

use App\Gateways\Api1Gateway;
use App\Gateways\Api2Gateway;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

class ListDomainsAction
{
    public function __construct(
        private readonly Api1Gateway $api1Gateway,
        private readonly Api2Gateway $api2Gateway,
    ) {}

    public function handle(?string $search, int $perPage, int $page, int $userId): array
    {
        $page = max(1, $page);

        $api1PerPage = (int) ceil($perPage / 2);
        $api2PerPage = (int) floor($perPage / 2);

        [$api1Response, $api2Response] = $this->getDomainsFromBothNetworks($search, $api1PerPage, $api2PerPage, $page);

        $api1LastPage = (int) ($api1Response['meta']['last_page'] ?? 1);
        $api2LastPage = (int) ($api2Response['meta']['last_page'] ?? 1);
        $lastPage = max($api1LastPage, $api2LastPage, 1);

        if ($page > $lastPage) {
            $page = $lastPage;
            [$api1Response, $api2Response] = $this->getDomainsFromBothNetworks($search, $api1PerPage, $api2PerPage, $page);
        }

        $api1Total = (int) ($api1Response['meta']['total'] ?? 0);
        $api2Total = (int) ($api2Response['meta']['total'] ?? 0);
        $total = $api1Total + $api2Total;

        $api1Rows = is_array($api1Response['data'] ?? null) ? $api1Response['data'] : [];
        $api2Rows = is_array($api2Response['data'] ?? null) ? $api2Response['data'] : [];

        $mergedRows = [];

        foreach ($api1Rows as $row) {
            if (is_array($row)) {
                $mergedRows[] = $this->normalizeDomainRow($row, 'api_1', $userId);
            }
        }

        foreach ($api2Rows as $row) {
            if (is_array($row)) {
                $mergedRows[] = $this->normalizeDomainRow($row, 'api_2', $userId);
            }
        }

        $api1ConsumedBeforeThisPage = min(($page - 1) * $api1PerPage, $api1Total);
        $api2ConsumedBeforeThisPage = min(($page - 1) * $api2PerPage, $api2Total);
        $consumedBeforeThisPage = $api1ConsumedBeforeThisPage + $api2ConsumedBeforeThisPage;
        $currentRowCount = count($mergedRows);

        $from = $currentRowCount === 0 ? null : $consumedBeforeThisPage + 1;
        $to = $currentRowCount === 0 ? null : $consumedBeforeThisPage + $currentRowCount;

        return [
            'data' => $mergedRows,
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

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function getDomainsFromBothNetworks(?string $search, int $api1PerPage, int $api2PerPage, int $page): array
    {
        $responses = Http::pool(function (Pool $pool) use ($search, $api1PerPage, $api2PerPage, $page): void {
            $this->api1Gateway->registerDomainsPool($pool, 'api_1', $search, $api1PerPage, $page);
            $this->api2Gateway->registerDomainsPool($pool, 'api_2', $search, $api2PerPage, $page);
        });

        /** @var array<string, mixed> $api1Response */
        $api1Response = isset($responses['api_1']) ? $responses['api_1']->throw()->json() : [];

        /** @var array<string, mixed> $api2Response */
        $api2Response = isset($responses['api_2']) ? $responses['api_2']->throw()->json() : [];

        return [$api1Response, $api2Response];
    }

    private function normalizeDomainRow(array $row, string $network, int $userId): array
    {
        $domainId = (int) ($row['id'] ?? 0);

        $contentBlock = isset($row['content']) && is_array($row['content']) ? $row['content'] : null;

        if ($contentBlock !== null) {
            $contentString = (string) ($contentBlock['content'] ?? '');
            $hasContent = $contentString !== '';
            $lastWrittenBy = array_key_exists('last_written_by_user_id', $contentBlock)
                ? $contentBlock['last_written_by_user_id']
                : null;
        } else {
            $contentString = '';
            $hasContent = (bool) ($row['has_content'] ?? false);
            $lastWrittenBy = array_key_exists('last_written_by_user_id', $row)
                ? $row['last_written_by_user_id']
                : null;
        }

        $lastWrittenByInt = $lastWrittenBy === null ? null : (int) $lastWrittenBy;

        $canSelect = ! $hasContent || $lastWrittenByInt !== $userId;

        return [
            'id' => "{$network}:{$domainId}",
            'network' => $network,
            'domain_id' => $domainId,
            'domain' => (string) ($row['domain'] ?? ''),
            'nameserver_1' => $row['nameserver_1'] ?? '',
            'nameserver_2' => $row['nameserver_2'] ?? '',
            'nameserver_3' => $row['nameserver_3'] ?? '',
            'nameserver_4' => $row['nameserver_4'] ?? '',
            'mx_record' => $row['mx_record'] ?? '',
            'a_record' => $row['a_record'] ?? '',
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
            'has_content' => $hasContent,
            'last_written_by' => $lastWrittenByInt,
            'can_select' => $canSelect,
            'content' => $contentString,
        ];
    }
}
