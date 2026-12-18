<?php

return [
    // Time a customer has to pay a new order; payments created for it expire no later than the order.
    'payment_window_minutes' => max(5, (int) env('ORDER_PAYMENT_WINDOW_MINUTES', 60)),

    // Extra wait after an order's deadline before orders:expire releases its stock, for late payment notifications.
    'expiry_grace_minutes' => max(0, (int) env('ORDER_EXPIRY_GRACE_MINUTES', 5)),
];
