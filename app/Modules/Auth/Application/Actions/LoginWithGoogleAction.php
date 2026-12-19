<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Application\Data\TokenPairData;
use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Support\Str;

final class LoginWithGoogleAction
{
    public function __construct(
        private GoogleIdentityProvider $google,
        private IssueTokenPairAction $issueTokenPair,
    ) {}

    /**
     * Sign in the owner of a Google access token, creating or linking the account by email.
     *
     * @throws InvalidGoogleToken
     */
    public function execute(string $googleAccessToken, string $deviceName): TokenPairData
    {
        $profile = $this->google->profileFromAccessToken($googleAccessToken);
        $email = Str::lower($profile->email);

        $user = User::where('google_id', $profile->id)->first()
            ?? User::where('email', $email)->first()
            ?? new User(['name' => $profile->name, 'email' => $email]);

        $user->google_id = $profile->id;
        $user->email_verified_at ??= now();
        $user->save();

        return $this->issueTokenPair->execute($user, $deviceName);
    }
}
