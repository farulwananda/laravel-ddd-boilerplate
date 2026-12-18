<?php

namespace App\Modules\Order\Http\Client\Controllers;

use App\Modules\Catalog\Contracts\ProductUnavailable;
use App\Modules\Order\Application\Actions\PlaceOrderAction;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Http\Client\Requests\PlaceOrderRequest;
use App\Modules\Order\Http\Client\Resources\OrderResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(#[CurrentUser] Authenticatable $customer): ApiResource
    {
        return $this->paginated(
            Order::where('user_id', $customer->getAuthIdentifier())->latest('id')->paginate(15),
            OrderResource::class,
        );
    }

    public function show(Order $order): ApiResource
    {
        Gate::authorize('view', $order);

        return ApiResource::make(['data' => OrderResource::make($order->load('items'))]);
    }

    public function store(PlaceOrderRequest $request, PlaceOrderAction $placeOrder, #[CurrentUser] Authenticatable $customer): ApiResource
    {
        try {
            $order = $placeOrder->execute($customer->getAuthIdentifier(), $request->lines());
        } catch (ProductUnavailable $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }

        return ApiResource::make(['data' => OrderResource::make($order)])
            ->status(Response::HTTP_CREATED)
            ->message(__('api.orders.placed'));
    }
}
