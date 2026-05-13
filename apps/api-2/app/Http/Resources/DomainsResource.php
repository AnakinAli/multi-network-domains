<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DomainsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'domain' => $this->domain,
            'nameserver_1' => $this->nameserver_1,
            'nameserver_2' => $this->nameserver_2,
            'nameserver_3' => $this->nameserver_3,
            'nameserver_4' => $this->nameserver_4,
            'mx_record' => $this->mx_record,
            'a_record' => $this->a_record,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'content' => DomainContentResource::make($this->whenLoaded('content')),
        ];
    }
}
