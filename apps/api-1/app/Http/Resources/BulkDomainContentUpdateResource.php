<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulkDomainContentUpdateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'created' => $this->resource['created'],
            'updated' => $this->resource['updated'],
            'failed' => $this->resource['failed'],
        ];
    }
}
