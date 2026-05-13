<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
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
                    'has_content' => false,
                    'last_written_by_user_id' => null,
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
                    'has_content' => false,
                    'last_written_by_user_id' => null,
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
        'http://api-1/api/domains/1' => Http::response([
            'data' => [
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
                'has_content' => false,
                'last_written_by_user_id' => null,
            ],
        ], 200),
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
                    'has_content' => false,
                    'last_written_by_user_id' => null,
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

test('select all can activate bulk update when current page rows are already edited by the user', function () {
    config([
        'services.networks.api_1.base_url' => 'http://api-1',
        'services.networks.api_1.master_token' => 'test-master-token',
        'services.networks.api_2.base_url' => 'http://api-2',
        'services.networks.api_2.master_token' => 'test-master-token',
    ]);

    $user = User::factory()->create();

    Http::fake(function (Request $request) use ($user) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = max(1, (int) ($query['per_page'] ?? 1));

        if (str_contains($request->url(), 'http://api-1/api/domains')) {
            if ($page === 1) {
                return Http::response([
                    'data' => [
                        [
                            'id' => 1,
                            'domain' => 'already-edited-one.com',
                            'nameserver_1' => null,
                            'nameserver_2' => null,
                            'nameserver_3' => null,
                            'nameserver_4' => null,
                            'mx_record' => null,
                            'a_record' => null,
                            'created_at' => '2026-01-01T00:00:00.000000Z',
                            'updated_at' => '2026-01-01T00:00:00.000000Z',
                            'has_content' => true,
                            'last_written_by_user_id' => $user->id,
                        ],
                    ],
                    'meta' => [
                        'current_page' => 1,
                        'per_page' => $perPage,
                        'total' => 16,
                        'last_page' => 2,
                        'from' => 1,
                        'to' => 1,
                    ],
                ], 200);
            }

            return Http::response([
                'data' => [
                    [
                        'id' => 16,
                        'domain' => 'editable-later-page.com',
                        'nameserver_1' => null,
                        'nameserver_2' => null,
                        'nameserver_3' => null,
                        'nameserver_4' => null,
                        'mx_record' => null,
                        'a_record' => null,
                        'created_at' => '2026-01-01T00:00:00.000000Z',
                        'updated_at' => '2026-01-01T00:00:00.000000Z',
                        'has_content' => false,
                        'last_written_by_user_id' => null,
                    ],
                ],
                'meta' => [
                    'current_page' => 2,
                    'per_page' => $perPage,
                    'total' => 16,
                    'last_page' => 2,
                    'from' => 16,
                    'to' => 16,
                ],
            ], 200);
        }

        if (str_contains($request->url(), 'http://api-2/api/domains')) {
            return Http::response([
                'data' => [],
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'last_page' => 1,
                    'from' => null,
                    'to' => null,
                ],
            ], 200);
        }

        return Http::response([], 500);
    });

    $this->actingAs($user)
        ->get(route('dashboard.domains'))
        ->assertSuccessful();

    $this->actingAs($user);

    visit(route('dashboard.domains'))
        ->assertSee('already-edited-one.com')
        ->type('#domains-search', 'editable')
        ->press('Apply')
        ->assertSee('already-edited-one.com')
        ->assertDontSee('editable-later-page.com')
        ->assertEnabled('[data-testid="domains-select-all"]')
        ->click('[data-testid="domains-select-all"]')
        ->assertVisible('[data-testid="bulk-content-update"]')
        ->click('[data-testid="bulk-content-update"]')
        ->assertSee('editable-later-page.com')
        ->assertNoJavaScriptErrors();

    Http::assertSent(function (Request $request): bool {
        if (! str_starts_with($request->url(), 'http://api-1/api/domains?')) {
            return false;
        }

        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        // ListDomainsAction splits dashboard per_page across api_1 / api_2 (default 10 → 5 each).
        return ($query['search'] ?? null) === 'editable'
            && ($query['per_page'] ?? null) === '5';
    });
})->skip(
    ! (bool) env('CI') && ! chromiumPlaywrightInstalled(),
    'Chromium is not installed locally (run: npm run playwright:install). This test always runs in CI.',
);
