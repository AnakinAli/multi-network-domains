<?php

use App\Http\Actions\SearchDomainsAction;
use App\Models\Domain;

it('returns paginated domains with no search payload', function () {
    // Arrange
    dd(app()->environment());
    Domain::factory()->count(10)->create();
    $payload = [
        'per_page' => 10,
        'page' => 1,
    ];

    $result = app(SearchDomainsAction::class)->handle($payload);

    expect($result->total())->toBe(3);
});
