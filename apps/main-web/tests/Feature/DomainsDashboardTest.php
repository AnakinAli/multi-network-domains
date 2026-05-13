<?php

use App\Actions\ListDomainsAction;
use App\Actions\ResolveSelectableDomainIdsForBulkAction;
use App\Models\User;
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

test('guests are redirected from the domains dashboard', function () {
    $response = $this->get(route('dashboard.domains'));

    $response->assertRedirect(route('login'));
});

test('authenticated users hitting dashboard are redirected to domains', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('dashboard.domains'));
});

test('verified users can view the domains dashboard', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(1, 'a.com')]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(1, 'b.com')]), 200),
    ]);
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard.domains'));

    $response->assertSuccessful();
    $response->assertSee('Domains', false);
});

test('ajax domains returns json with pagination', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(1, 'a.com')]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(1, 'b.com')]), 200),
    ]);
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->getJson(route('ajax.domains', [
            'per_page' => 10,
            'page' => 1,
        ]));

    $response->assertOk();
    $response->assertJsonStructure([
        'data',
        'pagination' => [
            'current_page',
            'per_page',
            'total',
            'last_page',
            'from',
            'to',
        ],
    ]);

    $first = $response->json('data.0');
    expect($first)->toHaveKeys([
        'id',
        'domain',
        'nameserver_1',
        'nameserver_2',
        'nameserver_3',
        'nameserver_4',
        'mx_record',
        'a_record',
        'has_content',
        'last_written_by',
        'can_select',
        'content',
        'network',
        'domain_id',
    ]);
});

test('ajax domains per page fifteen requests eight from api one and seven from api two', function () {
    Http::fake(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if (str_contains($request->url(), 'http://api-1')) {
            expect((int) $query['per_page'])->toBe(8)
                ->and((int) $query['page'])->toBe(1);

            return Http::response(paginatedDomainsBody(100, 8, 1, [emptyDomainRow(1, 'one.com')]), 200);
        }

        if (str_contains($request->url(), 'http://api-2')) {
            expect((int) $query['per_page'])->toBe(7)
                ->and((int) $query['page'])->toBe(1);

            return Http::response(paginatedDomainsBody(50, 7, 1, [emptyDomainRow(1, 'two.com')]), 200);
        }

        return Http::response([], 500);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson(route('ajax.domains', [
            'per_page' => 15,
            'page' => 1,
        ]));

    $response->assertOk();
});

test('ajax domains page two uses page two for both networks with split per page', function () {
    Http::fake(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if (str_contains($request->url(), 'http://api-1')) {
            expect((int) $query['per_page'])->toBe(8)
                ->and((int) $query['page'])->toBe(2);

            return Http::response(paginatedDomainsBody(100, 8, 2, [emptyDomainRow(9, 'nine.com')]), 200);
        }

        if (str_contains($request->url(), 'http://api-2')) {
            expect((int) $query['per_page'])->toBe(7)
                ->and((int) $query['page'])->toBe(2);

            return Http::response(paginatedDomainsBody(50, 7, 2, [emptyDomainRow(8, 'eight.com')]), 200);
        }

        return Http::response([], 500);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->getJson(route('ajax.domains', [
            'per_page' => 15,
            'page' => 2,
        ]));

    $response->assertOk();
});

test('ajax domains normalizes invalid pagination and trims search query', function () {
    Http::fake(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect((int) $query['per_page'])->toBe(5)
            ->and((int) $query['page'])->toBe(1)
            ->and($query['search'])->toBe('needle');

        return Http::response(paginatedDomainsBody(0, 5, 1, []), 200);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'per_page' => 999,
        'page' => -4,
        'search' => '  needle  ',
    ]));

    $response->assertOk();
    expect($response->json('pagination.per_page'))->toBe(10)
        ->and($response->json('pagination.current_page'))->toBe(1);
});

test('ajax domains omits blank search query from network requests', function () {
    Http::fake(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect($query)->not->toHaveKey('search');

        return Http::response(paginatedDomainsBody(0, 5, 1, []), 200);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'search' => '   ',
    ]));

    $response->assertOk();
});

test('ajax domains combined last page is max of each network last page', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => [emptyDomainRow(1, 'long.com')],
            'meta' => [
                'current_page' => 3,
                'per_page' => 5,
                'total' => 50,
                'last_page' => 10,
                'from' => 11,
                'to' => 11,
            ],
        ], 200),
        'http://api-2/api/domains*' => Http::response([
            'data' => [],
            'meta' => [
                'current_page' => 3,
                'per_page' => 5,
                'total' => 8,
                'last_page' => 2,
                'from' => null,
                'to' => null,
            ],
        ], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'per_page' => 10,
        'page' => 3,
    ]));

    $response->assertOk();
    expect($response->json('pagination.last_page'))->toBe(10);
});

test('ajax domains combined last page uses api two when it has more pages', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => [],
            'meta' => [
                'current_page' => 2,
                'per_page' => 5,
                'total' => 8,
                'last_page' => 2,
                'from' => null,
                'to' => null,
            ],
        ], 200),
        'http://api-2/api/domains*' => Http::response([
            'data' => [emptyDomainRow(1, 'long.com')],
            'meta' => [
                'current_page' => 2,
                'per_page' => 5,
                'total' => 100,
                'last_page' => 20,
                'from' => 6,
                'to' => 6,
            ],
        ], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'per_page' => 10,
        'page' => 2,
    ]));

    $response->assertOk();
    expect($response->json('pagination.last_page'))->toBe(20);
});

test('ajax domains returns composite ids and domain ids per network', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(42, 'x.com')]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(1, 5, 1, [emptyDomainRow(42, 'y.com')]), 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'per_page' => 10,
        'page' => 1,
    ]));

    $response->assertOk();
    expect($response->json('data.0.id'))->toBe('api_1:42')
        ->and($response->json('data.0.domain_id'))->toBe(42)
        ->and($response->json('data.0.network'))->toBe('api_1')
        ->and($response->json('data.1.id'))->toBe('api_2:42')
        ->and($response->json('data.1.domain_id'))->toBe(42)
        ->and($response->json('data.1.network'))->toBe('api_2');
});

test('ajax domains marks rows selectable except when user last wrote the content', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(3, 5, 1, [
            emptyDomainRow(1, 'empty.com'),
            array_merge(emptyDomainRow(2, 'owned.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id,
            ]),
            array_merge(emptyDomainRow(3, 'other.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id + 1,
            ]),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 5, 1, []), 200),
    ]);

    $response = $this->actingAs($user)->getJson(route('ajax.domains', [
        'per_page' => 10,
        'page' => 1,
    ]));

    $response->assertOk();

    expect($response->json('data.0.can_select'))->toBeTrue()
        ->and($response->json('data.1.can_select'))->toBeFalse()
        ->and($response->json('data.2.can_select'))->toBeTrue();
});

test('guests cannot fetch domain overview content', function () {
    $response = $this->getJson(route('ajax.domains.overview', ['id' => 'api_1:1']));

    $response->assertUnauthorized();
});

test('ajax domains overview returns content from network', function () {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);

    Http::fake([
        'http://api-1/api/domains/1' => Http::response([
            'data' => [
                'id' => 1,
                'domain' => 'one.com',
                'nameserver_1' => null,
                'nameserver_2' => null,
                'nameserver_3' => null,
                'nameserver_4' => null,
                'mx_record' => null,
                'a_record' => null,
                'created_at' => null,
                'updated_at' => null,
                'has_content' => true,
                'last_written_by_user_id' => 7,
                'content' => [
                    'id' => 99,
                    'domain_id' => 1,
                    'last_written_by_user_id' => 7,
                    'content' => '<p>Body</p>',
                    'created_at' => null,
                    'updated_at' => null,
                ],
            ],
        ], 200),
    ]);

    $user = User::factory()->create();
    $response = $this->actingAs($user)->getJson(route('ajax.domains.overview', ['id' => 'api_1:1']));

    $response->assertOk()
        ->assertJsonPath('content', '<p>Body</p>')
        ->assertJsonPath('last_written_by_user_id', 7);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-1/api/domains/1'
        && $request->hasHeader('Master', 'test-master-token'));
});

test('ajax domains overview validates composite id', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('ajax.domains.overview', ['id' => 'invalid']));

    $response->assertUnprocessable()->assertJsonValidationErrors(['id']);
});

test('guests cannot preview bulk domain selection', function () {
    $response = $this->postJson(route('ajax.domains.bulk-content.preview'), [
        'domain_ids' => ['api_1:1'],
    ]);

    $response->assertUnauthorized();
});

test('bulk content preview returns editable domains for manual selection', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(2, 15, 1, [
            emptyDomainRow(1, 'one.com'),
            array_merge(emptyDomainRow(2, 'owned.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id,
            ]),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 15, 1, []), 200),
    ]);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'domain_ids' => ['api_1:1', 'api_1:2'],
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1)
        ->and($response->json('data.0.id'))->toBe('api_1:1')
        ->and($response->json('data.0.domain'))->toBe('one.com');
});

test('bulk content preview returns total and caps preview items', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(3, 15, 1, [
            emptyDomainRow(1, 'one.com'),
            emptyDomainRow(2, 'two.com'),
            emptyDomainRow(3, 'three.com'),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 15, 1, []), 200),
    ]);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'domain_ids' => ['api_1:1', 'api_1:2', 'api_1:3'],
        'preview_limit' => 1,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(3)
        ->and($response->json('total'))->toBe(3)
        ->and($response->json('has_more'))->toBeTrue()
        ->and($response->json('preview_limit'))->toBe(1)
        ->and($response->json('data'))->toBe([['id' => 'api_1:1', 'domain' => 'one.com']])
        ->and($response->json('items'))->toBe([['id' => 'api_1:1', 'domain' => 'one.com']]);
});

test('bulk content preview select all excludes domains where user last wrote the content', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(2, 15, 1, [
            emptyDomainRow(1, 'free.com'),
            array_merge(emptyDomainRow(2, 'owned.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id,
            ]),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 15, 1, []), 200),
    ]);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'select_all' => true,
    ]);

    $response->assertOk();
    expect($response->json('count'))->toBe(1)
        ->and($response->json('data.0.domain'))->toBe('free.com');
});

test('bulk content preview trims search and keeps manual selection order', function () {
    $user = User::factory()->create();
    Http::fake(function (Request $request) {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        expect($query['search'])->toBe('find-me');

        if (str_contains($request->url(), 'http://api-1')) {
            return Http::response(paginatedDomainsBody(2, 15, 1, [
                emptyDomainRow(1, 'one.com'),
                emptyDomainRow(2, 'two.com'),
            ]), 200);
        }

        return Http::response(paginatedDomainsBody(1, 15, 1, [
            emptyDomainRow(3, 'three.com'),
        ]), 200);
    });

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'search' => '  find-me  ',
        'domain_ids' => ['api_2:3', 'api_1:1'],
    ]);

    $response->assertOk();
    expect($response->json('data'))->toBe([
        ['id' => 'api_2:3', 'domain' => 'three.com'],
        ['id' => 'api_1:1', 'domain' => 'one.com'],
    ]);
});

test('bulk content preview returns 422 when select all matches too many domains', function () {
    $this->mock(ListDomainsAction::class, function ($mock): void {
        $rows = [];
        for ($i = 1; $i <= 5001; $i++) {
            $rows[] = ['id' => 'api_1:'.$i, 'domain' => 'example.com', 'can_select' => true];
        }
        $mock->shouldReceive('handle')->once()->andReturn([
            'data' => $rows,
            'pagination' => ['last_page' => 1],
        ]);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'select_all' => true,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['select_all']);
});

test('bulk content preview rejects domain ids when select all is true', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'select_all' => true,
        'domain_ids' => ['api_1:1'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['domain_ids']);
});

test('bulk content preview requires domain ids when select all is false', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'search' => 'needle',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['domain_ids']);
});

test('bulk content preview validates preview_limit', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'select_all' => true,
        'preview_limit' => 0,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['preview_limit']);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'select_all' => true,
        'preview_limit' => 101,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['preview_limit']);
});

test('bulk content preview rejects exclude domain ids without select all', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content.preview'), [
        'domain_ids' => ['api_1:1'],
        'exclude_domain_ids' => ['api_1:2'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['exclude_domain_ids']);
});

test('bulk domain content select_all excludes domains where user last wrote the content', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(2, 15, 1, [
            emptyDomainRow(1, 'free.com'),
            array_merge(emptyDomainRow(2, 'owned.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id,
            ]),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 15, 1, []), 200),
        'http://api-1/api/domains/content' => Http::response(['ok' => true], 200),
    ]);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'bulk-skip-owned',
        'select_all' => true,
    ]);

    $response->assertOk()->assertJson([
        'message' => __('Content saved.'),
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-1/api/domains/content'
        && $request->method() === 'PUT'
        && count((array) data_get($request->data(), 'items')) === 1
        && data_get($request->data(), 'items.0.domain_id') === 1
        && data_get($request->data(), 'items.0.content') === 'bulk-skip-owned');
});

test('guests cannot bulk-update domain content', function () {
    $response = $this->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'domain_ids' => ['api_1:1'],
    ]);

    $response->assertUnauthorized();
});

test('bulk domain content dispatches pooled requests to api one and api two', function () {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(['ok' => true], 200),
        'http://api-2/api/domains/content' => Http::response(['ok' => true], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'bulk-text',
        'domain_ids' => ['api_1:10', 'api_2:20'],
    ]);

    $response->assertOk()->assertJson([
        'message' => __('Content saved.'),
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-1/api/domains/content'
        && $request->method() === 'PUT'
        && data_get($request->data(), 'updated_by') === $user->id
        && data_get($request->data(), 'items.0.domain_id') === 10
        && data_get($request->data(), 'items.0.content') === 'bulk-text');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-2/api/domains/content'
        && $request->method() === 'PUT'
        && data_get($request->data(), 'updated_by') === $user->id
        && data_get($request->data(), 'items.0.domain_id') === 20
        && data_get($request->data(), 'items.0.content') === 'bulk-text');
});

test('bulk domain content validates composite ids', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'domain_ids' => ['invalid:id'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['domain_ids.0']);
});

test('bulk domain content returns 502 when a network fails', function () {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response(['error' => true], 500),
        'http://api-2/api/domains/content' => Http::response(['ok' => true], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'domain_ids' => ['api_1:1', 'api_2:2'],
    ]);

    $response->assertStatus(502)->assertJson([
        'message' => __('One or more networks could not save content.'),
    ]);
});

test('bulk domain content returns 422 when networks report item failures with http 200', function () {
    Http::fake([
        'http://api-1/api/domains/content' => Http::response([
            'data' => [
                'created' => 0,
                'updated' => 0,
                'failed' => [
                    [
                        'domain_id' => 10,
                        'message' => 'Content already exists for this domain by this user.',
                    ],
                ],
            ],
        ], 200),
        'http://api-2/api/domains/content' => Http::response([
            'data' => [
                'created' => 1,
                'updated' => 0,
                'failed' => [],
            ],
        ], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'domain_ids' => ['api_1:10', 'api_2:20'],
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'message' => __('Some domain content could not be saved.'),
        ])
        ->assertJsonPath('failed_domains.0.id', 'api_1:10')
        ->assertJsonPath('failed_domains.0.message', 'Content already exists for this domain by this user.');
});

test('bulk domain content rejects domain_ids when select_all is true', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'select_all' => true,
        'domain_ids' => ['api_1:1'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['domain_ids']);
});

test('bulk domain content rejects exclude_domain_ids without select_all', function () {
    $user = User::factory()->create();
    Http::fake();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'domain_ids' => ['api_1:1'],
        'exclude_domain_ids' => ['api_1:2'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['exclude_domain_ids']);
});

test('bulk domain content select_all resolves selectable ids across merged pages', function () {
    Http::fake(function (Request $request) {
        if (str_contains($request->url(), '/api/domains/content')) {
            return Http::response(['ok' => true], 200);
        }

        if (! str_contains($request->url(), '/api/domains')) {
            return Http::response([], 500);
        }

        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? 15);

        if (str_contains($request->url(), 'http://api-1')) {
            $total = 20;
            $offset = ($page - 1) * $perPage;
            $ids = range($offset + 1, min($offset + $perPage, $total));
            $data = array_map(fn (int $id): array => emptyDomainRow($id, "a{$id}.com"), $ids);

            return Http::response(paginatedDomainsBody($total, $perPage, $page, $data), 200);
        }

        if (str_contains($request->url(), 'http://api-2')) {
            $total = 20;
            $offset = ($page - 1) * $perPage;
            $ids = range($offset + 1, min($offset + $perPage, $total));
            $data = array_map(fn (int $id): array => emptyDomainRow($id, "b{$id}.com"), $ids);

            return Http::response(paginatedDomainsBody($total, $perPage, $page, $data), 200);
        }

        return Http::response([], 500);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'bulk-all',
        'select_all' => true,
    ]);

    $response->assertOk()->assertJson([
        'message' => __('Content saved.'),
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-1/api/domains/content'
        && $request->method() === 'PUT'
        && count((array) data_get($request->data(), 'items')) === 20
        && data_get($request->data(), 'items.0.domain_id') === 1
        && data_get($request->data(), 'items.19.domain_id') === 20);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-2/api/domains/content'
        && $request->method() === 'PUT'
        && count((array) data_get($request->data(), 'items')) === 20
        && data_get($request->data(), 'items.0.content') === 'bulk-all');
});

test('bulk domain content select_all honors exclude_domain_ids', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(2, 15, 1, [
            emptyDomainRow(1, 'one.com'),
            emptyDomainRow(2, 'two.com'),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(1, 15, 1, [
            emptyDomainRow(1, 'three.com'),
        ]), 200),
        'http://api-1/api/domains/content' => Http::response(['ok' => true], 200),
        'http://api-2/api/domains/content' => Http::response(['ok' => true], 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'select_all' => true,
        'exclude_domain_ids' => ['api_1:1'],
    ]);

    $response->assertOk();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-1/api/domains/content'
        && count((array) data_get($request->data(), 'items')) === 1
        && data_get($request->data(), 'items.0.domain_id') === 2);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://api-2/api/domains/content'
        && count((array) data_get($request->data(), 'items')) === 1
        && data_get($request->data(), 'items.0.domain_id') === 1);
});

test('bulk domain content select_all returns 422 when no selectable domains remain', function () {
    $user = User::factory()->create();
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(1, 15, 1, [
            array_merge(emptyDomainRow(1, 'locked.com'), [
                'has_content' => true,
                'last_written_by_user_id' => $user->id,
            ]),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(0, 15, 1, []), 200),
    ]);

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'select_all' => true,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['select_all']);
});

test('bulk domain content select_all returns 422 when exclusions remove every selectable id', function () {
    Http::fake([
        'http://api-1/api/domains*' => Http::response(paginatedDomainsBody(1, 15, 1, [
            emptyDomainRow(1, 'one.com'),
        ]), 200),
        'http://api-2/api/domains*' => Http::response(paginatedDomainsBody(1, 15, 1, [
            emptyDomainRow(1, 'two.com'),
        ]), 200),
    ]);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'select_all' => true,
        'exclude_domain_ids' => ['api_1:1', 'api_2:1'],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['select_all']);
});

test('bulk domain content select_all returns 422 when more than five thousand selectable domains', function () {
    $ids = array_map(fn (int $i): string => 'api_1:'.$i, range(1, 5001));
    $this->mock(ResolveSelectableDomainIdsForBulkAction::class, function ($mock) use ($ids): void {
        $mock->shouldReceive('handle')->once()->andReturn($ids);
    });
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('ajax.domains.bulk-content'), [
        'content' => 'x',
        'select_all' => true,
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['select_all']);
});
