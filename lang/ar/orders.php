<?php

// Order words shared by the store and both panels (docs/06-orders.md), in Egyptian Arabic (docs/14-egypt.md, part 9).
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
    'cancelled_by_buyer' => 'اتلغى بطلب المشتري.',
    'changed' => 'الطلب تغير، حدّث الصفحة.',
    'not_allowed' => 'التغيير ده مش مسموح في حالة الطلب الحالية.',
    'return_late' => 'مدة الإرجاع (7 أيام من التوصيل) خلصت.',
    'reason_required' => 'اكتب السبب.',
    'reason_max' => 'السبب طويل، أقصى حاجة 255 حرف.',
    'reason' => 'السبب',

    // Shipment buttons in both panels (part 3).
    'moves' => [
        'ship' => 'تم الشحن',
        'deliver' => 'تم التوصيل',
        'cancel' => 'إلغاء الشحنة',
        'return' => 'مرتجع',
        'back' => 'رجّعها لـ «:status»',
    ],
    'back_confirm' => 'ترجّع الشحنة لـ «:status»؟ المشتري مش هيوصله إيميل.',
    'moved' => 'الشحنة بقت: :status',
    'keep' => 'رجوع',
    'cancel_title' => 'سبب الإلغاء',
    'cancel_hint' => 'المشتري بيشوفه تحت الشحنة. لحد 255 حرف.',
    'return_title' => 'سبب الإرجاع',
    'return_hint' => 'بيظهر في لوحة الإدارة بس. لحد 255 حرف.',
    'cancelled_by' => ['customer' => 'المشتري', 'merchant' => 'التاجر', 'admin' => 'الإدارة', 'system' => 'النظام'],

    // Emails, each with a title (the subject) and a text (docs/14-egypt.md, part 4). The buyer's never name a merchant (D-036).
    'notify' => [
        'placed' => ['title' => 'استلمنا طلبك رقم :number', 'text' => 'استلمنا طلبك رقم :number بمبلغ :total، والدفع عند الاستلام. هنبعتلك إيميل أول ما يتشحن.'],
        'shipped' => ['title' => 'طلبك رقم :number اتشحن', 'text' => 'طلبك رقم :number اتشحن وفي الطريق ليك.'],
        'shipped_part' => ['title' => 'شحنة من طلبك رقم :number اتشحنت', 'text' => 'شحنة من طلبك رقم :number اتشحنت وفي الطريق ليك.'],
        'delivered' => ['title' => 'طلبك رقم :number وصل', 'text' => 'طلبك رقم :number وصل. شكراً إنك اشتريت مننا.'],
        'delivered_part' => ['title' => 'شحنة من طلبك رقم :number وصلت', 'text' => 'شحنة من طلبك رقم :number وصلت.'],
        'cancelled_part' => ['title' => 'اتلغت شحنة من طلبك رقم :number', 'text' => 'اتلغت شحنة من طلبك رقم :number. السبب: :reason'],
        'cancelled_all' => ['title' => 'طلبك رقم :number اتلغى', 'text' => 'طلبك رقم :number اتلغى زي ما طلبت.'],
        'merchant_new' => ['title' => 'عندك طلب جديد رقم :number', 'text' => 'عندك طلب جديد رقم :number. افتح لوحتك وجهّزه.'],
        'merchant_cancelled' => ['title' => 'المشتري لغى الطلب رقم :number', 'text' => 'المشتري لغى الطلب رقم :number، ماتشحنوش.'],
        // Decisions on the merchant's account and products (D-108, D-148). Reasons stay in the panel.
        'merchant' => [
            'approved' => ['title' => 'متجرك اتقبل', 'text' => 'متجرك اتقبل، وتقدر تدخل لوحتك دلوقتي وتضيف منتجاتك.'],
            'rejected' => ['title' => 'طلب تسجيل متجرك ماتقبلش', 'text' => 'طلب تسجيل متجرك ماتقبلش. السبب في صفحة حالتك.'],
            'suspended' => ['title' => 'متجرك اتوقف', 'text' => 'متجرك اتوقف. التفاصيل في صفحة حالتك.'],
            'reactivated' => ['title' => 'متجرك رجع يشتغل', 'text' => 'متجرك رجع يشتغل، ومنتجاتك المقبولة رجعت تظهر.'],
            'product_approved' => ['title' => 'منتج ":name" اتقبل', 'text' => 'منتج ":name" اتقبل وبقى ظاهر في المتجر.'],
            'product_rejected' => ['title' => 'منتج ":name" اترفض', 'text' => 'منتج ":name" اترفض. السبب في لوحتك.'],
            'product_suspended' => ['title' => 'منتج ":name" اتوقف', 'text' => 'منتج ":name" اتوقف. السبب في لوحتك.'],
            'revision_approved' => ['title' => 'تعديل منتج ":name" اتقبل', 'text' => 'تعديل منتج ":name" اتقبل وظهر في المتجر.'],
            'revision_rejected' => ['title' => 'تعديل منتج ":name" اترفض', 'text' => 'تعديل منتج ":name" اترفض. السبب في لوحتك.'],
            'change_approved' => ['title' => 'طلب تغيير بيانات متجرك اتقبل', 'text' => 'طلب تغيير بيانات متجرك اتقبل.'],
            'change_rejected' => ['title' => 'طلب تغيير بيانات متجرك اترفض', 'text' => 'طلب تغيير بيانات متجرك اترفض. السبب في لوحتك.'],
        ],
    ],
];
