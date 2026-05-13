<?php

use App\Http\Actions\SearchDomainsAction;
use App\Models\Domain;

it('filters domains by search term', function () {
    // Arrange
    Domain::factory()->create(['domain' => 'example.com']);
    Domain::factory()->create(['domain' => 'google.com']);
    Domain::factory()->create(['domain' => 'another-example.net']);

    $payload = [
        'search' => 'example',
        'per_page' => 10,
        'page' => 1,
    ];

    // Act
    $result = app(SearchDomainsAction::class)->handle($payload);

    // Assert
    expect($result->total())->toBe(2)
        ->and(collect($result->items())->pluck('domain')->all())
        ->toBe([
            'example.com',
            'another-example.net',
        ]);
});

it('respects custom per page and page', function () {
    // Arrange
    Domain::factory()->count(25)->create();

    $payload = [
        'per_page' => 10,
        'page' => 2,
    ];

    // Act
    $result = app(SearchDomainsAction::class)->handle($payload);

    // Assert
    expect($result->total())->toBe(25)
        ->and($result->perPage())->toBe(10)
        ->and($result->currentPage())->toBe(2)
        ->and($result->count())->toBe(10);
});

it('uses default pagination when page parameters are omitted', function () {
    // Arrange
    Domain::factory()->count(20)->create();

    // Act
    $result = app(SearchDomainsAction::class)->handle([]);

    // Assert
    expect($result->total())->toBe(20)
        ->and($result->perPage())->toBe(15)
        ->and($result->currentPage())->toBe(1)
        ->and($result->count())->toBe(15);
});
