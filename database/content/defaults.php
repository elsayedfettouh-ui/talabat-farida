<?php

/*
 * The first version of every editable text (docs/15-pre-launch.md, part 13, D-329 to D-339).
 * The migration saves each page here as version 1, so the store looks the same on the first day.
 * After that the super admin edits them from /admin/content, and this file is only a fallback.
 *
 * A page has 'fields' (named texts), 'intro' (paragraphs) and 'sections'. A section has a 'title',
 * paragraphs ('text'), points ('list') and an optional 'link' to one of Content::LINKS.
 */

return [
    'about' => [
        'fields' => [
            'description' => 'تعرّف على طلبات فريدة، متجر أدوات المنزل.',
        ],
        'intro' => [
            'طلبات فريدة متجر إلكتروني لأدوات المنزل: أدوات الطبخ، والتقديم والسفرة، والتخزين والتنظيم، والتنظيف، وأجهزة المطبخ.',
        ],
        'sections' => [
            [
                'title' => 'قصتنا',
                'text' => ['بدأنا طلبات فريدة لنجمع في مكان واحد ما يحتاجه البيت المصري من أدوات، بأسعار واضحة وطلب سهل. نختار التجار الذين نعمل معهم، ونراجع كل منتج قبل أن يظهر في المتجر.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'ماذا نقدم',
                'text' => [],
                'list' => [
                    'منتجات مختارة، يراجعها فريقنا قبل عرضها.',
                    'أسعار واضحة شاملة الضريبة، ويظهر الخصم بالسعر قبله.',
                    'الدفع عند الاستلام.',
                    'إرجاع المنتج خلال 14 يوماً من الاستلام.',
                    'متابعة الطلب في أي وقت من صفحة تتبع الطلب.',
                ],
                'link' => 'returns',
            ],
            [
                'title' => 'أين نوصّل',
                'text' => ['نوصّل إلى المحافظات الموضحة في صفحة الشحن والتوصيل، مع سعر الشحن ومدة التوصيل لكل محافظة.'],
                'list' => [],
                'link' => 'shipping',
            ],
        ],
    ],

    'returns' => [
        'fields' => [
            'description' => 'متى وكيف ترجع منتجاً من طلبات فريدة.',
        ],
        'intro' => ['توضح هذه الصفحة متى يمكنك إرجاع منتج، وكيف.'],
        'sections' => [
            ['title' => 'المدة', 'text' => ['يمكنك إرجاع المنتج خلال 14 يوماً من استلام الطلب.'], 'list' => [], 'link' => null],
            ['title' => 'الشروط', 'text' => [], 'list' => ['يُرجع المنتج بحالته الأصلية، أو إذا وصلك تالفاً.', 'لا يُرجع المنتج الذي تلف لدى العميل.'], 'link' => null],
            ['title' => 'الخطوات', 'text' => [], 'list' => ['تواصل معنا ومعك رقم الطلب.', 'نتفق معك على طريقة إرجاع المنتج.'], 'link' => 'contact'],
            ['title' => 'استرداد المبلغ', 'text' => ['يُرد المبلغ إليك بتحويل إلى المحفظة أو تحويل بنكي. وتكلفة شحن الإرجاع على العميل.'], 'list' => [], 'link' => null],
        ],
    ],

    'privacy' => [
        'fields' => [
            'description' => 'ما البيانات التي تجمعها طلبات فريدة، ولماذا، ومع من تشاركها.',
        ],
        'intro' => ['توضح هذه الصفحة البيانات التي نجمعها منك، ولماذا، ومع من نشاركها.'],
        'sections' => [
            ['title' => 'البيانات التي نجمعها', 'text' => [], 'list' => [
                'الاسم ورقم الهاتف والعنوان، عند الطلب.',
                'اسمك وبريدك الإلكتروني من حساب Google، عند تسجيل الدخول به.',
                'تفاصيل طلباتك: المنتجات والمبالغ وطريقة الدفع.',
            ], 'link' => null],
            ['title' => 'فيمَ نستخدمها', 'text' => [], 'list' => [
                'توصيل طلبك والتواصل معك بشأنه.',
                'إرسال رسائل حالة الطلب إلى بريدك الإلكتروني، إذا سجّلت الدخول بحساب Google.',
                'تمكينك من رؤية طلباتك ومتابعتها.',
            ], 'link' => null],
            ['title' => 'مع من نشاركها', 'text' => ['نشارك ما يلزم فقط مع التاجر الذي يجهّز طلبك ومع من يوصله. ولا نبيع بياناتك لأي جهة.', 'وإذا وافقت على ملفات تعريف الارتباط، تصل إلى Meta و Google بيانات تصفحك للمتجر، دون اسمك أو هاتفك أو بريدك الإلكتروني.'], 'list' => [], 'link' => null],
            ['title' => 'ملفات تعريف الارتباط', 'text' => ['نستخدم ملف تعريف ارتباط للجلسة يحفظ سلتك وتسجيل دخولك، وهو ضروري لعمل المتجر. وإذا وافقت، نستخدم أيضاً Meta Pixel و Google Analytics لقياس الزيارات وفعالية الإعلانات، وتضع هذه الأدوات ملفات تعريف ارتباط خاصة بها. ويمكنك تغيير اختيارك في أي وقت من رابط "إعدادات ملفات تعريف الارتباط" أسفل الصفحة.'], 'list' => [], 'link' => null],
            ['title' => 'مدة الحفظ', 'text' => ['نحتفظ ببياناتك المدة اللازمة للغرض الذي جمعناها من أجله، وفقاً لقانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020.'], 'list' => [], 'link' => null],
            ['title' => 'حقوقك', 'text' => ['يمكنك طلب نسخة من بياناتك أو تعديلها أو حذفها بالتواصل معنا.'], 'list' => [], 'link' => 'contact'],
        ],
    ],

    'shipping' => [
        'fields' => [
            'description' => 'المحافظات التي نوصل إليها وأسعار الشحن ومدته في طلبات فريدة.',
            'after_table' => 'يُحسب الشحن مرة واحدة لكل شحنة في الطلب، والدفع عند الاستلام.',
            'note' => 'يمكنك متابعة طلبك في أي وقت.',
        ],
        'intro' => ['كل ما تحتاج معرفته عن توصيل طلبك.'],
        'sections' => [],
    ],

    'contact' => [
        'fields' => [
            'description' => 'طرق التواصل مع طلبات فريدة ومواعيد الرد.',
            'hours' => '24 ساعة، طوال أيام الأسبوع',
            'note' => 'إذا كان سؤالك عن طلب، فاجعل رقم الطلب جاهزاً.',
        ],
        'intro' => ['إذا كان لديك سؤال عن منتج أو طلب، تواصل معنا بالطريقة التي تناسبك.'],
        'sections' => [],
    ],

    'terms' => [
        'fields' => [
            'description' => 'الشروط والأحكام لاستخدام متجر طلبات فريدة والشراء منه: الطلب والدفع والتوصيل والإلغاء والاسترجاع.',
        ],
        'intro' => ['هذه الشروط تنظّم استخدامك لمتجر طلبات فريدة وشراءك منه. بتأكيد طلبك فإنك توافق عليها.'],
        'sections' => [
            ['title' => '1. المتجر', 'text' => [], 'list' => [
                'طلبات فريدة متجر إلكتروني لأدوات المنزل داخل مصر.',
                'تعرض فيه منتجات طلبات فريدة ومنتجات بائعين معتمدين، ويراجع فريقنا كل منتج قبل ظهوره.',
            ], 'link' => null],
            ['title' => '2. الطلب', 'text' => [], 'list' => [
                'يتأكد طلبك عند ظهور صفحة "استلمنا طلبك" ورقم الطلب.',
                'أنت مسؤول عن صحة الاسم والهاتف والعنوان. وإذا تعذّر التواصل معك أو الوصول إليك، فقد يُلغى الطلب.',
                'قد يصلك الطلب في أكثر من شحنة.',
            ], 'link' => null],
            ['title' => '3. الأسعار والدفع', 'text' => [], 'list' => [
                'الأسعار بالجنيه المصري وشاملة الضريبة، ويظهر الخصم بالسعر قبله.',
                'يُضاف سعر الشحن حسب المحافظة، ويظهر قبل تأكيد الطلب.',
                'الدفع عند الاستلام.',
                'السعر الذي يُحفظ مع طلبك لا يتغير بعد تأكيده.',
            ], 'link' => null],
            ['title' => '4. الشحن والتوصيل', 'text' => [], 'list' => [
                'نوصّل إلى المحافظات الموضحة في صفحة "الشحن والتوصيل"، بالأسعار والمدد المكتوبة فيها.',
                'مدة التوصيل تقديرية، وقد تتأخر لأسباب خارجة عن إرادتنا.',
            ], 'link' => 'shipping'],
            ['title' => '5. إلغاء الطلب', 'text' => [], 'list' => [
                'يمكنك إلغاء طلبك بالكامل من صفحة الطلب ما دام لم يبدأ تجهيزه.',
                'للمتجر أن يلغي الطلب أو جزءاً منه إذا نفد المنتج أو كانت بيانات الطلب غير صحيحة، ونبلغك بذلك.',
            ], 'link' => null],
            ['title' => '6. الاسترجاع', 'text' => [], 'list' => [
                'يمكنك إرجاع المنتج خلال 14 يوماً من الاستلام، وفق صفحة "سياسة الاسترجاع".',
            ], 'link' => 'returns'],
            ['title' => '7. الحساب', 'text' => [], 'list' => [
                'يمكنك الطلب بدون حساب، أو بحساب Google لمتابعة طلباتك.',
                'لا تشارك بيانات دخولك مع غيرك.',
            ], 'link' => null],
            ['title' => '8. الخصوصية', 'text' => [], 'list' => [
                'نستخدم بياناتك لتوصيل طلبك والتواصل معك فقط، وفق صفحة "سياسة الخصوصية".',
            ], 'link' => 'privacy'],
            ['title' => '9. تعديل الشروط', 'text' => [], 'list' => [
                'قد نعدّل هذه الشروط، ويسري التعديل على الطلبات الجديدة فقط. ويبقى كل طلب على الشروط التي وافقت عليها عند تأكيده.',
            ], 'link' => null],
            ['title' => '10. التواصل والقانون', 'text' => [], 'list' => [
                'لأي سؤال أو شكوى تواصل معنا من صفحة "تواصل معنا".',
                'تخضع هذه الشروط لقوانين جمهورية مصر العربية.',
            ], 'link' => 'contact'],
        ],
    ],

    'merchant_terms' => [
        'fields' => [
            'title' => 'شروط البيع في طلبات فريدة',
        ],
        'intro' => [],
        'sections' => [
            ['title' => '1. التسجيل والموافقة', 'text' => ['يرفع التاجر بيانات صحيحة وسارية: السجل التجاري، والبطاقة الضريبية، وبطاقة الرقم القومي، وشهادة الآيبان. ولا يبدأ البيع إلا بعد موافقة إدارة طلبات فريدة، ولها أن ترفض الطلب مع ذكر السبب.'], 'list' => [], 'link' => null],
            ['title' => '2. المنتجات', 'text' => [], 'list' => [
                'التاجر مسؤول عن صحة بيانات منتجاته وصورها وأسعارها وكمياتها، وعن أن بيعها مسموح قانوناً.',
                'لا يظهر أي منتج أو تعديل عليه في المتجر إلا بعد موافقة الإدارة.',
                'للإدارة أن ترفض منتجاً أو توقفه أو تعدّل بياناته، مع ذكر السبب في لوحة التاجر.',
            ], 'link' => null],
            ['title' => '3. اسم التاجر', 'text' => ['يبيع التاجر باسم طلبات فريدة، ولا يظهر اسمه للمشتري. ولا يتواصل مع المشتري خارج المتجر لبيع منتجات أو عرض أسعار أخرى.'], 'list' => [], 'link' => null],
            ['title' => '4. الطلبات والشحن', 'text' => [], 'list' => [
                'يجهّز التاجر الطلب ويشحنه بنفسه، ويحدّث حالته من لوحته: "تم الشحن" ثم "تم التوصيل".',
                'للتاجر أن يلغي طلبه قبل شحنه، مع ذكر سبب يراه المشتري.',
                'يُقبل إرجاع المنتج خلال 14 يوماً من الاستلام وفق سياسة الاسترجاع في المتجر.',
            ], 'link' => null],
            ['title' => '5. العمولة والمستحقات', 'text' => [], 'list' => [
                'تحدد الإدارة عمولة كل منتج عند الموافقة عليه، ويراها التاجر في لوحته. ولا تُحسب العمولة على الشحن.',
                'يُحصَّل ثمن الطلبات لحساب طلبات فريدة، ثم يُحوَّل إلى التاجر صافي مستحقاته عن الطلبات التي وصلت وانتهت مدة إرجاعها، على الآيبان المسجل.',
                'يرى التاجر مستحقاته وتحويلاته في لوحته.',
            ], 'link' => null],
            ['title' => '6. الضريبة', 'text' => ['التاجر مسؤول عن التزاماته الضريبية. وتظهر الأسعار للمشتري شاملة الضريبة حسب إعداد ضريبة التاجر.'], 'list' => [], 'link' => null],
            ['title' => '7. الإيقاف', 'text' => ['للإدارة أن توقف حساب التاجر إذا خالف هذه الشروط، مع ذكر السبب. وعند الإيقاف تختفي منتجاته فوراً، وتُكمَّل طلباته قيد التنفيذ.'], 'list' => [], 'link' => null],
            ['title' => '8. تعديل الشروط', 'text' => ['لطلبات فريدة أن تعدّل هذه الشروط، وتُبلغ التجار بالتعديل قبل العمل به.'], 'list' => [], 'link' => null],
            ['title' => '9. القانون', 'text' => ['تخضع هذه الشروط لقوانين جمهورية مصر العربية.'], 'list' => [], 'link' => null],
        ],
    ],

    'home' => [
        'fields' => [
            'description' => 'تسوّق أجهزة المطبخ والمنزل من فيليبس ونيوتريكوك وكينوود وبراون: خلاطات وقلايات هوائية وقدور ضغط ومراوح ومكاوٍ. الدفع عند الاستلام، والتوصيل لمعظم محافظات مصر.',
            'hero_title' => 'كل أدوات بيتك في مكان واحد',
            'hero_text' => 'نراجع كل منتج قبل أن يظهر في المتجر، والدفع عند الاستلام.',
            'new' => 'وصل حديثاً',
            'essentials' => 'أساسيات المطبخ',
            'featured_title' => 'غلاية كهربائية لكل يوم',
            'featured_text' => 'مقبض مريح ومؤشر واضح لمستوى الماء.',
            'service_1_title' => 'تابع طلبك',
            'service_1_text' => 'من الطلب حتى الاستلام',
            'service_2_title' => 'الدفع عند الاستلام',
            'service_2_text' => 'تدفع عند وصول الطلب إليك',
            'service_3_title' => 'استرجاع واضح',
            'service_3_text' => 'خلال 14 يوماً من الاستلام',
            'service_4_title' => 'تواصل معنا',
            'service_4_text' => '24 ساعة، طوال الأسبوع',
        ],
        'intro' => [],
        'sections' => [],
    ],

    'footer' => [
        'fields' => [
            'about' => 'نص تعريفي قصير عن المتجر، يُحدد لاحقاً.',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'whatsapp' => [
        'fields' => [
            'general' => 'مرحباً، لدي استفسار عن متجر طلبات فريدة.',
            'product' => 'مرحباً، لدي استفسار عن هذا المنتج:',
        ],
        'intro' => [],
        'sections' => [],
    ],
    // The WhatsApp message with a special request's price. The places in braces are in App\Orders\QuoteMessage.
    'special_quote' => [
        'fields' => [
            'message' => <<<'TEXT'
                مرحباً {اسم العميل}، معك متجر طلبات فريدة بخصوص طلبك رقم {رقم الطلب}: {المنتج}
                السعر {السعر}، {التوصيل}.
                العربون {العربون} ({نسبة العربون})، والباقي {الباقي} عند الاستلام.
                يصلك خلال {مدة التوفير} من دفع العربون.

                *لو ألغيت الطلب بعد دفع العربون:*
                • خلال {أيام الاسترداد الكامل} من الدفع: يرجع لك {العربون} كاملة.
                • من اليوم {أول يوم للخصم} إلى {آخر يوم للخصم الأول}: يرجع لك {يرجع بعد الخصم الأول} (خصم {نسبة الخصم الأول} من سعر المنتج).
                • بعد اليوم {آخر يوم للخصم الأول}: يرجع لك {يرجع بعد الخصم الثاني} (خصم {نسبة الخصم الثاني} من سعر المنتج).

                *يرجع لك كل ما دفعته بدون خصم:*
                لو تأخرنا عن الموعد، أو تعذّر توفير المنتج، أو وصلك فيه عيب أو تلف.

                *بعد الاستلام:* المنتج السليم لا يُسترجع.

                الشروط كاملة: {رابط الشروط}

                هل تؤكد الطلب؟
                TEXT,
        ],
        'intro' => [],
        'sections' => [],
    ],
    // The cancel terms of special requests. The places in braces are in App\Orders\CancelTerms.
    'special_cancel' => [
        'fields' => [
            'title' => 'إلغاء الطلب الخاص واسترداد العربون',
            'free' => 'خلال {أيام الاسترداد الكامل} من دفع العربون: نرد لك العربون كاملاً.',
            'mid' => 'من اليوم {أول يوم للخصم} إلى اليوم {آخر يوم للخصم الأول}: نخصم {نسبة الخصم الأول} من سعر المنتج، ونرد لك الباقي من العربون.',
            'late' => 'بعد اليوم {آخر يوم للخصم الأول}: نخصم {نسبة الخصم الثاني} من سعر المنتج، ونرد لك الباقي من العربون.',
            'more' => <<<'TEXT'
                الخصم من سعر المنتج وحده، بدون التوصيل. مثال: منتج سعره {سعر المثال} وعربونه {عربون المثال}، يرجع لك {يرجع بعد الخصم الأول} بعد الخصم الأول، أو {يرجع بعد الخصم الثاني} بعد الخصم الثاني.
                إذا كان في المنتج عيب صناعة أو تلف بسبب التوصيل: نرد لك كل ما دفعته بدون خصم.
                إذا تأخرنا عن المدة المتفق عليها، أو تعذّر توفير المنتج: نرد لك العربون كاملاً.
                نوفر المنتج خصيصاً لك من الخليج، لذلك لا يُرجع المنتج السليم بعد استلامه لتغيير الرأي.
                TEXT,
            'short' => 'العربون يُرد كاملاً خلال {أيام الاسترداد الكامل} من دفعه، ثم تُخصم مصاريف. ولا يُرجع المنتج السليم بعد استلامه.',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'ticker' => [
        'fields' => ['line_1' => '', 'line_2' => '', 'line_3' => '', 'line_4' => '', 'line_5' => ''],
        'intro' => [],
        'sections' => [],
    ],

    /*
     * The buyer's pages in English (docs/15-pre-launch.md, part 54, D-541), from the Arabic texts the store
     * showed on 2026-12-28. The Arabic terms, privacy and returns are the ones that apply.
     */
    'about_en' => [
        'fields' => [
            'description' => 'Talabat Farida is an online store for kitchen and home appliances from global brands, imported from the Gulf. Cash on delivery across Egypt.',
        ],
        'intro' => [
            'Talabat Farida is an online store for kitchen and home appliances in Egypt: blenders, air fryers, pressure cookers and kettles, as well as fans, vacuums and irons.',
        ],
        'sections' => [
            [
                'title' => 'Our products',
                'text' => ['We offer appliances from brands such as Philips, Nutricook, Kenwood and Braun, imported from the Gulf, and deliver them to you in Egypt. We review every product before we list it, and we write its specifications and price clearly before you order.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'What we offer',
                'text' => [],
                'list' => [
                    'Appliances from global brands, reviewed by our team before they are listed.',
                    'Clear prices with tax included. A discount is always shown next to the original price.',
                    'Cash on delivery.',
                    'Returns within 14 days of delivery.',
                    'Order tracking at any time from the Track Order page.',
                ],
                'link' => 'returns',
            ],
            [
                'title' => 'Where we deliver',
                'text' => ['We deliver to the governorates listed on the Shipping & Delivery page, with the shipping price and delivery time for each one.'],
                'list' => [],
                'link' => 'shipping',
            ],
        ],
    ],
    'returns_en' => [
        'fields' => [
            'description' => 'When and how to return a product to Talabat Farida.',
        ],
        'intro' => [
            'This page explains when you can return a product, and how.',
            'This is an English translation. If it differs from the Arabic text, the Arabic text applies.',
        ],
        'sections' => [
            [
                'title' => 'Time limit',
                'text' => ['You can return a product within 14 days of receiving your order.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'Conditions',
                'text' => [],
                'list' => [
                    'The product must be in its original condition, unless it reached you damaged.',
                    'A product damaged while with the customer cannot be returned.',
                ],
                'link' => null,
            ],
            [
                'title' => 'Steps',
                'text' => [],
                'list' => [
                    'Contact us with your order number.',
                    'We agree with you on how to return the product.',
                ],
                'link' => 'contact',
            ],
            [
                'title' => 'Refunds',
                'text' => ['We refund you by transfer to your mobile wallet or bank account. The customer pays the return shipping cost.'],
                'list' => [],
                'link' => null,
            ],
        ],
    ],
    'privacy_en' => [
        'fields' => [
            'description' => 'What data Talabat Farida collects, why, and who we share it with.',
        ],
        'intro' => [
            'This page explains what data we collect from you, why, and who we share it with.',
            'This is an English translation. If it differs from the Arabic text, the Arabic text applies.',
        ],
        'sections' => [
            [
                'title' => 'Data we collect',
                'text' => [],
                'list' => [
                    'Your name, phone number and address, when you order.',
                    'Your name and email from your Google account, when you sign in with it.',
                    'Your order details: products, amounts and payment method.',
                    'Your phone number, if you ask us to tell you when a product is back in stock.',
                ],
                'link' => null,
            ],
            [
                'title' => 'How we use it',
                'text' => [],
                'list' => [
                    'To deliver your order and contact you about it.',
                    'To email you about your order status, if you signed in with Google.',
                    'To let you see and track your orders.',
                ],
                'link' => null,
            ],
            [
                'title' => 'Who we share it with',
                'text' => ['We share only what is needed, with the merchant who prepares your order and with whoever delivers it. We do not sell your data to anyone.', 'If you accept cookies, Meta and Google receive data about how you browse the store, without your name, phone number or email.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'Cookies',
                'text' => ['We use a session cookie that keeps your cart and your sign-in. The store needs it to work. If you agree, we also use Meta Pixel and Google Analytics to measure visits and how well our ads work, and these tools set their own cookies. You can change your choice at any time from the "Cookie settings" link at the bottom of the page.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'How long we keep it',
                'text' => ['We keep your data for as long as the purpose we collected it for requires, in line with the Egyptian Personal Data Protection Law No. 151 of 2020.'],
                'list' => [],
                'link' => null,
            ],
            [
                'title' => 'Your rights',
                'text' => ['You can ask for a copy of your data, or ask us to correct or delete it, by contacting us.'],
                'list' => [],
                'link' => 'contact',
            ],
        ],
    ],
    'shipping_en' => [
        'fields' => [
            'description' => 'The governorates Talabat Farida delivers to, with shipping prices and delivery times.',
            'after_table' => 'Shipping is charged once for each shipment in the order. Payment is cash on delivery.',
            'note' => 'You can track your order at any time.',
        ],
        'intro' => [
            'Everything you need to know about the delivery of your order.',
        ],
        'sections' => [],
    ],
    'contact_en' => [
        'fields' => [
            'description' => 'How to contact Talabat Farida, and when we reply.',
            'hours' => '24 hours a day, 7 days a week',
            'note' => 'If your question is about an order, please have your order number ready.',
        ],
        'intro' => [
            'If you have a question about a product or an order, contact us in the way that suits you.',
        ],
        'sections' => [],
    ],
    'terms_en' => [
        'fields' => [
            'description' => 'The terms for using the Talabat Farida store and buying from it: orders, payment, delivery, cancellation and returns.',
        ],
        'intro' => [
            'These terms govern your use of the Talabat Farida store and your purchases from it. By confirming your order, you agree to them.',
            'This is an English translation. If it differs from the Arabic text, the Arabic text applies.',
        ],
        'sections' => [
            [
                'title' => '1. The store',
                'text' => [],
                'list' => [
                    'Talabat Farida is an online store for household goods in Egypt.',
                    'It lists products from Talabat Farida and from approved sellers, and our team reviews every product before it appears.',
                ],
                'link' => null,
            ],
            [
                'title' => '2. Orders',
                'text' => [],
                'list' => [
                    'Your order is confirmed when the "We received your order" page appears with your order number.',
                    'You are responsible for giving a correct name, phone number and address. If we cannot contact you or reach you, the order may be cancelled.',
                    'Your order may arrive in more than one shipment.',
                ],
                'link' => null,
            ],
            [
                'title' => '3. Prices and payment',
                'text' => [],
                'list' => [
                    'Prices are in Egyptian pounds and include tax. A discount is shown next to the original price.',
                    'Shipping is added according to the governorate, and is shown before you confirm the order.',
                    'Payment is cash on delivery.',
                    'The price saved with your order does not change after you confirm it.',
                ],
                'link' => null,
            ],
            [
                'title' => '4. Shipping and delivery',
                'text' => [],
                'list' => [
                    'We deliver to the governorates listed on the "Shipping & Delivery" page, at the prices and times written there.',
                    'Delivery times are estimates, and may be longer for reasons beyond our control.',
                ],
                'link' => 'shipping',
            ],
            [
                'title' => '5. Cancelling an order',
                'text' => [],
                'list' => [
                    'You can cancel your whole order from the order page as long as we have not started preparing it.',
                    'The store may cancel the order, or part of it, if a product runs out or the order details are incorrect. We will let you know.',
                ],
                'link' => null,
            ],
            [
                'title' => '6. Returns',
                'text' => [],
                'list' => [
                    'You can return a product within 14 days of delivery, as explained on the "Return Policy" page.',
                ],
                'link' => 'returns',
            ],
            [
                'title' => '7. Your account',
                'text' => [],
                'list' => [
                    'You can order without an account, or with a Google account to follow your orders.',
                    'Do not share your sign-in details with anyone.',
                ],
                'link' => null,
            ],
            [
                'title' => '8. Privacy',
                'text' => [],
                'list' => [
                    'We use your data only to deliver your order and contact you, as explained on the "Privacy Policy" page.',
                ],
                'link' => 'privacy',
            ],
            [
                'title' => '9. Changes to these terms',
                'text' => [],
                'list' => [
                    'We may change these terms. A change applies to new orders only. Each order stays under the terms you agreed to when you confirmed it.',
                ],
                'link' => null,
            ],
            [
                'title' => '10. Contact and law',
                'text' => [],
                'list' => [
                    'For any question or complaint, contact us from the "Contact Us" page.',
                    'These terms are governed by the laws of the Arab Republic of Egypt.',
                ],
                'link' => 'contact',
            ],
        ],
    ],
    'home_en' => [
        'fields' => [
            'description' => 'Shop kitchen and home appliances from Philips, Nutricook, Kenwood and Braun: blenders, air fryers, pressure cookers and fans. Cash on delivery in Egypt.',
            'hero_title' => 'Kitchen and home appliances in one place',
            'hero_text' => 'We review every product before it appears in the store. Pay cash on delivery.',
            'new' => 'New arrivals',
            'essentials' => 'Kitchen essentials',
            'featured_title' => 'An electric kettle for every day',
            'featured_text' => 'A comfortable handle and a clear water level indicator.',
            'service_1_title' => 'Track your order',
            'service_1_text' => 'From order to delivery',
            'service_2_title' => 'Cash on delivery',
            'service_2_text' => 'You pay when your order arrives',
            'service_3_title' => 'Clear returns',
            'service_3_text' => 'Within 14 days of delivery',
            'service_4_title' => 'Contact us',
            'service_4_text' => '24 hours a day, 7 days a week',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'footer_en' => [
        'fields' => [
            'about' => 'Talabat Farida is a store for kitchen and home appliances from trusted brands. We review every product before we list it. Cash on delivery, and returns within 14 days.',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'whatsapp_en' => [
        'fields' => [
            'general' => 'Hello, I have a question about the Talabat Farida store.',
            'product' => 'Hello, I have a question about this product:',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'special_cancel_en' => [
        'fields' => [
            'title' => 'Cancelling a special request and getting the deposit back',
            'free' => 'Within {free days} of paying the deposit: we refund the full deposit.',
            'mid' => 'From day {first fee day} to day {last day of first fee}: we keep {first fee} of the product price, and refund the rest of the deposit.',
            'late' => 'After day {last day of first fee}: we keep {second fee} of the product price, and refund the rest of the deposit.',
            'more' => <<<'TEXT'
                The fee is on the product price only, without delivery. Example: for a product at {example price} with a deposit of {example deposit}, you get back {back after first fee} after the first fee, or {back after second fee} after the second fee.
                If the product has a manufacturing defect or was damaged in delivery: we refund everything you paid.
                If we are later than the time we agreed on, or cannot get the product: we refund the full deposit.
                We bring the product from the Gulf especially for you, so a sound product cannot be returned after delivery for a change of mind.
                TEXT,
            'short' => 'The deposit is refunded in full within {free days} of paying it, then costs are kept. A sound product cannot be returned after delivery.',
        ],
        'intro' => [],
        'sections' => [],
    ],
    'ticker_en' => [
        'fields' => [
            'line_1' => 'All our products are imported from the Gulf, from trusted global brands',
            'line_2' => 'Free shipping on every order of EGP 10,000 or more',
            'line_3' => '',
            'line_4' => '',
            'line_5' => '',
        ],
        'intro' => [],
        'sections' => [],
    ],
];
