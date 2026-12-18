<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Foundation\Testing\TestCase;

/**
 * Log in through the API and return the token pair.
 *
 * @return array{access_token: string, refresh_token: string}
 */
function loginPair(User $user, string $device = 'android'): array
{
    $pair = test()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => $device,
    ])->assertOk()->json('data');

    app('auth')->forgetGuards();

    return $pair;
}

/**
 * Send a request with a bearer token, as a fresh request (no user cached by the guard).
 */
function withBearer(string $token): TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

it('accepts the access token on the API but rejects the refresh token there', function () {
    $pair = loginPair(User::factory()->create());

    withBearer($pair['access_token'])->getJson('/api/v1/auth/me')->assertOk();
    withBearer($pair['refresh_token'])->getJson('/api/v1/auth/me')->assertForbidden();
});

it('does not refresh with an access token', function () {
    $pair = loginPair(User::factory()->create());

    withBearer($pair['access_token'])->postJson('/api/v1/auth/refresh')->assertForbidden();
});

it('rotates the pair on refresh and makes the old tokens useless', function () {
    $user = User::factory()->create();
    $old = loginPair($user);

    $new = withBearer($old['refresh_token'])->postJson('/api/v1/auth/refresh')
        ->assertOk()
        ->json('data');

    expect($new['refresh_token'])->not->toBe($old['refresh_token']);

    withBearer($new['access_token'])->getJson('/api/v1/auth/me')->assertOk();
    withBearer($old['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    withBearer($old['refresh_token'])->postJson('/api/v1/auth/refresh')->assertUnauthorized();

    expect($user->tokens()->count())->toBe(2);
});

it('rejects an expired access token and refreshes with a valid refresh token', function () {
    $pair = loginPair(User::factory()->create());

    $this->travel(16)->minutes();

    withBearer($pair['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    withBearer($pair['refresh_token'])->postJson('/api/v1/auth/refresh')->assertOk();
});

it('rejects an expired refresh token', function () {
    $pair = loginPair(User::factory()->create());

    $this->travel(31)->days();

    withBearer($pair['refresh_token'])->postJson('/api/v1/auth/refresh')->assertUnauthorized();
});

it('revokes only the current session on logout', function () {
    $user = User::factory()->create();
    $phone = loginPair($user, 'phone');
    $laptop = loginPair($user, 'laptop');

    withBearer($phone['access_token'])->postJson('/api/v1/auth/logout')->assertOk();

    withBearer($phone['refresh_token'])->postJson('/api/v1/auth/refresh')->assertUnauthorized();
    withBearer($laptop['access_token'])->getJson('/api/v1/auth/me')->assertOk();
});

it('rejects the refresh token on the backoffice', function () {
    $user = User::factory()->withRole(Role::Admin)->create();
    $pair = loginPair($user);

    withBearer($pair['access_token'])->getJson('/api/backoffice/v1/me')->assertOk();
    withBearer($pair['refresh_token'])->getJson('/api/backoffice/v1/me')->assertForbidden();
});
