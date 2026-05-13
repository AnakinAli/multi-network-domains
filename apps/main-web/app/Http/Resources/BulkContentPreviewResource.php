<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulkContentPreviewResource extends JsonResource
{
    /**
     * @return array{data: list<array{id: string, domain: string}>, count: int, pagination: array<string, int|null>}
     */
    public function toArray(Request $request): array
    {
        /** @var array{data?: list<array{id: string, domain: string}>, total?: int, pagination?: array<string, int|null>} $resource */
        $resource = $this->resource;

        return [
            'data' => $resource['data'] ?? [],
            'count' => (int) ($resource['total'] ?? 0),
            'pagination' => $resource['pagination'] ?? [],
        ];
    }
}
