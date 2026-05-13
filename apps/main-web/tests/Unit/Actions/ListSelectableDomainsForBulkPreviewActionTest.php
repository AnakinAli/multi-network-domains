<?php

use App\Actions\ListDomainsAction;
use App\Actions\ListSelectableDomainsForBulkPreviewAction;
use App\Actions\ResolveSelectableDomainIdsForBulkAction;
use Illuminate\Validation\ValidationException;

test('handle returns selectable manual ids in requested order', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);
    $resolveSelectableDomainIdsForBulkAction = Mockery::mock(ResolveSelectableDomainIdsForBulkAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with('needle', 30, 1, 9)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
                ['id' => 'api_1:2', 'domain' => 'two.com', 'can_select' => false],
                ['id' => 'api_2:3', 'domain' => 'three.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 1],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction(
        $listDomainsAction,
        $resolveSelectableDomainIdsForBulkAction,
    );

    $result = $action->handle('needle', 9, false, [], ['api_2:3', 'api_1:2', 'api_2:3', 'api_1:1']);

    expect($result['data'])->toBe([
        ['id' => 'api_2:3', 'domain' => 'three.com'],
        ['id' => 'api_1:1', 'domain' => 'one.com'],
    ])->and($result['total'])->toBe(2)
        ->and($result['pagination'])->toMatchArray([
            'current_page' => 1,
            'per_page' => 100,
            'total' => 2,
            'last_page' => 1,
            'from' => 1,
            'to' => 2,
        ]);
});

test('handle returns empty list when manual ids are absent', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);
    $resolveSelectableDomainIdsForBulkAction = Mockery::mock(ResolveSelectableDomainIdsForBulkAction::class);

    $listDomainsAction->shouldNotReceive('handle');
    $resolveSelectableDomainIdsForBulkAction->shouldNotReceive('handle');

    $action = new ListSelectableDomainsForBulkPreviewAction(
        $listDomainsAction,
        $resolveSelectableDomainIdsForBulkAction,
    );

    $result = $action->handle(null, 1, false, [], null);

    expect($result['data'])->toBe([])
        ->and($result['total'])->toBe(0)
        ->and($result['pagination'])->toMatchArray([
            'current_page' => 1,
            'per_page' => 100,
            'total' => 0,
            'last_page' => 1,
            'from' => null,
            'to' => null,
        ]);
});

test('handle resolves select all ids and honors exclusions', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);
    $resolveSelectableDomainIdsForBulkAction = Mockery::mock(ResolveSelectableDomainIdsForBulkAction::class);

    $resolveSelectableDomainIdsForBulkAction->shouldReceive('handle')
        ->once()
        ->with('search', 5, ['api_1:9'])
        ->andReturn(['api_2:2', 'api_1:1']);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with('search', 30, 1, 5)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
                ['id' => 'api_2:2', 'domain' => 'two.com', 'can_select' => true],
                ['id' => 'api_1:9', 'domain' => 'excluded.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 3],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction(
        $listDomainsAction,
        $resolveSelectableDomainIdsForBulkAction,
    );

    $result = $action->handle('search', 5, true, ['api_1:9'], null);

    expect($result['data'])->toBe([
        ['id' => 'api_2:2', 'domain' => 'two.com'],
        ['id' => 'api_1:1', 'domain' => 'one.com'],
    ])->and($result['total'])->toBe(2);
});

test('handle scans later pages until requested ids are found', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);
    $resolveSelectableDomainIdsForBulkAction = Mockery::mock(ResolveSelectableDomainIdsForBulkAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 30, 1, 7)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 2],
        ]);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 30, 2, 7)
        ->andReturn([
            'data' => [
                ['id' => 'api_2:2', 'domain' => 'two.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 2],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction(
        $listDomainsAction,
        $resolveSelectableDomainIdsForBulkAction,
    );

    $result = $action->handle(null, 7, false, [], ['api_2:2']);

    expect($result['data'])->toBe([
        ['id' => 'api_2:2', 'domain' => 'two.com'],
    ])->and($result['total'])->toBe(1);
});

test('handle rejects more than five thousand target ids', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);
    $resolveSelectableDomainIdsForBulkAction = Mockery::mock(ResolveSelectableDomainIdsForBulkAction::class);

    $listDomainsAction->shouldNotReceive('handle');

    $action = new ListSelectableDomainsForBulkPreviewAction(
        $listDomainsAction,
        $resolveSelectableDomainIdsForBulkAction,
    );

    $ids = array_map(fn (int $id): string => 'api_1:'.$id, range(1, 5001));

    expect(fn () => $action->handle(null, 1, false, [], $ids))
        ->toThrow(ValidationException::class);
});
