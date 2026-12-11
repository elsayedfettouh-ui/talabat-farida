<?php

// Payment states and payouts (docs/07-payments-shipping.md, docs/14-egypt.md). Cash on delivery at launch (D-217). Simple Fusha (D-240, D-241).
return [
    'status' => [
        'on_delivery' => 'الدفع عند الاستلام',
        'pending' => 'بانتظار الدفع',
        'paid' => 'مدفوع إلكترونياً',
        'void' => 'أُلغي قبل الدفع',
        'partially_refunded' => 'مدفوع، واستُرد جزء منه',
        'refunded' => 'مدفوع، واستُرد بالكامل',
    ],
    'payouts' => [
        'minus' => 'سالب',
        'owed' => 'المستحق للتاجر',
        'owes' => 'على التاجر',
        'owed_to_you' => 'مستحق لك',
        'you_owe' => 'عليك',
        'waiting' => 'بانتظار انتهاء مدة الإرجاع',
        'earned' => 'مجموع الشحنات المحتسبة',
        'sent' => 'ما حُوّل إلى التاجر',
        'received' => 'ما استُلم من التاجر',
        'rule' => 'تُحتسب الشحنة بعد 7 أيام من توصيلها. في الدفع عند الاستلام يبقى المبلغ مع التاجر، فتكون العمولة عليه، ويكون الشحن عليه أيضاً إذا جعلت الإدارة رسوم الشحن للمتجر.',
        'lines' => 'الشحنات المحتسبة',
        'movements' => 'الحركات',
        'order' => 'الطلب',
        'delivered' => 'تاريخ التوصيل',
        'method' => 'الحساب',
        'card_net' => 'إلكتروني: الصافي',
        'cod_commission' => 'عند الاستلام: على التاجر',
        'line_amount' => 'المبلغ',
    ],
];
