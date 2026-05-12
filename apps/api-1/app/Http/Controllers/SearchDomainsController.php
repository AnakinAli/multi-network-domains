<?php

namespace App\Http\Controllers;

use App\Http\Actions\SearchDomainsAction;
use App\Http\Requests\DomainsIndexRequest;
use App\Http\Resources\DomainsResource;

class SearchDomainsController extends Controller
{
    public function __invoke(DomainsIndexRequest $request, SearchDomainsAction $action)
    {
        $result = $action->handle($request->validated());

        return DomainsResource::collection($result);
    }
}
