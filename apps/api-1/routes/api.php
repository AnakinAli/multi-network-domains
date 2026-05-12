<?php

use App\Http\Controllers\SearchDomainsController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::get('domains', [SearchDomainsController::class])->name('domains.index');
});
