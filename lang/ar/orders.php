<?php

// Order words shared by the store and both panels (docs/06-orders.md).
return [
    'status' => [
        'new' => 'تم استلام الطلب',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التوصيل',
        'cancelled' => 'ملغي',
        'returned' => 'مرتجع',
    ],

    'shipment' => 'شحنة :n',
    'cancel_reason' => 'سبب الإلغاء: :reason',
    'cancelled_by_buyer' => 'انلغى بطلب المشتري.',
    'changed' => 'الطلب تغير، حدّث الصفحة.',
    'not_allowed' => 'هذا التغيير غير مسموح في حالة الطلب الحالية.',
    'return_late' => 'مدة الإرجاع (7 أيام من التوصيل) انتهت.',
    'reason_required' => 'اكتب السبب.',
    'reason_max' => 'السبب طويل، أقصى شي 255 حرف.',
    'reason' => 'السبب',

    // Shipment buttons in both panels (part 3).
    'moves' => [
        'ship' => 'تم الشحن',
        'deliver' => 'تم التوصيل',
        'cancel' => 'إلغاء الشحنة',
        'return' => 'مرتجع',
        'back' => 'رجّعها إلى «:status»',
    ],
    'back_confirm' => 'ترجع الشحنة إلى «:status»؟ ما يوصل المشتري إشعار.',
    'moved' => 'صارت الشحنة: :status',
    'keep' => 'تراجع',
    'cancel_title' => 'سبب الإلغاء',
    'cancel_hint' => 'يشوفه المشتري تحت الشحنة. لين 255 حرف.',
    'return_title' => 'سبب الإرجاع',
    'return_hint' => 'يظهر في لوحة الإدارة بس. لين 255 حرف.',
    'cancelled_by' => ['customer' => 'المشتري', 'merchant' => 'التاجر', 'admin' => 'الإدارة'],

    // Messages written to the log until the SMS provider in section 07 (D-128, part 7).
    'notify' => [
        'placed' => 'طلبات فريدة: استلمنا طلبك رقم :number بمبلغ :total. تتبعه من :url',
        'shipped' => 'طلبات فريدة: طلبك رقم :number انشحن.',
        'shipped_part' => 'طلبات فريدة: شحنة من طلبك رقم :number انشحنت.',
        'delivered' => 'طلبات فريدة: طلبك رقم :number توصل. شكراً لك.',
        'delivered_part' => 'طلبات فريدة: شحنة من طلبك رقم :number توصلت.',
        'cancelled_part' => 'طلبات فريدة: انلغت شحنة من طلبك رقم :number. السبب: :reason',
        'cancelled_all' => 'طلبات فريدة: انلغى طلبك رقم :number.',
        'merchant_new' => 'طلبات فريدة: عندك طلب جديد رقم :number. افتح لوحتك.',
        'merchant_cancelled' => 'طلبات فريدة: المشتري ألغى الطلب رقم :number.',
    ],
];
