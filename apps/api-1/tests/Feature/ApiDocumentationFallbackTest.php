<?php

it('serves the API documentation HTML on the root path', function () {
    $response = $this->get('/');

    $response->assertSuccessful()
        ->assertSee('<title>API reference</title>', false)
        ->assertSee('HTTP API reference', false)
        ->assertSee('JSON APIs are under the', false)
        ->assertSee('Service authentication', false)
        ->assertSee('<code>Master</code>', false)
        ->assertSee('403 Forbidden', false)
        ->assertSee('/api/domains', false)
        ->assertSee('/api/domains/content', false)
        ->assertSee('DomainsIndexRequest', false)
        ->assertSee('DomainContentUpdateRequest', false)
        ->assertSee('updated_by', false)
        ->assertSee('BulkDomainContentUpdateResource', false);

    expect($response->getContent())->not->toContain((string) config('services.master.token'));
});

it('serves the same documentation on unknown paths via fallback', function () {
    $response = $this->get('/docs/anything-that-does-not-match');

    $response->assertSuccessful()
        ->assertSee('<title>API reference</title>', false)
        ->assertSee('Service authentication', false)
        ->assertSee('GET', false)
        ->assertSee('PUT', false)
        ->assertSee('per_page', false)
        ->assertSee('items', false);

    expect($response->getContent())->not->toContain((string) config('services.master.token'));
});

it('serves JSON from the domains API, not the fallback HTML view', function () {
    $response = $this->getJson('/api/domains?per_page=10&page=1', $this->masterApiHeaders());

    $response->assertSuccessful();
    expect($response->headers->get('Content-Type'))->toContain('application/json');
    expect($response->getContent())->not->toContain('HTTP API reference');
    $response->assertJsonStructure([
        'data',
        'links',
        'meta',
    ]);
});
