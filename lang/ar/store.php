<?php

// Store text in simple Fusha (D-240, D-241).
return [
    'name' => 'طلبات فريدة',
    'tagline' => 'أجهزة مطبخ ومنزل من فيليبس ونيوتريكوك وكينوود',
    'preview_notice' => 'معاينة: المنتجات والأسعار والنصوص أمثلة',
    'skip' => 'انتقل إلى المحتوى',

    'header' => [
        'menu' => 'القائمة',
        'search_placeholder' => 'عمّ تبحث؟',
        'search_label' => 'ابحث عن منتج',
        'search' => 'بحث',
        'account' => 'حسابي',
        'login' => 'تسجيل الدخول',
        'cart' => 'السلة',
        'cart_count' => 'عدد المنتجات في السلة: :count',
        'categories' => 'التصنيفات',
        'all' => 'كل المنتجات',
    ],

    // The floating WhatsApp button (docs/15-pre-launch.md, part 17).
    'wa_float' => [
        'label' => 'تواصل معنا على واتساب',
    ],

    'footer' => [
        'follow' => 'تابعنا',
        'social' => [
            'whatsapp' => 'تواصل معنا على واتساب',
            'facebook' => 'حسابنا على فيسبوك',
            'instagram' => 'حسابنا على انستجرام',
            'tiktok' => 'حسابنا على تيك توك',
        ],
        'shop' => 'تسوّق',
        'orders' => 'طلباتك',
        'store' => 'المتجر',
        'account' => 'حسابي',
        'my_orders' => 'طلباتي',
        'track' => 'تتبع الطلب',
        'cart' => 'السلة',
        'about_us' => 'من نحن',
        'contact' => 'تواصل معنا',
        'returns' => 'سياسة الاسترجاع',
        'shipping' => 'الشحن والتوصيل',
        'privacy' => 'سياسة الخصوصية',
        'terms' => 'الشروط والأحكام',
    ],

    // The price before the discount (D-242 to D-244): the percent badge and a label for screen readers.
    'discount' => 'خصم :n%',
    'was' => 'السعر قبل الخصم',
    // The market price instead of a discount (docs/15-pre-launch.md, part 56, D-543).
    'market' => [
        'price' => 'سعر السوق',
        'off' => 'أقل من السوق بـ :n%',
        'note' => 'سعر السوق هو أقل سعر متوفر وجدناه لنفس الموديل في متاجر مصرية أخرى، وقد يتغير.',
    ],
    // The super admin's mark on Gulf goods (docs/15-pre-launch.md, part 35, D-476).
    'gulf' => 'وارد الخليج',

    'card' => [
        'add' => 'أضف إلى السلة',
        'add_label' => 'أضف :name إلى السلة',
        'out' => 'غير متوفر',
        'out_label' => ':name غير متوفر',
        'from' => 'من',
        'choose' => 'اختر',
        'choose_label' => 'اختر مواصفات :name',
    ],

    'crumb' => [
        'label' => 'مسار التصفح',
        'home' => 'الرئيسية',
    ],

    'product' => [
        'image' => 'الصورة :n',
        'image_alt' => ':name، صورة :n',
        'brand' => 'الماركة',
        'in_stock' => 'متوفر',
        'out_of_stock' => 'غير متوفر حالياً',
        'more' => 'زيادة الكمية',
        'less' => 'تقليل الكمية',
        'sku' => 'رمز المنتج',
        'category' => 'التصنيف',
        'others' => 'منتجات أخرى',
        'tax_included' => 'شامل الضريبة',
    ],

    'cart' => [
        'title' => 'السلة',
        'added' => 'أُضيف :name إلى السلة',
        'limited' => 'المتوفر من هذا المنتج: :qty',
        'out' => ':name غير متوفر',
        'out_line' => ':name غير متوفر حالياً. احذفه لتكمل الطلب.',
        'reduced' => 'خُفّضت كمية :name إلى المتوفر: :qty',
        'price_changed' => 'تغيّر السعر: :name',
        'gone' => 'حُذف منتج من سلتك لأنه لم يعد موجوداً في المتجر.',
        'empty' => 'سلتك فارغة.',
        'browse' => 'تصفح المنتجات',
        'remove' => 'احذف',
        'remove_label' => 'احذف :name',
        'more' => 'زيادة :name',
        'less' => 'تقليل :name',
        'summary' => 'ملخص الطلب',
        'total' => 'المجموع',
        'shipping' => 'الشحن',
        'products' => 'المنتجات',
        'shipments' => ':n شحنات',
        'shipping_later' => 'يُحسب في صفحة الدفع حسب المحافظة',
        // In the checkout summary before a governorate is chosen (docs/15-pre-launch.md, part 19).
        'shipping_choose' => 'اختر المحافظة لحساب الشحن',
        'tax_inside' => 'شامل الضريبة',
        'checkout' => 'إتمام الطلب',
        'blocked' => 'احذف المنتجات غير المتوفرة لتكمل.',
        // A merchant that does not deliver to the governorate (docs/14-egypt.md, part 5.1, D-511).
        'undelivered' => 'لا يوجد توصيل إلى :name لهذه المنتجات: :products. احذفها من السلة أو اختر محافظة أخرى.',
    ],

    // Shipping on the product page (docs/15-pre-launch.md, part 24.2).
    'ship_estimate' => [
        'label' => 'الشحن:',
        'choose' => 'اختر محافظتك',
        'to' => 'الشحن إلى :name: :fee',
        'days' => '، والتوصيل خلال :days',
        'end' => '.',
        'note' => 'إذا كانت سلتك فيها منتجات تُشحن من أماكن مختلفة، يُحسب الشحن لكل شحنة.',
        // Prices by weight (docs/14-egypt.md, part 5.1, D-510).
        'weight' => 'السعر لقطعة واحدة، ويزيد مع وزن المنتجات في السلة.',
        'none' => 'هذا المنتج لا يُوصَّل إلى :name.',
    ],

    // The moving bar under the header (docs/15-pre-launch.md, part 47).
    'ticker' => ['label' => 'أخبار وعروض المتجر'],

    // Free shipping above an amount (docs/15-pre-launch.md, part 23.5).
    'free_shipping' => [
        'banner' => 'شحن مجاني للطلبات من',
        'free' => 'مجاني',
        'reached' => 'الشحن مجاني لطلبك.',
        'missing' => 'باقي :amount وتحصل على شحن مجاني.',
    ],

    // The cookie consent bar (docs/15-pre-launch.md, part 22.3).
    'consent' => [
        'text' => 'نستخدم ملفات تعريف الارتباط لقياس الزيارات وتحسين الإعلانات. توافق على ذلك؟',
        'privacy' => 'سياسة الخصوصية',
        'yes' => 'موافق',
        'no' => 'رفض',
        'settings' => 'إعدادات ملفات تعريف الارتباط',
    ],

    // Discount coupons (docs/15-pre-launch.md, part 21.5).
    'coupon' => [
        'label' => 'كود الخصم',
        'apply' => 'طبّق',
        'remove' => 'إزالة',
        'line' => 'خصم الكوبون (:code)',
        'invalid' => 'الكود غير صحيح.',
        'unavailable' => 'هذا الكود غير متاح الآن.',
        'used_up' => 'انتهت مرات استخدام هذا الكود.',
        'used_before' => 'استخدمت هذا الكود من قبل.',
        'min_order' => 'هذا الكود لطلب بقيمة :amount أو أكثر.',
        'changed' => 'تغيّر هذا الكود منذ طبّقته. طبّقه مرة أخرى وراجع المجموع.',
    ],

    'checkout' => [
        'title' => 'إتمام الطلب',
        'steps' => ['البيانات', 'الدفع', 'المراجعة'],
        'details' => 'بيانات الاستلام',
        'areas' => 'نوصّل إلى المحافظات الموجودة في القائمة.',
        'choose_governorate' => 'اختر المحافظة',
        'too_many' => 'محاولات كثيرة، حاول بعد قليل.',
        // The buyer agrees to the terms before confirming (docs/15-pre-launch.md, part 13.4, D-331).
        'terms' => 'قرأت :link وأوافق عليها.',
        'terms_link' => 'الشروط والأحكام',
        'terms_required' => 'يجب الموافقة على الشروط والأحكام لتأكيد الطلب.',
        'fields' => [
            'name' => ['label' => 'الاسم الكامل', 'autocomplete' => 'name'],
            'phone' => ['label' => 'رقم الهاتف', 'autocomplete' => 'tel'],
            'city' => ['label' => 'المحافظة', 'autocomplete' => 'address-level1'],
            'area' => ['label' => 'المدينة', 'autocomplete' => 'address-level2'],
            'address' => ['label' => 'العنوان بالتفصيل', 'autocomplete' => 'street-address'],
            'note' => ['label' => 'ملاحظة للتوصيل (اختياري)', 'autocomplete' => 'off'],
        ],
        'errors' => [
            'name' => 'أدخل اسمك الكامل.',
            'phone' => 'أدخل رقم هاتف مصرياً صحيحاً: 11 رقماً ويبدأ بـ 01.',
            'city' => 'اختر المحافظة.',
            'area' => 'أدخل المدينة.',
            'address' => 'أدخل الشارع ورقم المبنى.',
            'note' => 'الملاحظة طويلة.',
        ],
        'to_payment' => 'التالي: الدفع',
        'back_to_cart' => 'العودة إلى السلة',
        'payment' => 'طريقة الدفع',
        'to_review' => 'التالي: المراجعة',
        'back' => 'رجوع',
        'review' => 'راجع طلبك',
        'delivery' => 'الاستلام',
        'edit' => 'تعديل',
        'edit_delivery' => 'تعديل بيانات الاستلام',
        'edit_payment' => 'تعديل طريقة الدفع',
        'confirm' => 'تأكيد الطلب',
        'check_again' => 'راجع الملخص وأكّد الطلب مرة أخرى.',
        'changed' => 'تغيّر سعر أو كمية في سلتك قبل اكتمال الطلب. راجع السلة وأكمل.',
        'qty' => 'الكمية',
    ],

    'pay' => [
        'cod' => ['name' => 'الدفع عند الاستلام', 'text' => 'تدفع عند وصول الطلب إليك.'],
        'card' => ['name' => 'الدفع الإلكتروني', 'text' => 'قريباً.'],
        'soon' => 'قريباً',
    ],

    'done' => [
        'title' => 'استلمنا طلبك',
        'number' => 'رقم طلبك:',
        'keep' => 'ستحتاجه مع رقم هاتفك لتتابع الطلب.',
        // Every cash order is confirmed with the buyer first (docs/15-pre-launch.md, parts 20 and 26).
        'confirm' => 'سنتواصل معك على واتساب أو بالهاتف لتأكيد الطلب، ثم نرسل إليك رسالة عند شحنه.',
        // An order without an email gets no messages (D-522).
        'confirm_guest' => 'سنتواصل معك على واتساب أو بالهاتف لتأكيد الطلب.',
        'continue' => 'تابع التسوق',
        'track' => 'تتبع الطلب',
        'view' => 'عرض الطلب',
    ],

    'login' => [
        'title' => 'تسجيل الدخول',
        // Google for buyers, email and password for merchants and the admin (docs/14-egypt.md, part 2).
        'tab_buyer' => 'مشترٍ',
        'tab_email' => 'تاجر أو إدارة',
        'intro' => 'سجّل الدخول بحساب Google، وستجد طلباتك كلها في مكان واحد.',
        'google' => 'الدخول بحساب Google',
        // Merchants and staff, never the admin (docs/15-pre-launch.md, part 43).
        'google_merchant' => 'دخول التاجر بحساب Google',
        'google_merchant_hint' => 'للتجار والموظفين فقط، وليس للإدارة.',
        'google_off' => 'الدخول بحساب Google غير متاح حالياً. يمكنك الشراء كضيف.',
        'guest_hint' => 'يمكنك الشراء دون حساب أيضاً، ومتابعة طلبك برقمه ورقم هاتفك.',
        'email_intro' => 'للتجار والموظفين والإدارة.',
        'merchant_new' => 'لديك متجر وتريد البيع معنا؟',
        'choose_title' => 'إلى أين تريد الدخول؟',
        'as_merchant' => 'لوحة التاجر: :store',
        'as_admin' => 'لوحة الإدارة',
        'phone' => 'رقم الهاتف',
        'done' => 'سجّلت الدخول إلى حسابك',
        'errors' => [
            'google' => 'تعذّر تسجيل دخولك بحساب Google. حاول مرة أخرى.',
            'google_email' => 'بريد حساب Google هذا غير مؤكد. جرّب حساباً آخر.',
            'google_merchant' => 'لا يمكن الدخول إلى هذا الحساب بحساب Google هذا. ادخل بالبريد الإلكتروني وكلمة المرور، أو تواصل معنا.',
            'choice_expired_email' => 'انتهى وقت الاختيار. أدخل كلمة المرور مرة أخرى.',
        ],
    ],

    // The wishlist (docs/15-pre-launch.md, part 31).
    'wishlist' => [
        'title' => 'المفضلة',
        'label' => 'المفضلة: :name',
        'add' => 'أضف إلى المفضلة',
        'saved' => 'في المفضلة',
        'added' => 'أُضيف إلى المفضلة',
        'removed' => 'حُذف من المفضلة',
        'remove' => 'احذف من المفضلة',
        'unavailable' => 'غير متاح',
        'empty' => 'لم تحفظ منتجات بعد. اضغط القلب على أي منتج لتجده هنا.',
        'count' => '{0} لا منتجات|{1} منتج واحد|{2} منتجان|[3,10] :count منتجات|[11,*] :count منتجًا',
    ],

    'account' => [
        'title' => 'حسابي',
        'email' => 'بريدك الإلكتروني:',
        'logout' => 'تسجيل الخروج',
        'logged_out' => 'سجّلت الخروج',
        'orders' => 'طلباتي',
        'count' => 'عدد الطلبات: :count',
        'order_no' => 'طلب رقم',
        'details' => 'التفاصيل',
        'no_orders' => 'لا توجد لديك طلبات بعد.',
        'amount' => 'المبلغ',
        'missing' => 'لم نجد هذا الطلب',
    ],

    'orders' => [
        'products' => 'المنتجات',
        'due' => 'المطلوب بعد الإلغاء',
        'print' => 'طباعة',
        'item' => 'المنتج',
        'unit' => 'سعر القطعة',
        'currency' => 'المبالغ ب:currency وشاملة الضريبة.',
        'cancel' => 'إلغاء الطلب',
        'cancel_confirm' => 'هل أنت متأكد من إلغاء الطلب بالكامل؟',
        'cancel_yes' => 'نعم، ألغِ الطلب',
        'cancel_no' => 'لا',
        'cancelled' => 'أُلغي طلبك',
    ],

    'track' => [
        'title' => 'تتبع الطلب',
        'intro' => 'أدخل رقم الطلب ورقم الهاتف الذي طلبت به.',
        'no' => 'رقم الطلب',
        'submit' => 'تتبع',
        'have_account' => 'لديك حساب؟',
        'sign_in' => 'سجّل الدخول',
        'see_all' => 'لترى كل طلباتك.',
        'date' => 'تاريخ الطلب:',
        'not_yet' => 'لم يتم بعد',
        'details' => 'تفاصيل الطلب',
        'another' => 'تتبع طلب آخر',
        'errors' => [
            'no' => 'أدخل رقم الطلب بالأرقام.',
            'phone' => 'أدخل رقم هاتف مصرياً صحيحاً: 11 رقماً ويبدأ بـ 01.',
            'not_found' => 'لم نجد طلباً بهذا الرقم ورقم الهاتف. تأكد منهما وحاول مرة أخرى.',
            'too_many' => 'محاولات كثيرة. حاول بعد دقيقة.',
        ],
    ],

    'info' => [
        'nav' => 'صفحات المتجر',
        'pages' => [
            'about' => 'من نحن',
            'contact' => 'تواصل معنا',
            'returns' => 'سياسة الاسترجاع',
            'shipping' => 'الشحن والتوصيل',
            'privacy' => 'سياسة الخصوصية',
            'terms' => 'الشروط والأحكام',
        ],
        'contact_phone' => 'الهاتف',
        'contact_whatsapp' => 'واتساب',
        'contact_email' => 'البريد الإلكتروني',
        'contact_hours' => 'مواعيد الرد',
        'shipping_table' => 'المحافظات والأسعار',
        'shipping_none' => 'التوصيل غير متاح بعد، تواصل معنا من صفحة :link.',
        'shipping_place' => 'المحافظة',
        'shipping_price' => 'سعر الشحن',
        'shipping_days' => 'مدة التوصيل',
        'shipping_carrier' => 'شركة الشحن',
        // By weight (docs/14-egypt.md, part 5.1, D-510, D-511).
        'shipping_extra' => 'كل كيلوجرام زيادة',
        'shipping_weight' => 'سعر الشحن يغطي أول :kg كجم من الشحنة. المنتج الكبير الخفيف يُحسب حسب حجمه.',
        'shipping_own' => 'قد يختلف سعر الشحن ومدة التوصيل من منتج لآخر. السعر النهائي في صفحة المنتج وصفحة الدفع.',
        // Under the shipping table (docs/15-pre-launch.md, part 18, D-392).
        'shipping_tax' => 'تُضاف ضريبة :rate% على سعر الشحن إذا كان البائع مسجلاً في الضريبة.',
    ],

    // The link line under an editable section (docs/15-pre-launch.md, part 13.7, D-339).
    'content' => [
        'preview' => 'معاينة: لم يُحفظ بعد',
        'links' => [
            'contact' => 'تواصل معنا',
            'track' => 'تتبع الطلب',
            'returns' => 'سياسة الاسترجاع',
            'shipping' => 'الشحن والتوصيل',
            'privacy' => 'سياسة الخصوصية',
            'terms' => 'الشروط والأحكام',
            'about' => 'من نحن',
        ],
    ],

    'status' => [
        'new' => 'تم استلام الطلب',
        'confirmed' => 'تم تأكيد الطلب',
        'ready' => 'تم التجهيز',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التوصيل',
        'cancelled' => 'ملغي',
        'returned' => 'مرتجع',
    ],

    'listing' => [
        'all' => 'كل المنتجات',
        'search' => 'نتائج البحث: :q',
        'all_description' => 'تسوّق كل أدوات المنزل من طلبات فريدة.',
        'category_description' => 'تسوّق :name من طلبات فريدة.',
        'count' => 'عدد المنتجات: :count',
        'sort' => 'الترتيب',
        'sorts' => ['best' => 'الأنسب', 'new' => 'الأحدث', 'low' => 'السعر من الأقل', 'high' => 'السعر من الأعلى'],
        'filters' => 'الفلاتر',
        'category' => 'التصنيف',
        'max_price' => 'أعلى سعر:',
        'available' => 'المتوفر فقط',
        'none' => 'لا توجد منتجات تطابق اختيارك.',
        'none_search' => 'لا توجد نتائج لـ «:q».',
        'try_other' => 'جرّب كلمة أخرى، أو تصفح التصنيفات:',
        'reset' => 'امسح الفلاتر',
    ],

    'home' => [
        'shop_now' => 'تسوّق الآن',
        'see_collection' => 'شاهد المجموعة',
        'by_category' => 'تسوّق حسب التصنيف',
        'all_products' => 'كل المنتجات',
        'see_details' => 'شاهد التفاصيل',
        'see_all' => 'عرض الكل',
        // The banner's controls when several products take turns (docs/15-pre-launch.md, part 37, D-489).
        'hero_controls' => 'منتجات الواجهة',
        'hero_go' => 'اعرض المنتج :n من :m: :name',
        'hero_pause' => 'إيقاف تبديل المنتجات',
        'hero_play' => 'تشغيل تبديل المنتجات',
    ],
];
