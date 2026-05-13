<?php

use App\Actions\ListDomainsAction;
use App\Actions\ListSelectableDomainsForBulkPreviewAction;
use Illuminate\Validation\ValidationException;

test('handle returns selectable manual ids in requested order', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with('needle', 100, 1, 9)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
                ['id' => 'api_1:2', 'domain' => 'two.com', 'can_select' => false],
                ['id' => 'api_2:3', 'domain' => 'three.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 1],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $result = $action->handle('needle', 9, false, [], ['api_2:3', 'api_1:2', 'api_2:3', 'api_1:1'], 100);

    expect($result['items'])->toBe([
        ['id' => 'api_2:3', 'domain' => 'three.com'],
        ['id' => 'api_1:1', 'domain' => 'one.com'],
    ])->and($result['total'])->toBe(2)
        ->and($result['preview_limit'])->toBe(100)
        ->and($result['has_more'])->toBeFalse();
});

test('handle returns empty list when manual ids are absent', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldNotReceive('handle');

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $result = $action->handle(null, 1, false, [], null);

    expect($result['items'])->toBe([])
        ->and($result['total'])->toBe(0)
        ->and($result['has_more'])->toBeFalse();
});

test('handle select all honors exclusions in a single list walk', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with('search', 100, 1, 5)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
                ['id' => 'api_2:2', 'domain' => 'two.com', 'can_select' => true],
                ['id' => 'api_1:9', 'domain' => 'excluded.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 1],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $result = $action->handle('search', 5, true, ['api_1:9'], null, 100);

    expect($result['items'])->toBe([
        ['id' => 'api_1:1', 'domain' => 'one.com'],
        ['id' => 'api_2:2', 'domain' => 'two.com'],
    ])->and($result['total'])->toBe(2)
        ->and($result['has_more'])->toBeFalse();
});

test('handle scans later pages until requested ids are found', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 100, 1, 7)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 2],
        ]);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 100, 2, 7)
        ->andReturn([
            'data' => [
                ['id' => 'api_2:2', 'domain' => 'two.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 2],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $result = $action->handle(null, 7, false, [], ['api_2:2']);

    expect($result['items'])->toBe([
        ['id' => 'api_2:2', 'domain' => 'two.com'],
    ])->and($result['total'])->toBe(1);
});

test('handle limits preview items and sets has_more', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 100, 1, 3)
        ->andReturn([
            'data' => [
                ['id' => 'api_1:1', 'domain' => 'one.com', 'can_select' => true],
                ['id' => 'api_1:2', 'domain' => 'two.com', 'can_select' => true],
                ['id' => 'api_1:3', 'domain' => 'three.com', 'can_select' => true],
            ],
            'pagination' => ['last_page' => 1],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $result = $action->handle(null, 3, false, [], ['api_1:1', 'api_1:2', 'api_1:3'], 1);

    expect($result['items'])->toBe([['id' => 'api_1:1', 'domain' => 'one.com']])
        ->and($result['total'])->toBe(3)
        ->and($result['preview_limit'])->toBe(1)
        ->and($result['has_more'])->toBeTrue();
});

test('handle rejects more than five thousand manual ids', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $listDomainsAction->shouldNotReceive('handle');

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    $ids = array_map(fn (int $id): string => 'api_1:'.$id, range(1, 5001));

    expect(fn () => $action->handle(null, 1, false, [], $ids))
        ->toThrow(ValidationException::class);
});

test('handle rejects select all when more than five thousand selectable domains', function (): void {
    $listDomainsAction = Mockery::mock(ListDomainsAction::class);

    $rows = [];
    for ($i = 1; $i <= 5001; $i++) {
        $rows[] = ['id' => 'api_1:'.$i, 'domain' => 'x.com', 'can_select' => true];
    }

    $listDomainsAction->shouldReceive('handle')
        ->once()
        ->with(null, 100, 1, 1)
        ->andReturn([
            'data' => $rows,
            'pagination' => ['last_page' => 1],
        ]);

    $action = new ListSelectableDomainsForBulkPreviewAction($listDomainsAction);

    expect(fn () => $action->handle(null, 1, true, [], null))
        ->toThrow(ValidationException::class);
});
