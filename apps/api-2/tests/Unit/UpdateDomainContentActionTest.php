<?php

use App\Http\Actions\UpdateDomainContentAction;
use App\Models\Domain;
use App\Models\DomainContent;

it('creates content for a real domain that has no existing content', function () {
    // Arrange
    $domain = Domain::factory()->create();

    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => $domain->id,
                'content' => 'Fresh content',
            ],
        ],
    ]);

    // Assert
    expect($result)
        ->toBe([
            'created' => 1,
            'updated' => 0,
            'failed' => [],
        ])
        ->and($domain->content)->not->toBeNull()
        ->and($domain->content->content)->toBe('Fresh content')
        ->and($domain->content->created_by_main_user_id)->toBe(101)
        ->and($domain->content->updated_by_main_user_id)->toBeNull();
});

it('updates existing content when a different user performs the update', function () {
    // Arrange
    $domain = Domain::factory()->create();
    $content = $domain->content()->create([
        'content' => 'Original content',
        'created_by_main_user_id' => 101,
        'updated_by_main_user_id' => null,
    ]);

    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 202,
        'items' => [
            [
                'domain_id' => $domain->id,
                'content' => 'Updated content',
            ],
        ],
    ]);
    $content->refresh();

    // Assert
    expect($result)
        ->toBe([
            'created' => 0,
            'updated' => 1,
            'failed' => [],
        ])
        ->and($content->content)->toBe('Updated content')
        ->and($content->created_by_main_user_id)->toBe(101)
        ->and($content->updated_by_main_user_id)->toBe(202);
});

it('fails when the same user tries to update content they already created', function () {
    // Arrange
    $domain = Domain::factory()->create();
    $content = $domain->content()->create([
        'content' => 'Original content',
        'created_by_main_user_id' => 101,
        'updated_by_main_user_id' => null,
    ]);

    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => $domain->id,
                'content' => 'Blocked content',
            ],
        ],
    ]);

    $content->refresh();

    // Assert
    expect($result)
        ->toBe([
            'created' => 0,
            'updated' => 0,
            'failed' => [
                [
                    'domain_id' => $domain->id,
                    'message' => 'Content already exists for this domain by this user.',
                ],
            ],
        ])
        ->and($content->content)->toBe('Original content')
        ->and($content->created_by_main_user_id)->toBe(101)
        ->and($content->updated_by_main_user_id)->toBeNull();
});

it('fails when a domain does not exist', function () {
    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => 999999,
                'content' => 'Missing domain content',
            ],
        ],
    ]);

    // Assert
    expect($result)
        ->toBe([
            'created' => 0,
            'updated' => 0,
            'failed' => [
                [
                    'domain_id' => 999999,
                    'message' => 'Domain does not exist.',
                ],
            ],
        ])
        ->and(DomainContent::query()->count())->toBe(0);
});

it('returns an accurate summary for mixed create update and failure cases', function () {
    // Arrange
    $newDomain = Domain::factory()->create();
    $updatableDomain = Domain::factory()->create();
    $blockedDomain = Domain::factory()->create();

    $updatableDomain->content()->create([
        'content' => 'Needs update',
        'created_by_main_user_id' => 101,
        'updated_by_main_user_id' => null,
    ]);

    $blockedDomain->content()->create([
        'domain_id' => $blockedDomain->id,
        'content' => 'Cannot update',
        'created_by_main_user_id' => 202,
        'updated_by_main_user_id' => null,
    ]);

    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 202,
        'items' => [
            [
                'domain_id' => $newDomain->id,
                'content' => 'Created content',
            ],
            [
                'domain_id' => $updatableDomain->id,
                'content' => 'Updated by another user',
            ],
            [
                'domain_id' => $blockedDomain->id,
                'content' => 'Should be blocked',
            ],
            [
                'domain_id' => 999999,
                'content' => 'Missing domain content',
            ],
        ],
    ]);

    // Assert
    expect($result)
        ->toBe([
            'created' => 1,
            'updated' => 1,
            'failed' => [
                [
                    'domain_id' => $blockedDomain->id,
                    'message' => 'Content already exists for this domain by this user.',
                ],
                [
                    'domain_id' => 999999,
                    'message' => 'Domain does not exist.',
                ],
            ],
        ])
        ->and($newDomain->fresh()->content->content)->toBe('Created content')
        ->and($updatableDomain->fresh()->content->content)->toBe('Updated by another user')
        ->and($updatableDomain->fresh()->content->updated_by_main_user_id)->toBe(202)
        ->and($blockedDomain->fresh()->content->content)->toBe('Cannot update')
        ->and(DomainContent::query()->count())->toBe(3);
});

it('processes more than one chunk of items', function () {
    // Arrange
    $domains = Domain::factory()->count(101)->create();

    $items = $domains
        ->map(fn (Domain $domain) => [
            'domain_id' => $domain->id,
            'content' => "Content for {$domain->id}",
        ])
        ->all();

    // Act
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 303,
        'items' => $items,
    ]);

    // Assert
    expect($result)
        ->toBe([
            'created' => 101,
            'updated' => 0,
            'failed' => [],
        ])
        ->and(DomainContent::query()->count())->toBe(101)
        ->and(
            DomainContent::query()
                ->where('created_by_main_user_id', 303)
                ->count()
        )->toBe(101);
});
