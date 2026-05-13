<?php

use App\Actions\ListDomainsAction;
use App\Gateways\Api1Gateway;
use App\Gateways\Api2Gateway;

test('handle refetches the last available page when requested page is too high', function (): void {
    $api1Gateway = Mockery::mock(Api1Gateway::class);
    $api2Gateway = Mockery::mock(Api2Gateway::class);

    $api1Gateway->shouldReceive('getDomains')
        ->once()
        ->with('needle', 8, 9)
        ->andReturn([
            'data' => [],
            'meta' => [
                'total' => 12,
                'last_page' => 2,
            ],
        ]);

    $api2Gateway->shouldReceive('getDomains')
        ->once()
        ->with('needle', 7, 9)
        ->andReturn([
            'data' => [],
            'meta' => [
                'total' => 20,
                'last_page' => 3,
            ],
        ]);

    $api1Gateway->shouldReceive('getDomains')
        ->once()
        ->with('needle', 8, 3)
        ->andReturn([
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

    $api2Gateway->shouldReceive('getDomains')
        ->once()
        ->with('needle', 7, 3)
        ->andReturn([
            'data' => [
                emptyDomainRow(21, 'twenty-one.com'),
            ],
            'meta' => [
                'total' => 20,
                'last_page' => 3,
            ],
        ]);

    $action = new ListDomainsAction($api1Gateway, $api2Gateway);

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
});
