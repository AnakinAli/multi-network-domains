<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\BulkUpdateDomainsContentAction;
use App\Actions\FetchDomainContentForOverviewAction;
use App\Actions\ListDomainsAction;
use App\Actions\ListSelectableDomainsForBulkPreviewAction;
use App\Actions\ResolveSelectableDomainIdsForBulkAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkContentPreviewRequest;
use App\Http\Requests\BulkUpdateDomainsContentRequest;
use App\Http\Requests\DomainOverviewRequest;
use App\Http\Requests\DomainsIndexRequest;
use App\Http\Resources\BulkContentPreviewResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DomainsController extends Controller
{
    public function __construct(
        private readonly ListDomainsAction $listDomainsAction,
        private readonly BulkUpdateDomainsContentAction $bulkUpdateDomainsContentAction,
        private readonly ResolveSelectableDomainIdsForBulkAction $resolveSelectableDomainIdsForBulkAction,
        private readonly ListSelectableDomainsForBulkPreviewAction $listSelectableDomainsForBulkPreviewAction,
        private readonly FetchDomainContentForOverviewAction $fetchDomainContentForOverviewAction,
    ) {}

    private function paginatedDomains(DomainsIndexRequest $request): array
    {
        $userId = (int) $request->user()->getAuthIdentifier();

        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 15, 30], true)) {
            $perPage = 10;
        }

        $page = max(1, (int) $request->query('page', 1));
        $searchRaw = trim((string) $request->query('search', ''));
        $search = $searchRaw === '' ? null : $searchRaw;

        return $this->listDomainsAction->handle(
            search: $search,
            perPage: $perPage,
            page: $page,
            userId: $userId,
        );
    }

    public function index(DomainsIndexRequest $request): View
    {
        $domains = $this->paginatedDomains($request);

        return view('dashboard.domains', [
            'domains' => $domains,
        ]);
    }

    public function ajax(DomainsIndexRequest $request): JsonResponse
    {
        $payload = $this->paginatedDomains($request);

        return response()->json($payload, 200, [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function bulkContent(BulkUpdateDomainsContentRequest $request): JsonResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();

        /** @var array{content: string, domain_ids?: list<string>, exclude_domain_ids?: list<string>, search?: string|null} $validated */
        $validated = $request->validated();

        if ($request->boolean('select_all')) {
            /** @var list<string> $exclude */
            $exclude = $validated['exclude_domain_ids'] ?? [];
            $searchRaw = $validated['search'] ?? null;
            $search = is_string($searchRaw) && trim($searchRaw) !== '' ? trim($searchRaw) : null;

            $compositeIds = $this->resolveSelectableDomainIdsForBulkAction->handle($search, $userId, $exclude);

            if ($compositeIds === []) {
                throw ValidationException::withMessages([
                    'select_all' => [__('No selectable domains match this save. Adjust your search or selection.')],
                ]);
            }

            if (count($compositeIds) > 5000) {
                throw ValidationException::withMessages([
                    'select_all' => [__('Too many selectable domains match this action. Use a narrower search.')],
                ]);
            }
        } else {
            /** @var list<string> $compositeIds */
            $compositeIds = $validated['domain_ids'] ?? [];
        }

        $result = $this->bulkUpdateDomainsContentAction->handle(
            updatedBy: $userId,
            content: $validated['content'],
            compositeIds: $compositeIds,
        );

        if ($result['failed'] !== []) {
            return response()->json([
                'message' => __('One or more networks could not save content.'),
                'failed' => $result['failed'],
            ], 502, [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        }

        if ($result['failed_domains'] !== []) {
            return response()->json([
                'message' => __('Some domain content could not be saved.'),
                'failed_domains' => $result['failed_domains'],
            ], 422, [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        }

        return response()->json([
            'message' => __('Content saved.'),
        ], 200, [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function bulkContentPreview(BulkContentPreviewRequest $request): JsonResponse
    {
        $userId = (int) $request->user()->getAuthIdentifier();

        /** @var array{select_all?: bool, search?: string|null, domain_ids?: list<string>, exclude_domain_ids?: list<string>} $validated */
        $validated = $request->validated();

        $searchRaw = $validated['search'] ?? null;
        $search = is_string($searchRaw) && trim($searchRaw) !== '' ? trim($searchRaw) : null;

        $selectAll = $request->boolean('select_all');

        /** @var list<string> $exclude */
        $exclude = $validated['exclude_domain_ids'] ?? [];

        /** @var list<string>|null $manualIds */
        $manualIds = $selectAll ? null : ($validated['domain_ids'] ?? null);

        $data = $this->listSelectableDomainsForBulkPreviewAction->handle(
            $search,
            $userId,
            $selectAll,
            $exclude,
            $manualIds,
            min(100, max(1, (int) $request->input('preview_limit', 100))),
        );

        return BulkContentPreviewResource::make($data)
            ->response()
            ->setEncodingOptions(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public function domainOverview(DomainOverviewRequest $request): JsonResponse
    {
        /** @var array{id: string} $validated */
        $validated = $request->validated();

        $payload = $this->fetchDomainContentForOverviewAction->handle($validated['id']);

        return response()->json($payload, 200, [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
