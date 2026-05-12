<?php

namespace App\Http\Actions;

use App\Models\Domain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchDomainsAction
{
    public function handle(array $data): LengthAwarePaginator
    {
        return Domain::query()
            ->with('content')
            ->when($data['search'] ?? null, function (Builder $query, string $search) {
                $query->where('domain', 'like', "%{$search}%");
            })
            ->orderBy('id')
            ->paginate(
                perPage: $data['per_page'],
                page: $data['page']
            );
    }
}
