<?php

namespace App\Http\Actions;

use App\Models\Domain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchDomainsAction
{
    private const int DEFAULT_PER_PAGE = 15;

    private const int DEFAULT_PAGE = 1;

    public function handle(array $data): LengthAwarePaginator
    {
        $perPage = (int) ($data['per_page'] ?? self::DEFAULT_PER_PAGE);
        $page = (int) ($data['page'] ?? self::DEFAULT_PAGE);

        return Domain::query()
            ->withExists('content')
            ->withAggregate('content', 'last_written_by_user_id')
            ->when($data['search'] ?? null, function (Builder $query, string $search) {
                $query->where('domain', 'like', "%{$search}%");
            })
            ->orderBy('id')
            ->paginate(
                perPage: $perPage,
                page: $page
            );
    }
}
