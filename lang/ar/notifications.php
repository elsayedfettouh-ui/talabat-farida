<?php

// In-site notifications (docs/15-pre-launch.md, part 9). Merchant and buyer texts come from orders.notify, like the emails.
return [
    'title' => 'الإشعارات',
    'bell' => 'الإشعارات',
    'bell_unread' => 'الإشعارات، :n غير مقروءة',
    'none' => 'لا توجد إشعارات.',
    'read_all' => 'اجعل الكل مقروءاً',
    'all' => 'كل الإشعارات',
    'unread' => 'غير مقروء',
    'read_done' => 'أصبحت كل الإشعارات مقروءة',

    'admin' => [
        'new_merchant' => 'تاجر جديد سجّل: :name',
        'merchant_resubmitted' => 'أعاد :name إرسال طلب التسجيل',
        'new_product' => 'منتج جديد بانتظار المراجعة: :name',
        'new_revision' => 'تعديل على منتج بانتظار المراجعة: :name',
        'change_request' => 'طلب تعديل بيانات من :name',
        'new_order' => 'طلب جديد رقم :number',
        'merchant_cancelled' => 'ألغى :name شحنة من الطلب رقم :number',
        'stock_request' => 'طلب مخزون من :name بانتظار الموافقة: :sku',
        'return_request' => 'طلب إرجاع جديد للطلب رقم :number',
        'new_rating' => 'تقييم جديد بانتظار المراجعة: :name',
    ],

    // Merchant texts with no email of their own.
    'merchant' => [
        'product_reactivated' => 'عاد منتج ":name" إلى الظهور',
        'payout_to' => 'سُجّل تحويل إليك بمبلغ :amount',
        'payout_from' => 'سُجّل استلام منك بمبلغ :amount',
        'payout_adjust_debit' => 'سُجّلت تسوية بالخصم منك بمبلغ :amount',
        'payout_adjust_credit' => 'سُجّلت تسوية بالإضافة لك بمبلغ :amount',
        'stock_approved' => 'قُبل طلب المخزون: :sku',
        'stock_rejected' => 'رُفض طلب المخزون: :sku',
    ],
];
