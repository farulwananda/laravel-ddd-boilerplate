<?php

use App\Modules\Auth\Domain\Enums\TokenAbility;
use App\Modules\Auth\Domain\Models\User;

it('registers a user and returns an API token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Budi',
        'email' => 'Budi@Example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'device_name' => 'android',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.expires_in', 15 * 60)
        ->assertJsonStructure(['data' => ['access_token', 'refresh_token', 'access_token_expires_at', 'refresh_token_expires_at']])
        ->assertJsonPath('data.user.email', 'budi@example.com');

    expect(User::where('email', 'budi@example.com')->exists())->toBeTrue();
});

it('rejects a registration with an email that is taken', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Budi',
        'email' => 'budi@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'device_name' => 'android',
    ])->assertUnprocessable()->assertJsonValidationErrors('email', 'data');
});

it('logs in with valid credentials', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'web',
    ])->assertOk()->assertJsonPath('data.user.id', $user->public_id);
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
        'device_name' => 'web',
    ])->assertUnprocessable()->assertJsonValidationErrors('email', 'data');
});

it('returns the current user for an access token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web', [TokenAbility::Access->value])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});

it('rejects unauthenticated requests to me', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});
