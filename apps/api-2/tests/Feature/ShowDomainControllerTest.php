<?php

use App\Models\Domain;
use App\Models\DomainContent;

it('returns a domain with full content for overview', function () {
    $domain = Domain::create([
        'domain' => 'detail-example.com',
        'nameserver_1' => 'ns1.detail-example.com',
        'nameserver_2' => 'ns2.detail-example.com',
        'nameserver_3' => null,
        'nameserver_4' => null,
        'mx_record' => null,
        'a_record' => '192.0.2.40',
    ]);

    DomainContent::create([
        'domain_id' => $domain->id,
        'last_written_by_user_id' => 42,
        'content' => '<p>Full body</p>',
    ]);

    $response = $this->getJson(route('api.domains.show', $domain), $this->masterApiHeaders());

    $response->assertSuccessful()
        ->assertJsonPath('data.id', $domain->id)
        ->assertJsonPath('data.has_content', true)
        ->assertJsonPath('data.last_written_by_user_id', 42)
        ->assertJsonPath('data.content.content', '<p>Full body</p>');
});

it('returns a domain without content relation data when none exists', function () {
    $domain = Domain::factory()->create();

    $response = $this->getJson(route('api.domains.show', $domain), $this->masterApiHeaders());

    $response->assertSuccessful()
        ->assertJsonPath('data.id', $domain->id)
        ->assertJsonPath('data.has_content', false)
        ->assertJsonPath('data.last_written_by_user_id', null)
        ->assertJsonPath('data.content', null);
});

it('returns 404 when domain is missing', function () {
    $response = $this->getJson(route('api.domains.show', ['domain' => 999_999]), $this->masterApiHeaders());

    $response->assertNotFound();
});
