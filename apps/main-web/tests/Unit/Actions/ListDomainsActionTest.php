<?php

use App\Actions\ListDomainsAction;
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

test('handle merges domains from both networks with pagination metadata', function (): void {
    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => [
                array_merge(emptyDomainRow(1, 'one.test'), [
                    'nameserver_1' => 'ns1.one.test',
                    'content' => [
                        'last_written_by_user_id' => 9,
                        'content' => 'Written by another user',
                    ],
                ]),
            ],
            'meta' => [
                'total' => 5,
                'last_page' => 2,
            ],
        ]),
        'http://api-2/api/domains*' => Http::response([
            'data' => [
                array_merge(emptyDomainRow(2, 'two.test'), [
                    'mx_record' => 'mail.two.test',
                    'content' => [
                        'last_written_by_user_id' => 7,
                        'content' => '',
                    ],
                ]),
            ],
            'meta' => [
                'total' => 4,
                'last_page' => 1,
            ],
        ]),
    ]);

    $result = app(ListDomainsAction::class)->handle(null, 10, 1, 7);

    expect($result['pagination'])->toMatchArray([
        'current_page' => 1,
        'per_page' => 10,
        'total' => 9,
        'last_page' => 2,
        'from' => 1,
        'to' => 2,
    ]);

    expect($result['data'])->toHaveCount(2)
        ->and($result['data'][0])->toMatchArray([
            'id' => 'api_1:1',
            'network' => 'api_1',
            'domain_id' => 1,
            'domain' => 'one.test',
            'nameserver_1' => 'ns1.one.test',
            'has_content' => true,
            'last_written_by' => 9,
            'can_select' => true,
            'content' => 'Written by another user',
        ])
        ->and($result['data'][1])->toMatchArray([
            'id' => 'api_2:2',
            'network' => 'api_2',
            'domain_id' => 2,
            'domain' => 'two.test',
            'mx_record' => 'mail.two.test',
            'has_content' => false,
            'last_written_by' => 7,
            'can_select' => true,
            'content' => '',
        ]);

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $request->url() === 'http://api-1/api/domains?per_page=5&page=1'
            && $request->hasHeader('Master', 'test-master-token')
            && ! array_key_exists('search', $query);
    });

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $request->url() === 'http://api-2/api/domains?per_page=5&page=1'
            && $request->hasHeader('Master', 'test-master-token')
            && ! array_key_exists('search', $query);
    });
});

test('handle normalizes empty and malformed network payloads', function (): void {
    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => 'not-a-list',
            'meta' => [
                'total' => 0,
                'last_page' => 1,
            ],
        ]),
        'http://api-2/api/domains*' => Http::response([
            'data' => [],
            'meta' => [
                'total' => 0,
                'last_page' => 1,
            ],
        ]),
    ]);

    $result = app(ListDomainsAction::class)->handle(null, 10, 1, 7);

    expect($result)->toMatchArray([
        'data' => [],
        'pagination' => [
            'current_page' => 1,
            'per_page' => 10,
            'total' => 0,
            'last_page' => 1,
            'from' => null,
            'to' => null,
        ],
    ]);
});

test('handle coerces requested pages below one and defaults missing row fields', function (): void {
    Http::fake(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect((int) $query['page'])->toBe(1);

        if (str_contains($request->url(), 'http://api-1')) {
            return Http::response([
                'data' => [
                    [
                        'id' => 11,
                        'domain' => 'content-without-writer.test',
                        'content' => [
                            'content' => 'No writer in payload',
                        ],
                    ],
                    [
                        'id' => 12,
                        'domain' => 'minimal.test',
                        'content' => 'not-an-array',
                    ],
                    'ignored-row',
                ],
                'meta' => [
                    'total' => 2,
                    'last_page' => 1,
                ],
            ]);
        }

        return Http::response([
            'data' => [],
            'meta' => [
                'total' => 0,
                'last_page' => 1,
            ],
        ]);
    });

    $result = app(ListDomainsAction::class)->handle(null, 10, -4, 7);

    expect($result['pagination'])->toMatchArray([
        'current_page' => 1,
        'total' => 2,
        'from' => 1,
        'to' => 2,
    ]);

    expect($result['data'])->toHaveCount(2)
        ->and($result['data'][0])->toMatchArray([
            'id' => 'api_1:11',
            'network' => 'api_1',
            'domain_id' => 11,
            'domain' => 'content-without-writer.test',
            'has_content' => true,
            'last_written_by' => null,
            'can_select' => true,
            'content' => 'No writer in payload',
        ])
        ->and($result['data'][1])->toMatchArray([
            'id' => 'api_1:12',
            'network' => 'api_1',
            'domain_id' => 12,
            'domain' => 'minimal.test',
            'nameserver_1' => '',
            'nameserver_2' => '',
            'nameserver_3' => '',
            'nameserver_4' => '',
            'mx_record' => '',
            'a_record' => '',
            'created_at' => null,
            'updated_at' => null,
            'has_content' => false,
            'last_written_by' => null,
            'can_select' => true,
            'content' => '',
        ]);
});

test('handle refetches the last available page when requested page is too high', function (): void {
    Http::fake(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect($request->hasHeader('Master', 'test-master-token'))->toBeTrue()
            ->and($query['search'])->toBe('needle');

        if ($request->url() === 'http://api-1/api/domains?search=needle&per_page=8&page=9') {
            return Http::response([
                'data' => [],
                'meta' => [
                    'total' => 12,
                    'last_page' => 2,
                ],
            ]);
        }

        if ($request->url() === 'http://api-2/api/domains?search=needle&per_page=7&page=9') {
            return Http::response([
                'data' => [],
                'meta' => [
                    'total' => 20,
                    'last_page' => 3,
                ],
            ]);
        }

        if ($request->url() === 'http://api-1/api/domains?search=needle&per_page=8&page=3') {
            return Http::response([
                'data' => [
                    emptyDomainRow(17, 'seventeen.com'),
                    array_merge(emptyDomainRow(18, 'eighteen.com'), [
                        'content' => [
                            'last_written_by_user_id' => 1,
                            'content' => 'Owned content',
                        ],
                    ]),
                ],
                'meta' => [
                    'total' => 12,
                    'last_page' => 2,
                ],
            ]);
        }

        if ($request->url() === 'http://api-2/api/domains?search=needle&per_page=7&page=3') {
            return Http::response([
                'data' => [
                    emptyDomainRow(21, 'twenty-one.com'),
                ],
                'meta' => [
                    'total' => 20,
                    'last_page' => 3,
                ],
            ]);
        }

        return Http::response([], 500);
    });

    $action = app(ListDomainsAction::class);

    $result = $action->handle('needle', 15, 9, 1);

    expect($result['pagination'])->toMatchArray([
        'current_page' => 3,
        'per_page' => 15,
        'total' => 32,
        'last_page' => 3,
        'from' => 27,
        'to' => 29,
    ]);

    expect($result['data'])->toHaveCount(3)
        ->and($result['data'][0]['id'])->toBe('api_1:17')
        ->and($result['data'][1]['id'])->toBe('api_1:18')
        ->and($result['data'][1]['last_written_by'])->toBe(1)
        ->and($result['data'][1]['can_select'])->toBeFalse()
        ->and($result['data'][2]['id'])->toBe('api_2:21');

    Http::assertSentCount(4);
});
