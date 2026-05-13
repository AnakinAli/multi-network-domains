<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulkContentPreviewResource extends JsonResource
{
    /**
     * @return array{
     *     items: list<array{id: string, domain: string}>,
     *     data: list<array{id: string, domain: string}>,
     *     total: int,
     *     count: int,
     *     preview_limit: int,
     *     has_more: bool
     * }
     */
    public function toArray(Request $request): array
    {
        /** @var array{items?: list<array{id: string, domain: string}>, total?: int, preview_limit?: int, has_more?: bool} $resource */
        $resource = $this->resource;

        $items = $resource['items'] ?? [];
        $total = (int) ($resource['total'] ?? 0);
        $previewLimit = (int) ($resource['preview_limit'] ?? 100);
        $hasMore = (bool) ($resource['has_more'] ?? false);

        return [
            'items' => $items,
            'data' => $items,
            'total' => $total,
            'count' => $total,
            'preview_limit' => $previewLimit,
            'has_more' => $hasMore,
        ];
    }
}
