<?php

use App\Http\Actions\UpdateDomainContentAction;
use App\Models\Domain;
use App\Models\DomainContent;

it('creates content for a real domain that has no existing content', function () {
    $domain = Domain::factory()->create();

    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => $domain->id,
                'content' => 'Fresh content',
            ],
        ],
    ]);

    expect($result)
        ->toBe([
            'created' => 1,
            'updated' => 0,
            'failed' => [],
        ])
        ->and($domain->content)->not->toBeNull()
        ->and($domain->content->content)->toBe('Fresh content')
        ->and($domain->content->created_by_main_user_id)->toBe(101)
        ->and($domain->content->created_by_main_user_id)->toBeInt();
});

it('updates existing content and transfers created_by to the acting user', function () {
    $domain = Domain::factory()->create();
    $content = $domain->content()->create([
        'content' => 'Original content',
        'created_by_main_user_id' => 101,
    ]);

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

    expect($result)
        ->toBe([
            'created' => 0,
            'updated' => 1,
            'failed' => [],
        ])
        ->and($content->content)->toBe('Updated content')
        ->and($content->created_by_main_user_id)->toBe(202)
        ->and($content->created_by_main_user_id)->toBeInt();
});

it('fails when the current created_by user tries to update again', function () {
    $domain = Domain::factory()->create();
    $content = $domain->content()->create([
        'content' => 'Original content',
        'created_by_main_user_id' => 101,
    ]);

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
        ->and($content->created_by_main_user_id)->toBe(101);
});

it('allows the original creator to edit again after another user took ownership', function () {
    $domain = Domain::factory()->create();
    $domain->content()->create([
        'content' => 'By 101',
        'created_by_main_user_id' => 101,
    ]);

    expect(app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 202,
        'items' => [['domain_id' => $domain->id, 'content' => 'By 202']],
    ])['updated'])->toBe(1)
        ->and($domain->fresh()->content->created_by_main_user_id)->toBe(202);

    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => $domain->id,
                'content' => 'Back to 101',
            ],
        ],
    ]);

    expect($result['updated'])->toBe(1)
        ->and($domain->fresh()->content->content)->toBe('Back to 101')
        ->and($domain->fresh()->content->created_by_main_user_id)->toBe(101);
});

it('fails when a domain does not exist', function () {
    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 101,
        'items' => [
            [
                'domain_id' => 999999,
                'content' => 'Missing domain content',
            ],
        ],
    ]);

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
    $newDomain = Domain::factory()->create();
    $updatableDomain = Domain::factory()->create();
    $blockedDomain = Domain::factory()->create();

    $updatableDomain->content()->create([
        'content' => 'Needs update',
        'created_by_main_user_id' => 101,
    ]);

    $blockedDomain->content()->create([
        'domain_id' => $blockedDomain->id,
        'content' => 'Cannot update',
        'created_by_main_user_id' => 202,
    ]);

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
        ->and($newDomain->fresh()->content->created_by_main_user_id)->toBe(202)
        ->and($updatableDomain->fresh()->content->content)->toBe('Updated by another user')
        ->and($updatableDomain->fresh()->content->created_by_main_user_id)->toBe(202)
        ->and($blockedDomain->fresh()->content->content)->toBe('Cannot update')
        ->and(DomainContent::query()->count())->toBe(3);
});

it('processes more than one chunk of items', function () {
    $domains = Domain::factory()->count(101)->create();

    $items = $domains
        ->map(fn (Domain $domain) => [
            'domain_id' => $domain->id,
            'content' => "Content for {$domain->id}",
        ])
        ->all();

    $result = app(UpdateDomainContentAction::class)->handle([
        'updated_by' => 303,
        'items' => $items,
    ]);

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
