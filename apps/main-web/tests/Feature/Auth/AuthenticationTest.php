<?php

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response
        ->assertStatus(200)
        ->assertSee('Create an account')
        ->assertSee(route('register', absolute: false));
});

test('home redirects to login screen', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login', absolute: false));
});

test('unknown routes redirect to domains dashboard', function () {
    $response = $this->get('/unknown-page');

    $response->assertRedirect(route('dashboard.domains', absolute: false));
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard.domains', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('login requests are rate limited after repeated failures', function () {
    Event::fake([Lockout::class]);
    RateLimiter::clear('locked@example.com|127.0.0.1');
    $user = User::factory()->create([
        'email' => 'locked@example.com',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('email');
    Event::assertDispatched(Lockout::class);
});

test('successful login clears previous failed login attempts', function () {
    RateLimiter::clear('clear-me@example.com|127.0.0.1');
    $user = User::factory()->create([
        'email' => 'clear-me@example.com',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    expect(RateLimiter::attempts('clear-me@example.com|127.0.0.1'))->toBe(1);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect(RateLimiter::attempts('clear-me@example.com|127.0.0.1'))->toBe(0);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
