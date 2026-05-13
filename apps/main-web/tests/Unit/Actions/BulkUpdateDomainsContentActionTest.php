<?php

use App\Actions\BulkUpdateDomainsContentAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);
});

test('handle returns empty failures and sends nothing when composite ids are empty or invalid', function (): void {
    Http::fake();

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(1, 'x', []);

    expect($result)->toEqual(['failed' => [], 'failed_domains' => []]);
    Http::assertNothingSent();

    $result = $action->handle(1, 'x', ['not-a-composite', 'api_3:1', 'bad']);

    expect($result)->toEqual(['failed' => [], 'failed_domains' => []]);
    Http::assertNothingSent();
});

test('handle dedupes duplicate composite ids per network', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(bulkDomainContentResourceWrapped(1, 0, []), 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $action->handle(10, 'same', ['api_1:1', 'api_1:1', 'api_1:1']);

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'http://api-1/api/domains/content'
            && count((array) data_get($request->data(), 'items')) === 1
            && data_get($request->data(), 'items.0.domain_id') === 1
            && data_get($request->data(), 'items.0.content') === 'same';
    });
});

test('handle only calls api one when all ids target api one', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(bulkDomainContentResourceWrapped(1, 0, []), 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $action->handle(2, 'c', ['api_1:5', 'api_1:6']);

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'api-1'));
    Http::assertNotSent(fn (Request $r): bool => str_contains($r->url(), 'api-2'));
});

test('handle only calls api two when all ids target api two', function (): void {
    Http::fake([
        'http://api-2/api/domains/content' => Http::response(bulkDomainContentResourceWrapped(0, 1, []), 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $action->handle(2, 'c', ['api_2:9']);

    Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'api-2'));
    Http::assertNotSent(fn (Request $r): bool => str_contains($r->url(), 'api-1'));
});

test('handle records transport failure for failed network response', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(['err' => true], 500),
        'http://api-2/api/domains/content' => Http::response(bulkDomainContentResourceWrapped(1, 0, []), 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(3, 'x', ['api_1:1', 'api_2:2']);

    expect($result['failed_domains'])->toBe([]);
    expect($result['failed'])->toHaveKey('api_1')
        ->and($result['failed']['api_1']['status'])->toBe(500)
        ->and($result['failed']['api_1']['body'])->toBeString()->not->toBeEmpty();
});

test('handle maps logical failures from wrapped data payload', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(
            bulkDomainContentResourceWrapped(0, 0, [
                ['domain_id' => 10, 'message' => 'Content already exists for this domain by this user.'],
            ]),
            200,
        ),
        'http://api-2/api/domains/content' => Http::response(bulkDomainContentResourceWrapped(1, 0, []), 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(4, 'x', ['api_1:10', 'api_2:20']);

    expect($result['failed'])->toBe([]);
    expect($result['failed_domains'])->toBe([
        [
            'id' => 'api_1:10',
            'message' => 'Content already exists for this domain by this user.',
        ],
    ]);
});

test('handle maps logical failures when failed array is at json root', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(
            bulkDomainContentResourceAtRoot(0, 0, [
                ['domain_id' => 3, 'message' => 'root shaped'],
            ]),
            200,
        ),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(1, 'x', ['api_1:3']);

    expect($result['failed_domains'])->toBe([
        ['id' => 'api_1:3', 'message' => 'root shaped'],
    ]);
});

test('handle yields no failed domains when response body is not json object', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response('plain', 200, ['Content-Type' => 'text/plain']),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(1, 'x', ['api_1:1']);

    expect($result['failed_domains'])->toBe([]);
});

test('handle yields no failed domains when response data is not an array', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(['data' => 'not-array'], 200),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(1, 'x', ['api_1:1']);

    expect($result['failed_domains'])->toBe([]);
});

test('handle skips non array failure rows and invalid domain ids', function (): void {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(
            bulkDomainContentResourceWrapped(0, 0, [
                'not-an-array',
                ['message' => 'missing domain id'],
                ['domain_id' => 0, 'message' => 'zero id'],
                ['domain_id' => 7, 'message' => 12345],
            ]),
            200,
        ),
    ]);

    $action = app(BulkUpdateDomainsContentAction::class);

    $result = $action->handle(1, 'x', ['api_1:7']);

    expect($result['failed_domains'])->toBe([
        ['id' => 'api_1:7', 'message' => 'Unknown error.'],
    ]);
});
