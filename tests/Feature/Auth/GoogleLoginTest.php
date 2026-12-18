<?php

use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Data\GoogleProfile;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;
use App\Modules\Auth\Domain\Models\User;

function fakeGoogle(?GoogleProfile $profile): void
{
    app()->instance(GoogleIdentityProvider::class, new class($profile) implements GoogleIdentityProvider
    {
        public function __construct(private ?GoogleProfile $profile) {}

        public function profileFromAccessToken(string $accessToken): GoogleProfile
        {
            return $this->profile ?? throw new InvalidGoogleToken('The Google access token is invalid or expired.');
        }
    });
}

it('creates a user on first Google login', function () {
    fakeGoogle(new GoogleProfile('google-123', 'siti@example.com', 'Siti'));

    $this->postJson('/api/v1/auth/google', ['access_token' => 'token', 'device_name' => 'ios'])
        ->assertOk()
        ->assertJsonPath('data.user.email', 'siti@example.com')
        ->assertJsonPath('data.user.has_password', false);

    expect(User::where('google_id', 'google-123')->exists())->toBeTrue();
});

it('links Google to an existing account with the same email', function () {
    $user = User::factory()->create(['email' => 'siti@example.com']);
    fakeGoogle(new GoogleProfile('google-123', 'siti@example.com', 'Siti'));

    $this->postJson('/api/v1/auth/google', ['access_token' => 'token', 'device_name' => 'ios'])
        ->assertOk()
        ->assertJsonPath('data.user.id', $user->public_id);

    expect($user->fresh()->google_id)->toBe('google-123')
        ->and(User::count())->toBe(1);
});

it('rejects an invalid Google token', function () {
    fakeGoogle(null);

    $this->postJson('/api/v1/auth/google', ['access_token' => 'bad', 'device_name' => 'ios'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('access_token', 'data');
});
