<?php

namespace App\Modules\Order\Http\Client\Requests;

use App\Modules\Order\Application\Data\OrderLineData;
use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'ulid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return list<OrderLineData>
     */
    public function lines(): array
    {
        return array_values(array_map(
            fn (array $item): OrderLineData => new OrderLineData($item['product_id'], (int) $item['quantity']),
            $this->validated('items'),
        ));
    }
}
