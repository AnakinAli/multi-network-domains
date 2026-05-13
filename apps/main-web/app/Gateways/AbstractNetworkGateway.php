<?php

namespace App\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

abstract class AbstractNetworkGateway implements NetworkGatewayInterface
{
    private const int TIMEOUT_SECONDS = 15;

    private const int RETRY_TIMES = 2;

    private const int RETRY_SLEEP_MS = 100;

    protected readonly string $baseUrl;

    protected readonly string $masterToken;

    public function __construct()
    {
        $config = config('services.networks.'.$this->networkKey());
        $baseUrl = is_array($config) ? ($config['base_url'] ?? '') : '';
        $masterToken = is_array($config) ? ($config['master_token'] ?? '') : '';

        $this->baseUrl = rtrim((string) $baseUrl, '/');
        $this->masterToken = (string) $masterToken;
    }

    abstract protected function networkKey(): string;

    public function registerDomainsPool(Pool $pool, string $poolKey, ?string $search, int $perPage, int $page): void
    {
        $query = array_filter([
            'search' => $search,
            'per_page' => $perPage,
            'page' => $page,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $pool->as($poolKey)
            ->withHeaders([
                'Master' => $this->masterToken,
            ])
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
            ->get($this->baseUrl.'/api/domains', $query);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDomain(int $domainId): array
    {
        $response = Http::withHeaders([
            'Master' => $this->masterToken,
        ])
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
            ->get($this->baseUrl.'/api/domains/'.$domainId);

        /** @var array<string, mixed> */
        return $response->throw()->json();
    }

    /**
     * @param  list<array{domain_id: int, content: string}>  $items
     * @return array<string, mixed>
     */
    public function bulkUpdate(int $updatedBy, array $items): array
    {
        $response = $this->http()
            ->put('/api/domains/content', [
                'updated_by' => $updatedBy,
                'items' => $items,
            ]);

        /** @var array<string, mixed> */
        return $response->json();
    }

    /**
     * @param  list<array{domain_id: int, content: string}>  $items
     */
    public function registerBulkContentPool(Pool $pool, string $poolKey, int $updatedBy, array $items): void
    {
        if ($items === []) {
            return;
        }

        $pool->as($poolKey)
            ->withHeaders([
                'Master' => $this->masterToken,
            ])
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->put($this->baseUrl.'/api/domains/content', [
                'updated_by' => $updatedBy,
                'items' => $items,
            ]);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'Master' => $this->masterToken,
            ])
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS)
            ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
            ->throw();
    }
}
