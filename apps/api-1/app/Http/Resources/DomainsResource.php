<?php

namespace App\Http\Resources;

use App\Models\Domain;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DomainsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Domain $domain */
        $domain = $this->resource;

        if ($domain->relationLoaded('content')) {
            $hasContent = $domain->content !== null;
            $lastWrittenByUserId = $hasContent && $domain->content->last_written_by_user_id !== null
                ? (int) $domain->content->last_written_by_user_id
                : null;
        } else {
            $hasContent = (bool) ($domain->content_exists ?? false);
            $lastWrittenByUserId = $hasContent
                ? (isset($domain->content_last_written_by_user_id)
                    ? (int) $domain->content_last_written_by_user_id
                    : null)
                : null;
        }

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
            'has_content' => $hasContent,
            'last_written_by_user_id' => $lastWrittenByUserId,
            'content' => $this->when(
                $domain->relationLoaded('content') && $domain->content !== null,
                fn () => DomainContentResource::make($domain->content),
            ),
        ];
    }
}
