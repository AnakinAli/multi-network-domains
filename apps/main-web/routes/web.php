<?php

use App\Http\Controllers\Dashboard\DomainsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return redirect()->route('dashboard.domains');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard/domains', [DomainsController::class, 'index'])->name('dashboard.domains');
    Route::get('/ajax/domains', [DomainsController::class, 'ajax'])->name('ajax.domains');
    Route::get('/ajax/domains/overview', [DomainsController::class, 'domainOverview'])->name('ajax.domains.overview');
    Route::post('/ajax/domains/bulk-content/preview', [DomainsController::class, 'bulkContentPreview'])->name('ajax.domains.bulk-content.preview');
    Route::post('/ajax/domains/bulk-content', [DomainsController::class, 'bulkContent'])->name('ajax.domains.bulk-content');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::fallback(function () {
    return redirect()->route('dashboard.domains');
});
