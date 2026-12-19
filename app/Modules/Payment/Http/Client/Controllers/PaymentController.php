<?php

namespace App\Modules\Payment\Http\Client\Controllers;

use App\Modules\Order\Contracts\OrderNotPayable;
use App\Modules\Payment\Application\Actions\CreatePaymentAction;
use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Http\Client\Requests\CreatePaymentRequest;
use App\Modules\Payment\Http\Client\Resources\PaymentResource;
use App\Shared\Http\ApiException;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function store(CreatePaymentRequest $request, string $order, CreatePaymentAction $createPayment, #[CurrentUser] Authenticatable $customer): ApiResource
    {
        try {
            $payment = $createPayment->execute($order, $customer->getAuthIdentifier(), $request->paymentMethod(), $request->bank());
        } catch (OrderNotPayable $exception) {
            throw ValidationException::withMessages(['order' => $exception->getMessage()]);
        } catch (PaymentGatewayException $exception) {
            report($exception);

            throw new ApiException(Response::HTTP_BAD_GATEWAY, __('api.payments.gateway_unavailable'), $exception);
        }

        return ApiResource::make(['data' => PaymentResource::make($payment)])
            ->status(Response::HTTP_CREATED)
            ->message(__('api.payments.created'));
    }

    public function show(Payment $payment): ApiResource
    {
        Gate::authorize('view', $payment);

        return ApiResource::make(['data' => PaymentResource::make($payment)]);
    }
}
