<?php

use App\Actions\FetchDomainContentForOverviewAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);
});

test('handle fetches string content from api one', function (): void {
    Http::fake([
        'http://api-1/api/domains/12' => Http::response([
            'data' => [
                'id' => 12,
                'content' => 'Plain body',
                'last_written_by_user_id' => 9,
            ],
        ]),
    ]);

    $result = app(FetchDomainContentForOverviewAction::class)->handle(' api_1:12 ');

    expect($result)->toBe([
        'content' => 'Plain body',
        'last_written_by_user_id' => 9,
    ]);

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'http://api-1/api/domains/12'
            && $request->hasHeader('Master', 'test-master-token');
    });

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api-2'));
});

test('handle fetches nested content from api two and casts last writer', function (): void {
    Http::fake([
        'http://api-2/api/domains/34' => Http::response([
            'data' => [
                'id' => 34,
                'content' => [
                    'content' => '<p>Nested body</p>',
                ],
                'last_written_by_user_id' => '17',
            ],
        ]),
    ]);

    $result = app(FetchDomainContentForOverviewAction::class)->handle('api_2:34');

    expect($result)->toBe([
        'content' => '<p>Nested body</p>',
        'last_written_by_user_id' => 17,
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-2/api/domains/34');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api-1'));
});

test('handle returns defaults when data payload is missing or malformed', function (array $payload): void {
    Http::fake([
        'http://api-1/api/domains/1' => Http::response($payload),
    ]);

    $result = app(FetchDomainContentForOverviewAction::class)->handle('api_1:1');

    expect($result)->toBe([
        'content' => '',
        'last_written_by_user_id' => null,
    ]);
})->with([
    'missing data' => [[]],
    'non array data' => [['data' => 'not-an-array']],
]);

test('handle defaults unsupported content shapes and null last writer', function (): void {
    Http::fake([
        'http://api-1/api/domains/2' => Http::response([
            'data' => [
                'id' => 2,
                'content' => ['unexpected' => 'shape'],
                'last_written_by_user_id' => null,
            ],
        ]),
    ]);

    $result = app(FetchDomainContentForOverviewAction::class)->handle('api_1:2');

    expect($result)->toBe([
        'content' => '',
        'last_written_by_user_id' => null,
    ]);
});

test('handle defaults non string and non array content fields', function (mixed $content): void {
    Http::fake([
        'http://api-1/api/domains/3' => Http::response([
            'data' => [
                'id' => 3,
                'content' => $content,
                'last_written_by_user_id' => 5,
            ],
        ]),
    ]);

    $result = app(FetchDomainContentForOverviewAction::class)->handle('api_1:3');

    expect($result)->toBe([
        'content' => '',
        'last_written_by_user_id' => 5,
    ]);
})->with([
    'integer' => [123],
    'boolean' => [false],
]);

test('handle rejects invalid composite ids without sending a request', function (string $compositeId): void {
    Http::fake();

    try {
        app(FetchDomainContentForOverviewAction::class)->handle($compositeId);

        $this->fail('Expected validation exception was not thrown.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('id');
    }

    Http::assertNothingSent();
})->with([
    'empty' => [''],
    'unknown network' => ['api_3:1'],
    'missing separator' => ['api_1'],
    'non numeric id' => ['api_1:abc'],
]);
