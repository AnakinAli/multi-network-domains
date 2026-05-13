<?php

namespace App\Actions;

use App\Gateways\Api1Gateway;
use App\Gateways\Api2Gateway;
use Illuminate\Validation\ValidationException;

class FetchDomainContentForOverviewAction
{
    public function __construct(
        private readonly Api1Gateway $api1Gateway,
        private readonly Api2Gateway $api2Gateway,
    ) {}

    /**
     * @return array{content: string, last_written_by_user_id: int|null}
     */
    public function handle(string $compositeId): array
    {
        $compositeId = trim($compositeId);

        if ($compositeId === '' || ! preg_match('/^(api_[12]):(\d+)$/', $compositeId, $matches)) {
            throw ValidationException::withMessages([
                'id' => [__('Invalid domain id.')],
            ]);
        }

        $network = $matches[1];
        $domainId = (int) $matches[2];

        $payload = $network === 'api_1'
            ? $this->api1Gateway->getDomain($domainId)
            : $this->api2Gateway->getDomain($domainId);

        /** @var array<string, mixed>|null $data */
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : null;

        if ($data === null) {
            return [
                'content' => '',
                'last_written_by_user_id' => null,
            ];
        }

        $contentField = $data['content'] ?? null;
        $body = match (true) {
            is_string($contentField) => $contentField,
            is_array($contentField) => (string) ($contentField['content'] ?? ''),
            default => '',
        };

        $lastWritten = $data['last_written_by_user_id'] ?? null;

        return [
            'content' => $body,
            'last_written_by_user_id' => $lastWritten === null ? null : (int) $lastWritten,
        ];
    }
}
