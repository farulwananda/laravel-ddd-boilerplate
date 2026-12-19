<?php

namespace App\Modules\Auth\Http\Client\Controllers;

use App\Modules\Auth\Application\Actions\LoginAction;
use App\Modules\Auth\Application\Actions\LogoutAction;
use App\Modules\Auth\Application\Actions\RefreshTokenPairAction;
use App\Modules\Auth\Application\Actions\RegisterUserAction;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Http\Client\Requests\LoginRequest;
use App\Modules\Auth\Http\Client\Requests\RegisterRequest;
use App\Modules\Auth\Http\Client\Resources\AccessTokenResource;
use App\Modules\Auth\Http\Client\Resources\UserResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUserAction $registerUser): ApiResource
    {
        $accessToken = $registerUser->execute(
            $request->string('name')->toString(),
            $request->string('email')->lower()->toString(),
            $request->string('password')->toString(),
            $request->string('device_name')->toString(),
        );

        return ApiResource::make(['data' => AccessTokenResource::make($accessToken)])
            ->status(Response::HTTP_CREATED)
            ->message(__('api.auth.registered'));
    }

    public function login(LoginRequest $request, LoginAction $login): ApiResource
    {
        return ApiResource::make(['data' => AccessTokenResource::make($login->execute(
            $request->string('email')->lower()->toString(),
            $request->string('password')->toString(),
            $request->string('device_name')->toString(),
        ))])->message(__('api.auth.logged_in'));
    }

    public function me(Request $request): ApiResource
    {
        return ApiResource::make(['data' => UserResource::make($request->user())]);
    }

    /**
     * Exchange a refresh token (sent as the Bearer token) for a new token pair.
     */
    public function refresh(#[CurrentUser] User $user, RefreshTokenPairAction $refreshTokenPair): ApiResource
    {
        return ApiResource::make(['data' => AccessTokenResource::make($refreshTokenPair->execute($user, $user->currentAccessToken()))]);
    }

    public function logout(#[CurrentUser] User $user, LogoutAction $logout): ApiResource
    {
        $logout->execute($user, $user->currentAccessToken());

        return ApiResource::make(null)->message(__('api.auth.logged_out'));
    }
}
