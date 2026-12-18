<x-mail::message>
# {{ __('mail.order_paid.heading') }}

{{ __('mail.order_paid.greeting', ['name' => $customerName]) }}

{{ __('mail.order_paid.intro', ['number' => $order->number]) }}

<x-mail::table>
| {{ __('mail.order_paid.product') }} | {{ __('mail.order_paid.quantity') }} | {{ __('mail.order_paid.subtotal') }} |
| :-- | :-: | --: |
@foreach ($order->items as $item)
| {{ $item->product_name }} | {{ $item->quantity }} | Rp{{ number_format($item->subtotal, 0, ',', '.') }} |
@endforeach
| **{{ __('mail.order_paid.total') }}** | | **Rp{{ number_format($order->total_amount, 0, ',', '.') }}** |
</x-mail::table>

{{ __('mail.order_paid.paid_at', ['time' => $order->paid_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H.i').' WIB']) }}

{{ __('mail.order_paid.closing') }}<br>
{{ config('app.name') }}
</x-mail::message>
