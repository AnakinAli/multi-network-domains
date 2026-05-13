<?php

namespace App\Actions;

use App\Gateways\Api1Gateway;
use App\Gateways\Api2Gateway;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class BulkUpdateDomainsContentAction
{
    public function __construct(
        private readonly Api1Gateway $api1Gateway,
        private readonly Api2Gateway $api2Gateway,
    ) {}

    public function handle(int $updatedBy, string $content, array $compositeIds): array
    {
        $compositeIds = array_values(array_unique($compositeIds));

        $api1Items = [];

        $api2Items = [];

        foreach ($compositeIds as $compositeId) {
            if (! preg_match('/^(api_[12]):(\d+)$/', $compositeId, $matches)) {
                continue;
            }

            $network = $matches[1];
            $domainId = (int) $matches[2];
            $item = ['domain_id' => $domainId, 'content' => $content];

            if ($network === 'api_1') {
                $api1Items[] = $item;
            } else {
                $api2Items[] = $item;
            }
        }

        $failed = [];

        $failedDomains = [];

        if ($api1Items === [] && $api2Items === []) {
            return ['failed' => $failed, 'failed_domains' => $failedDomains];
        }

        $responses = Http::pool(function (Pool $pool) use ($updatedBy, $api1Items, $api2Items): void {
            $this->api1Gateway->registerBulkContentPool($pool, 'api_1', $updatedBy, $api1Items);
            $this->api2Gateway->registerBulkContentPool($pool, 'api_2', $updatedBy, $api2Items);
        });

        foreach (['api_1', 'api_2'] as $key) {
            if (! isset($responses[$key])) {
                continue;
            }

            $response = $responses[$key];

            if ($response->failed()) {
                $failed[$key] = [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ];

                continue;
            }

            foreach ($this->logicalFailuresFromResponse($response) as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $domainId = isset($item['domain_id']) ? (int) $item['domain_id'] : 0;
                $message = isset($item['message']) && is_string($item['message'])
                    ? $item['message']
                    : 'Unknown error.';

                if ($domainId <= 0) {
                    continue;
                }

                $failedDomains[] = [
                    'id' => "{$key}:{$domainId}",
                    'message' => $message,
                ];
            }
        }

        return ['failed' => $failed, 'failed_domains' => $failedDomains];
    }

    private function logicalFailuresFromResponse(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            return [];
        }

        $payload = $json['data'] ?? $json;

        if (! is_array($payload)) {
            return [];
        }

        $failed = $payload['failed'] ?? [];

        return is_array($failed) ? $failed : [];
    }
}
