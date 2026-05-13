<?php

use App\Models\Domain;

it('validates the updated_by field', function (array $payload) {
    // Act
    $response = $this->putJson(route('api.domains.content.update'), $payload, $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors('updated_by');
})->with([
    'updated_by is required' => [
        [
            'items' => [
                [
                    'domain_id' => 1,
                    'content' => 'Any content',
                ],
            ],
        ],
    ],
    'updated_by must be an integer' => [
        [
            'updated_by' => 'user-1',
            'items' => [
                [
                    'domain_id' => 1,
                    'content' => 'Any content',
                ],
            ],
        ],
    ],
]);

it('validates the items field', function (array $payload) {
    // Act
    $response = $this->putJson(route('api.domains.content.update'), $payload, $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors('items');
})->with([
    'items is required' => [
        [
            'updated_by' => 101,
        ],
    ],
    'items must be an array' => [
        [
            'updated_by' => 101,
            'items' => 'not-an-array',
        ],
    ],
    'items may not be empty' => [
        [
            'updated_by' => 101,
            'items' => [],
        ],
    ],
]);

it('validates nested item fields', function (array $payload, string $invalidField) {
    // Act
    $response = $this->putJson(route('api.domains.content.update'), $payload, $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors($invalidField);
})->with([
    'domain_id is required' => [
        [
            'updated_by' => 101,
            'items' => [
                [
                    'content' => 'Missing domain id',
                ],
            ],
        ],
        'items.0.domain_id',
    ],
    'domain_id must be an integer' => [
        [
            'updated_by' => 101,
            'items' => [
                [
                    'domain_id' => 'abc',
                    'content' => 'Invalid domain id',
                ],
            ],
        ],
        'items.0.domain_id',
    ],
    'domain_id must exist' => [
        [
            'updated_by' => 101,
            'items' => [
                [
                    'domain_id' => 999999,
                    'content' => 'Unknown domain',
                ],
            ],
        ],
        'items.0.domain_id',
    ],
    'content is required' => [
        [
            'updated_by' => 101,
            'items' => [
                [
                    'domain_id' => 1,
                ],
            ],
        ],
        'items.0.content',
    ],
    'content must be a string' => [
        [
            'updated_by' => 101,
            'items' => [
                [
                    'domain_id' => 1,
                    'content' => ['not-a-string'],
                ],
            ],
        ],
        'items.0.content',
    ],
]);

it('returns the bulk update summary when the request is valid', function () {
    // Arrange
    $newDomain = Domain::factory()->create();
    $existingDomain = Domain::factory()->create();
    $blockedDomain = Domain::factory()->create();

    $existingDomain->content()->create([
        'content' => 'Existing content',
        'created_by_main_user_id' => 1001,
        'updated_by_main_user_id' => null,
    ]);

    $blockedDomain->content()->create([
        'content' => 'Blocked content',
        'created_by_main_user_id' => 2002,
        'updated_by_main_user_id' => null,
    ]);

    $payload = [
        'updated_by' => 2002,
        'items' => [
            [
                'domain_id' => $newDomain->id,
                'content' => 'Fresh domain content',
            ],
            [
                'domain_id' => $existingDomain->id,
                'content' => 'Updated domain content',
            ],
            [
                'domain_id' => $blockedDomain->id,
                'content' => 'Should be rejected',
            ],
        ],
    ];

    // Act
    $response = $this->putJson(route('api.domains.content.update'), $payload, $this->masterApiHeaders());

    // Assert
    $response->assertSuccessful()
        ->assertValid()
        ->assertExactJson([
            'data' => [
                'created' => 1,
                'updated' => 1,
                'failed' => [
                    [
                        'domain_id' => $blockedDomain->id,
                        'message' => 'Content already exists for this domain by this user.',
                    ],
                ],
            ],
        ]);

    expect($newDomain->fresh()->content->content)->toBe('Fresh domain content')
        ->and($newDomain->fresh()->content->created_by_main_user_id)->toBe(2002)
        ->and($existingDomain->fresh()->content->content)->toBe('Updated domain content')
        ->and($existingDomain->fresh()->content->updated_by_main_user_id)->toBe(2002)
        ->and($blockedDomain->fresh()->content->content)->toBe('Blocked content');
});
