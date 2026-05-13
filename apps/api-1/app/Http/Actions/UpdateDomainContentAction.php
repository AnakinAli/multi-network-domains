<?php

namespace App\Http\Actions;

use App\Models\Domain;

class UpdateDomainContentAction
{
    private const int CHUNK_SIZE = 100;

    public function handle(array $data): array
    {
        $updatedBy = $data['updated_by'];

        $summary = [
            'created' => 0,
            'updated' => 0,
            'failed' => [],
        ];

        collect($data['items'])
            ->chunk(self::CHUNK_SIZE)
            ->each(function ($items) use ($updatedBy, &$summary) {
                foreach ($items as $item) {
                    $this->processItem($item, $updatedBy, $summary);
                }
            });

        return $summary;
    }

    private function processItem(array $item, int $updatedBy, array &$summary): void
    {
        $domainId = (int) $item['domain_id'];
        $domain = Domain::query()->with('content')->find($domainId);

        if (! $domain) {
            $summary['failed'][] = [
                'domain_id' => $domainId,
                'message' => 'Domain does not exist.',
            ];

            return;
        }

        $content = $domain->content;

        if ($content && (int) $content->last_written_by_user_id === $updatedBy) {
            $summary['failed'][] = [
                'domain_id' => $domainId,
                'message' => 'Content already exists for this domain by this user.',
            ];

            return;
        }

        if ($content) {
            $content->update([
                'content' => $item['content'],
                'last_written_by_user_id' => $updatedBy,
            ]);
            $summary['updated']++;

            return;
        }

        $domain->content()->create([
            'content' => $item['content'],
            'last_written_by_user_id' => $updatedBy,
        ]);

        $summary['created']++;
    }
}
