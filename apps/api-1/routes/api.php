<?php

use App\Http\Controllers\SearchDomainsController;
use App\Http\Controllers\ShowDomainController;
use App\Http\Controllers\UpdateDomainContentController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::get('domains', SearchDomainsController::class)->name('domains.index');
    Route::get('domains/{domain}', ShowDomainController::class)->name('domains.show');
    Route::put('domains/content', UpdateDomainContentController::class)->name('domains.content.update');
});
