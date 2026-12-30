<?php

// Order words shared by the store and both panels (docs/06-orders.md), in simple Fusha (D-240, D-241).
return [
    'status' => [
        'new' => 'تم استلام الطلب',
        'confirmed' => 'تم تأكيد الطلب',
        'ready' => 'تم التجهيز',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التوصيل',
        'cancelled' => 'ملغي',
        'returned' => 'مرتجع',
    ],

    'status_label' => 'الحالة',
    // Confirming cash-on-delivery orders with the buyer (docs/15-pre-launch.md, part 20).
    'unreachable_reason' => 'تعذّر التواصل معك لتأكيد الطلب.',
    'confirm' => [
        'title' => 'تأكيد الطلب',
        'hint' => 'تواصل مع المشتري قبل أن يشحن التجار. لا يرى التاجر الطلب حتى تؤكده.',
        'whatsapp' => 'راسل المشتري على واتساب',
        'message' => 'مرحباً :name، معك طلبات فريدة. استلمنا طلبك رقم :number بمبلغ :total، والتوصيل إلى :city. هل تؤكد الطلب؟',
        'done' => 'تم التأكيد',
        'unreachable' => 'إلغاء: تعذّر التواصل',
        'unreachable_confirm' => 'سيُلغى الطلب، ويرى المشتري السبب: تعذّر التواصل معك لتأكيد الطلب. هل تريد المتابعة؟',
        'confirmed' => 'تم تأكيد الطلب، وأُبلغ التجار.',
        'cancelled' => 'أُلغي الطلب لتعذر التواصل.',
        'history' => 'طلبات سابقة بنفس الرقم: :all، منها :cancelled ملغية و:returned مرتجعة.',
        'history_none' => 'لا توجد طلبات سابقة بنفس الرقم.',
    ],
    'shipment' => 'شحنة :n',
    'cancel_reason' => 'سبب الإلغاء: :reason',
    'cancelled_by_buyer' => 'أُلغي بطلب من المشتري.',
    'changed' => 'تغيّر الطلب، حدّث الصفحة.',
    'not_allowed' => 'هذا التغيير غير مسموح في حالة الطلب الحالية.',
    'return_late' => 'انتهت مدة الإرجاع (:n يوماً من التوصيل).',
    'reason_required' => 'أدخل السبب.',
    'reason_max' => 'السبب طويل، الحد الأقصى 255 حرفاً.',
    'reason' => 'السبب',

    // Shipment buttons in both panels (part 3).
    'moves' => [
        'confirm' => 'تم التأكيد',
        'ready' => 'تم التجهيز',
        'ship' => 'تم الشحن',
        'deliver' => 'تم التوصيل',
        'cancel' => 'إلغاء الشحنة',
        'return' => 'مرتجع',
        'back' => 'أرجعها إلى «:status»',
    ],
    'back_confirm' => 'هل تريد إرجاع الشحنة إلى «:status»؟ لن تصل رسالة إلى المشتري.',
    'moved' => 'تم تحديث الشحنة: :status',
    'keep' => 'رجوع',
    'cancel_title' => 'سبب الإلغاء',
    'cancel_hint' => 'يراه المشتري تحت الشحنة. حتى 255 حرفاً.',
    'return_title' => 'سبب الإرجاع',
    'return_hint' => 'يظهر في لوحة الإدارة فقط. حتى 255 حرفاً.',
    'cancelled_by' => ['customer' => 'المشتري', 'merchant' => 'التاجر', 'admin' => 'الإدارة', 'system' => 'النظام'],

    // Emails, each with a title (the subject) and a text (docs/14-egypt.md, part 4). The buyer's never name a merchant (D-036).
    'notify' => [
        'placed' => ['title' => 'استلمنا طلبك رقم :number', 'text' => 'استلمنا طلبك رقم :number بمبلغ :total، والدفع عند الاستلام. سنتواصل معك على واتساب أو بالهاتف لتأكيد الطلب، ثم نرسل إليك رسالة عند شحنه.'],
        'shipped' => ['title' => 'شُحن طلبك رقم :number', 'text' => 'شُحن طلبك رقم :number وهو في الطريق إليك.'],
        'shipped_part' => ['title' => 'شُحنت شحنة من طلبك رقم :number', 'text' => 'شُحنت شحنة من طلبك رقم :number وهي في الطريق إليك.'],
        'delivered' => ['title' => 'وصل طلبك رقم :number', 'text' => 'وصل طلبك رقم :number. شكراً لشرائك منا.'],
        'delivered_part' => ['title' => 'وصلت شحنة من طلبك رقم :number', 'text' => 'وصلت شحنة من طلبك رقم :number.'],
        'cancelled' => ['title' => 'أُلغي طلبك رقم :number', 'text' => 'أُلغي طلبك رقم :number. السبب: :reason'],
        'cancelled_part' => ['title' => 'أُلغيت شحنة من طلبك رقم :number', 'text' => 'أُلغيت شحنة من طلبك رقم :number. السبب: :reason'],
        'cancelled_all' => ['title' => 'أُلغي طلبك رقم :number', 'text' => 'أُلغي طلبك رقم :number كما طلبت.'],
        'cancelled_unreachable' => ['title' => 'أُلغي طلبك رقم :number', 'text' => 'أُلغي طلبك رقم :number لأننا لم نتمكن من التواصل معك لتأكيده.'],
        // To the store itself, the emails in the settings page (D-520, D-521, D-560).
        'admin_new' => ['title' => 'طلب جديد رقم :number', 'text' => 'وصل طلب جديد رقم :number بمبلغ :total إلى محافظة :city. تواصل مع المشتري، ثم أكّد الطلب من لوحة الإدارة.'],
        'admin_cancelled' => ['title' => 'ألغى المشتري الطلب رقم :number', 'text' => 'ألغى المشتري الطلب رقم :number بمبلغ :total إلى محافظة :city، فلا تشحنه. رجعت الكميات إلى المخزون.'],
        'admin_return' => ['title' => 'طلب إرجاع جديد للطلب رقم :number', 'text' => 'طلب المشتري إرجاع شحنة من الطلب رقم :number. السبب: :reason. وافق أو ارفض من صفحة طلبات الإرجاع.'],
        'admin_special' => ['title' => 'طلب خاص جديد رقم :number', 'text' => 'وصل طلب خاص جديد رقم :number إلى محافظة :city. تواصل مع المشتري على واتساب من صفحة الطلب في لوحة الإدارة.'],
        'merchant_new' => ['title' => 'لديك طلب جديد رقم :number', 'text' => 'لديك طلب جديد رقم :number. افتح لوحتك وجهّزه.'],
        'merchant_cancelled' => ['title' => 'ألغى المشتري الطلب رقم :number', 'text' => 'ألغى المشتري الطلب رقم :number، فلا تشحنه.'],
        // Returns (docs/15-pre-launch.md, part 29, D-460).
        'merchant_returned' => ['title' => 'شحنة مرتجعة من الطلب رقم :number', 'text' => 'سُجّلت شحنتك من الطلب رقم :number مرتجعة. التفاصيل في لوحتك.'],
        'return_approved' => ['title' => 'قبلنا طلب الإرجاع للطلب رقم :number', 'text' => 'قبلنا طلب إرجاع شحنة من طلبك رقم :number. سنتواصل معك على واتساب أو بالهاتف لترتيب الاستلام.'],
        'return_rejected' => ['title' => 'لم نقبل طلب الإرجاع للطلب رقم :number', 'text' => 'لم نقبل طلب إرجاع شحنة من طلبك رقم :number. السبب: :reason'],
        // Decisions on the merchant's account and products (D-108, D-148). Reasons stay in the panel.
        'merchant' => [
            'approved' => ['title' => 'قُبل متجرك', 'text' => 'قُبل متجرك، ويمكنك الآن الدخول إلى لوحتك وإضافة منتجاتك.'],
            'rejected' => ['title' => 'لم يُقبل طلب تسجيل متجرك', 'text' => 'لم يُقبل طلب تسجيل متجرك. السبب في صفحة حالتك.'],
            'suspended' => ['title' => 'أُوقف متجرك', 'text' => 'أُوقف متجرك. التفاصيل في صفحة حالتك.'],
            'reactivated' => ['title' => 'أُعيد تفعيل متجرك', 'text' => 'أُعيد تفعيل متجرك، وعادت منتجاتك المقبولة إلى الظهور.'],
            'product_approved' => ['title' => 'قُبل منتج ":name"', 'text' => 'قُبل منتج ":name" وأصبح ظاهراً في المتجر.'],
            'product_rejected' => ['title' => 'رُفض منتج ":name"', 'text' => 'رُفض منتج ":name". السبب في لوحتك.'],
            'product_suspended' => ['title' => 'أُوقف منتج ":name"', 'text' => 'أُوقف منتج ":name". السبب في لوحتك.'],
            'revision_approved' => ['title' => 'قُبل تعديل منتج ":name"', 'text' => 'قُبل تعديل منتج ":name" وظهر في المتجر.'],
            'revision_rejected' => ['title' => 'رُفض تعديل منتج ":name"', 'text' => 'رُفض تعديل منتج ":name". السبب في لوحتك.'],
            'change_approved' => ['title' => 'قُبل طلب تغيير بيانات متجرك', 'text' => 'قُبل طلب تغيير بيانات متجرك.'],
            'change_rejected' => ['title' => 'رُفض طلب تغيير بيانات متجرك', 'text' => 'رُفض طلب تغيير بيانات متجرك. السبب في لوحتك.'],
        ],
    ],
];
