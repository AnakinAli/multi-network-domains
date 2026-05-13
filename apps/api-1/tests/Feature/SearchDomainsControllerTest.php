<?php

use App\Models\Domain;
use App\Models\DomainContent;

it('validates the search query parameter', function (array $parameters, string $invalidField) {
    // Act
    $response = $this->getJson(route('api.domains.index', $parameters), $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors($invalidField);
})->with([
    'search must be a string' => [
        ['search' => ['not-a-string']],
        'search',
    ],
    'search may not exceed 255 characters' => [
        ['search' => str_repeat('a', 256)],
        'search',
    ],
]);

it('validates the per_page query parameter', function (array $parameters) {
    // Act
    $response = $this->getJson(route('api.domains.index', $parameters), $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
})->with([
    'per_page must be an integer' => [['per_page' => 'ten']],
    'per_page must be at least 1' => [['per_page' => 0]],
    'per_page may not be greater than 100' => [['per_page' => 101]],
]);

it('validates the page query parameter', function (array $parameters) {
    // Act
    $response = $this->getJson(route('api.domains.index', $parameters), $this->masterApiHeaders());

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors('page');
})->with([
    'page must be an integer' => [['page' => 'first']],
    'page must be at least 1' => [['page' => 0]],
]);

it('returns the paginated domains structure without content', function () {
    // Arrange
    $firstDomain = Domain::create([
        'domain' => 'alpha-example.com',
        'nameserver_1' => 'ns1.alpha-example.com',
        'nameserver_2' => 'ns2.alpha-example.com',
        'nameserver_3' => null,
        'nameserver_4' => null,
        'mx_record' => 'mail.alpha-example.com',
        'a_record' => '192.0.2.10',
    ]);

    $secondDomain = Domain::create([
        'domain' => 'beta-example.com',
        'nameserver_1' => 'ns1.beta-example.com',
        'nameserver_2' => 'ns2.beta-example.com',
        'nameserver_3' => null,
        'nameserver_4' => null,
        'mx_record' => null,
        'a_record' => '192.0.2.20',
    ]);

    // Act
    $response = $this->getJson(route('api.domains.index', [
        'per_page' => 10,
        'page' => 1,
    ]), $this->masterApiHeaders());

    // Assert
    $response->assertSuccessful()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'domain',
                    'nameserver_1',
                    'nameserver_2',
                    'nameserver_3',
                    'nameserver_4',
                    'mx_record',
                    'a_record',
                    'created_at',
                    'updated_at',
                    'content',
                ],
            ],
            'links' => [
                'first',
                'last',
                'prev',
                'next',
            ],
            'meta' => [
                'current_page',
                'from',
                'last_page',
                'links',
                'path',
                'per_page',
                'to',
                'total',
            ],
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $firstDomain->id)
        ->assertJsonPath('data.0.domain', 'alpha-example.com')
        ->assertJsonPath('data.0.nameserver_1', 'ns1.alpha-example.com')
        ->assertJsonPath('data.0.nameserver_2', 'ns2.alpha-example.com')
        ->assertJsonPath('data.0.nameserver_3', null)
        ->assertJsonPath('data.0.nameserver_4', null)
        ->assertJsonPath('data.0.mx_record', 'mail.alpha-example.com')
        ->assertJsonPath('data.0.a_record', '192.0.2.10')
        ->assertJsonPath('data.0.content', null)
        ->assertJsonPath('data.1.id', $secondDomain->id)
        ->assertJsonPath('data.1.content', null)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 2);
});

it('returns domains with default pagination when page parameters are omitted', function () {
    // Arrange
    Domain::factory()->count(20)->create();

    // Act
    $response = $this->getJson(route('api.domains.index'), $this->masterApiHeaders());

    // Assert
    $response->assertSuccessful()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 20);
});

it('returns the domain content structure when content exists', function () {
    // Arrange
    $domain = Domain::create([
        'domain' => 'content-example.com',
        'nameserver_1' => 'ns1.content-example.com',
        'nameserver_2' => 'ns2.content-example.com',
        'nameserver_3' => 'ns3.content-example.com',
        'nameserver_4' => 'ns4.content-example.com',
        'mx_record' => 'mail.content-example.com',
        'a_record' => '192.0.2.30',
    ]);

    $content = DomainContent::create([
        'domain_id' => $domain->id,
        'last_written_by_user_id' => 1001,
        'content' => '<html><body>Indexed content</body></html>',
    ]);

    // Act
    $response = $this->getJson(route('api.domains.index', [
        'search' => 'content-example',
        'per_page' => 10,
        'page' => 1,
    ]), $this->masterApiHeaders());

    // Assert
    $response->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'domain',
                    'nameserver_1',
                    'nameserver_2',
                    'nameserver_3',
                    'nameserver_4',
                    'mx_record',
                    'a_record',
                    'created_at',
                    'updated_at',
                    'content' => [
                        'id',
                        'domain_id',
                        'last_written_by_user_id',
                        'content',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ],
        ])
        ->assertJsonPath('data.0.id', $domain->id)
        ->assertJsonPath('data.0.domain', 'content-example.com')
        ->assertJsonPath('data.0.content.id', $content->id)
        ->assertJsonPath('data.0.content.domain_id', $domain->id)
        ->assertJsonPath('data.0.content.last_written_by_user_id', 1001)
        ->assertJsonPath('data.0.content.content', '<html><body>Indexed content</body></html>');
});
