<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * True when Chromium is available for Pest browser tests: bundled under
 * node_modules (PLAYWRIGHT_BROWSERS_PATH=0) or the default cache directory.
 * CI always runs after installing browsers; align binaries with package.json via `npm run playwright:install`.
 */
function chromiumPlaywrightInstalled(): bool
{
    $projectRoot = dirname(__DIR__, 2);
    $bundled = $projectRoot.'/node_modules/playwright-core/.local-browsers';

    if (is_dir($bundled) && (glob($bundled.'/chromium-*') ?: []) !== []) {
        return true;
    }

    $home = getenv('HOME') ?: '';

    if ($home === '') {
        return false;
    }

    $cache = $home.'/.cache/ms-playwright';

    if (! is_dir($cache)) {
        return false;
    }

    return (glob($cache.'/chromium-*') ?: []) !== [];
}

test('domains dashboard returns 200 and loads without javascript errors', function () {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);

    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => [
                [
                    'id' => 1,
                    'domain' => 'browser-one.com',
                    'nameserver_1' => null,
                    'nameserver_2' => null,
                    'nameserver_3' => null,
                    'nameserver_4' => null,
                    'mx_record' => null,
                    'a_record' => null,
                    'created_at' => '2026-01-01T00:00:00.000000Z',
                    'updated_at' => '2026-01-01T00:00:00.000000Z',
                    'content' => null,
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 5,
                'total' => 1,
                'last_page' => 1,
                'from' => 1,
                'to' => 1,
            ],
        ], 200),
        'http://api-2/api/domains*' => Http::response([
            'data' => [
                [
                    'id' => 1,
                    'domain' => 'browser-two.com',
                    'nameserver_1' => null,
                    'nameserver_2' => null,
                    'nameserver_3' => null,
                    'nameserver_4' => null,
                    'mx_record' => null,
                    'a_record' => null,
                    'created_at' => '2026-01-01T00:00:00.000000Z',
                    'updated_at' => '2026-01-01T00:00:00.000000Z',
                    'content' => null,
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 5,
                'total' => 1,
                'last_page' => 1,
                'from' => 1,
                'to' => 1,
            ],
        ], 200),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard.domains'))
        ->assertSuccessful();

    $this->actingAs($user);

    visit(route('dashboard.domains'))
        ->assertSee('Domains')
        ->assertNoJavaScriptErrors();
})->skip(
    ! (bool) env('CI') && ! chromiumPlaywrightInstalled(),
    'Chromium is not installed locally (run: npm run playwright:install). This test always runs in CI.',
);

test('domain overview save validation error shows error toast', function () {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);

    Http::fake([
        'http://api-1/api/domains*' => Http::response([
            'data' => [
                [
                    'id' => 1,
                    'domain' => 'browser-one.com',
                    'nameserver_1' => null,
                    'nameserver_2' => null,
                    'nameserver_3' => null,
                    'nameserver_4' => null,
                    'mx_record' => null,
                    'a_record' => null,
                    'created_at' => '2026-01-01T00:00:00.000000Z',
                    'updated_at' => '2026-01-01T00:00:00.000000Z',
                    'content' => null,
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 5,
                'total' => 1,
                'last_page' => 1,
                'from' => 1,
                'to' => 1,
            ],
        ], 200),
        'http://api-2/api/domains*' => Http::response([
            'data' => [],
            'meta' => [
                'current_page' => 1,
                'per_page' => 5,
                'total' => 0,
                'last_page' => 1,
                'from' => null,
                'to' => null,
            ],
        ], 200),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard.domains'))
        ->assertSuccessful();

    $this->actingAs($user);

    visit(route('dashboard.domains'))
        ->assertSee('Domains')
        ->assertSee('browser-one.com')
        ->click('[data-testid="domain-actions-api_1:1"]')
        ->click('[data-testid="domain-overview-api_1:1"]')
        ->clear('#domains-modal-content')
        ->press('Save')
        ->assertVisible('[data-testid="domains-error-toast"]')
        ->assertSeeIn('[data-testid="domains-error-toast"]', 'required')
        ->assertNoJavaScriptErrors();
})->skip(
    ! (bool) env('CI') && ! chromiumPlaywrightInstalled(),
    'Chromium is not installed locally (run: npm run playwright:install). This test always runs in CI.',
);
