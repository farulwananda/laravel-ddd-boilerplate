<?php

use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Data\GoogleProfile;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Infrastructure\Google\SocialiteGoogleIdentityProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Laravel\Socialite\Facades\Socialite;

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

it('treats a token Google rejects as invalid but lets a Google outage surface as one', function () {
    $googleAnswers = function (Response|Throwable ...$answers): void {
        Socialite::driver('google')->setHttpClient(new Client(['handler' => HandlerStack::create(new MockHandler($answers))]));
    };
    $provider = new SocialiteGoogleIdentityProvider;

    $googleAnswers(new Response(401, [], '{"error":"invalid_token"}'));
    expect(fn () => $provider->profileFromAccessToken('bad-token'))->toThrow(InvalidGoogleToken::class);

    $googleAnswers(new ConnectException('Connection refused', new Request('GET', 'https://www.googleapis.com/oauth2/v3/userinfo')));
    expect(fn () => $provider->profileFromAccessToken('good-token'))->toThrow(ConnectException::class);
});
