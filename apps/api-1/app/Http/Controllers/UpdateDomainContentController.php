<?php

namespace App\Http\Controllers;

use App\Http\Actions\UpdateDomainContentAction;
use App\Http\Requests\DomainContentUpdateRequest;
use App\Http\Resources\BulkDomainContentUpdateResource;

class UpdateDomainContentController extends Controller
{
    public function __invoke(DomainContentUpdateRequest $request, UpdateDomainContentAction $action)
    {
        $result = $action->handle($request->validated());

        return BulkDomainContentUpdateResource::make($result);
    }
}
