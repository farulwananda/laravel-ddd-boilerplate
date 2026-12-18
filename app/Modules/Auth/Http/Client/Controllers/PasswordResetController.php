<?php

namespace App\Modules\Auth\Http\Client\Controllers;

use App\Modules\Auth\Application\Actions\ResetPasswordAction;
use App\Modules\Auth\Application\Actions\SendPasswordResetLinkAction;
use App\Modules\Auth\Http\Client\Requests\ForgotPasswordRequest;
use App\Modules\Auth\Http\Client\Requests\ResetPasswordRequest;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /**
     * Always answers the same way so the endpoint does not reveal which emails are registered.
     */
    public function forgot(ForgotPasswordRequest $request, SendPasswordResetLinkAction $sendResetLink): ApiResource
    {
        $status = $sendResetLink->execute($request->string('email')->lower()->toString());

        if ($status === Password::ResetThrottled) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return ApiResource::make(null)->message(__('api.auth.reset_link_sent'));
    }

    public function reset(ResetPasswordRequest $request, ResetPasswordAction $resetPassword): ApiResource
    {
        $status = $resetPassword->execute(
            $request->string('email')->lower()->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return ApiResource::make(null)->message(__($status));
    }
}
