<?php

namespace App\Modules\Payment\Http\Backoffice\Controllers;

use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Http\Backoffice\Resources\PaymentResource;
use App\Shared\Http\ApiResource;
use App\Shared\Http\Controller;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Filters: `status`, `method`, `order_id`, `search` (reference).
     */
    public function index(Request $request): ApiResource
    {
        $payments = Payment::query()
            ->when($request->enum('status', PaymentStatus::class), fn ($query, PaymentStatus $status) => $query->where('status', $status))
            ->when($request->enum('method', PaymentMethod::class), fn ($query, PaymentMethod $method) => $query->where('method', $method))
            ->when($request->string('order_id')->lower()->toString(), fn ($query, string $orderId) => $query->where('order_public_id', $orderId))
            ->when($request->string('search')->trim()->toString(), fn ($query, string $search) => $query->where('reference', 'like', "%{$search}%"))
            ->latest('id')
            ->paginate(min($request->integer('per_page', 15), 100));

        return $this->paginated($payments, PaymentResource::class);
    }

    /**
     * Includes the raw gateway response, for support.
     */
    public function show(Payment $payment): ApiResource
    {
        return ApiResource::make(['data' => PaymentResource::make($payment)]);
    }
}
