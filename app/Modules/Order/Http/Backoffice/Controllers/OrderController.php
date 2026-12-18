<?php

namespace App\Modules\Order\Http\Backoffice\Controllers;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Http\Backoffice\Resources\OrderResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Every customer's orders. Filters: `status`, `user_id`, `search` (order number).
     */
    public function index(Request $request): ApiResource
    {
        $orders = Order::query()
            ->withCount('items')
            ->when($request->enum('status', OrderStatus::class), fn ($query, OrderStatus $status) => $query->where('status', $status))
            ->when($request->string('user_id')->lower()->toString(), fn ($query, string $userId) => $query->where('user_public_id', $userId))
            ->when($request->string('search')->trim()->toString(), fn ($query, string $search) => $query->where('number', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return $this->paginated($orders, OrderResource::class);
    }

    public function show(Order $order): ApiResource
    {
        return ApiResource::make(['data' => OrderResource::make($order->load('items'))]);
    }
}
