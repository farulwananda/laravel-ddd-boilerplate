<?php

namespace App\Modules\Auth\Http\Client\Controllers;

use App\Modules\Auth\Application\Actions\LoginWithGoogleAction;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;
use App\Modules\Auth\Http\Client\Requests\GoogleLoginRequest;
use App\Modules\Auth\Http\Client\Resources\AccessTokenResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Validation\ValidationException;

class GoogleLoginController extends Controller
{
    public function __invoke(GoogleLoginRequest $request, LoginWithGoogleAction $loginWithGoogle): ApiResource
    {
        try {
            $accessToken = $loginWithGoogle->execute(
                $request->string('access_token')->toString(),
                $request->string('device_name')->toString(),
            );
        } catch (InvalidGoogleToken $exception) {
            throw ValidationException::withMessages(['access_token' => $exception->getMessage()]);
        }

        return ApiResource::make(['data' => AccessTokenResource::make($accessToken)])->message(__('api.auth.logged_in'));
    }
}
