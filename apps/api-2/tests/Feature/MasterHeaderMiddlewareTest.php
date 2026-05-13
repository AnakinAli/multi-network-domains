<?php

it('rejects api requests without the Master header', function () {
    $this->getJson('/api/domains?per_page=10&page=1')->assertForbidden();
});

it('rejects api requests with an invalid Master header', function () {
    $this->getJson('/api/domains?per_page=10&page=1', [
        'Master' => 'invalid-token-for-tests',
    ])->assertForbidden();
});

it('allows api requests with a valid Master header', function () {
    $this->getJson('/api/domains?per_page=10&page=1', $this->masterApiHeaders())->assertSuccessful();
});
