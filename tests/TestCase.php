<?php

namespace Tests;

use App\Modules\Auth\Domain\Enums\TokenAbility;
use App\Shared\Http\ApiHeaders;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Every client and backoffice route requires the app key (EnsureAppKey).
        $this->withHeader(ApiHeaders::API_KEY, (string) config('app.api_key'));
    }

    /**
     * Authenticate as the user with an API access token, as a real client would.
     */
    public function actingAsApi(Authenticatable $user): static
    {
        Sanctum::actingAs($user, [TokenAbility::Access->value]);

        return $this;
    }
}
