<?php

// The buyer's part of lang/ar/orders.php (docs/15-pre-launch.md, part 54). The panels, the emails and the rest stay Arabic.
return [
    'status' => [
        'new' => 'Order received',
        'confirmed' => 'Order confirmed',
        'ready' => 'Packed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ],
    'unreachable_reason' => 'We could not reach you to confirm the order.',
    'shipment' => 'Shipment :n',
    'cancel_reason' => 'Cancellation reason: :reason',
    'cancelled_by_buyer' => 'Cancelled at the buyer’s request.',
    'changed' => 'The order has changed. Refresh the page.',
    'not_allowed' => 'This change is not allowed in the order’s current status.',
    'return_late' => 'The return period has ended (:n days from delivery).',

    // The titles also show in the buyer's notifications, which keep the key and not the text.
    'notify' => [
        'placed' => ['title' => 'We received your order :number'],
        'shipped' => ['title' => 'Your order :number has shipped'],
        'shipped_part' => ['title' => 'A shipment of your order :number is on its way'],
        'delivered' => ['title' => 'Your order :number has arrived'],
        'delivered_part' => ['title' => 'A shipment of your order :number has arrived'],
        'cancelled' => ['title' => 'Your order :number was cancelled'],
        'cancelled_part' => ['title' => 'A shipment of your order :number was cancelled'],
        'cancelled_all' => ['title' => 'Your order :number was cancelled'],
        'cancelled_unreachable' => ['title' => 'Your order :number was cancelled'],
        'return_approved' => ['title' => 'Your return request for order :number was accepted'],
        'return_rejected' => ['title' => 'Your return request for order :number was not accepted'],
    ],
];
