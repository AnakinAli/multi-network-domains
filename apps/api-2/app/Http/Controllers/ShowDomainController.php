<?php

namespace App\Http\Controllers;

use App\Http\Resources\DomainsResource;
use App\Models\Domain;

class ShowDomainController extends Controller
{
    public function __invoke(Domain $domain): DomainsResource
    {
        $domain->load('content');

        return DomainsResource::make($domain);
    }
}
