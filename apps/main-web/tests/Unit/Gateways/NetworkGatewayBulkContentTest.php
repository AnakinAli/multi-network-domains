<?php

use App\Gateways\Api1Gateway;
use App\Gateways\Api2Gateway;
use Illuminate\Http\Client\Pool;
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

test('bulk update sends put with master header and returns decoded json', function (string $gatewayClass, string $baseUrl): void {
    $items = [
        ['domain_id' => 7, 'content' => 'body-text'],
    ];
    $fixture = bulkDomainContentResourceWrapped(1, 0, []);

    Http::fake([
        $baseUrl.'/api/domains/content' => Http::response($fixture, 200),
    ]);

    $gateway = app($gatewayClass);

    $result = $gateway->bulkUpdate(55, $items);

    Http::assertSent(function (Request $request) use ($baseUrl, $items): bool {
        $master = $request->header('Master');

        return $request->url() === $baseUrl.'/api/domains/content'
            && $request->method() === 'PUT'
            && is_array($master)
            && ($master[0] ?? null) === 'test-master-token'
            && $request->data() === bulkDomainContentRequestBody(55, $items);
    });

    expect($result)->toEqual($fixture);
})->with([
    'api_1' => [Api1Gateway::class, 'http://api-1'],
    'api_2' => [Api2Gateway::class, 'http://api-2'],
]);

test('register domains pool sends get with master header and query params', function (string $gatewayClass, string $baseUrl): void {
    Http::fake([
        $baseUrl.'/api/domains*' => Http::response(['data' => []], 200),
    ]);

    $gateway = app($gatewayClass);

    Http::pool(function (Pool $pool) use ($gateway): void {
        $gateway->registerDomainsPool($pool, 'api_1', 'needle', 25, 3);
    });

    Http::assertSent(function (Request $request) use ($baseUrl): bool {
        $master = $request->header('Master');
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), $baseUrl.'/api/domains?')
            && $request->method() === 'GET'
            && is_array($master)
            && ($master[0] ?? null) === 'test-master-token'
            && $query === [
                'search' => 'needle',
                'per_page' => '25',
                'page' => '3',
            ];
    });
})->with([
    'api_1' => [Api1Gateway::class, 'http://api-1'],
    'api_2' => [Api2Gateway::class, 'http://api-2'],
]);

test('register bulk content pool sends put when items non empty', function (string $gatewayClass, string $baseUrl): void {
    $items = [
        ['domain_id' => 3, 'content' => 'pooled'],
    ];

    Http::fake([
        $baseUrl.'/api/domains/content' => Http::response(['ok' => true], 200),
    ]);

    $gateway = app($gatewayClass);

    Http::pool(function (Pool $pool) use ($gateway, $items): void {
        $gateway->registerBulkContentPool($pool, 'api_1', 88, $items);
    });

    Http::assertSent(function (Request $request) use ($baseUrl, $items): bool {
        $master = $request->header('Master');

        return $request->url() === $baseUrl.'/api/domains/content'
            && $request->method() === 'PUT'
            && is_array($master)
            && ($master[0] ?? null) === 'test-master-token'
            && $request->data() === bulkDomainContentRequestBody(88, $items);
    });
})->with([
    'api_1' => [Api1Gateway::class, 'http://api-1'],
    'api_2' => [Api2Gateway::class, 'http://api-2'],
]);

test('register bulk content pool does not send when items empty', function (string $gatewayClass): void {
    Http::fake();

    $gateway = app($gatewayClass);

    Http::pool(function (Pool $pool) use ($gateway): void {
        $gateway->registerBulkContentPool($pool, 'api_1', 1, []);
    });

    Http::assertNothingSent();
})->with([
    'api_1' => [Api1Gateway::class],
    'api_2' => [Api2Gateway::class],
]);
