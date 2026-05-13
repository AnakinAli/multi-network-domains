<?php

use App\Actions\ListDomainsAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('handle refetches the last available page when requested page is too high', function (): void {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);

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
