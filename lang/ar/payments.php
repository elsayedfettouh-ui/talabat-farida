<?php

// Payment states and payouts (docs/07-payments-shipping.md, docs/14-egypt.md). Cash on delivery at launch (D-217).
return [
    'status' => [
        'on_delivery' => 'الدفع عند الاستلام',
        'pending' => 'مستني الدفع',
        'paid' => 'مدفوع أونلاين',
        'void' => 'اتلغى قبل الدفع',
        'partially_refunded' => 'مدفوع، واترجع جزء منه',
        'refunded' => 'مدفوع، واترجع كله',
    ],
    'payouts' => [
        'minus' => 'سالب',
        'owed' => 'المستحق للتاجر',
        'owes' => 'على التاجر',
        'owed_to_you' => 'مستحق ليك',
        'you_owe' => 'عليك',
        'waiting' => 'مستني مدة الإرجاع تخلص',
        'earned' => 'مجموع الشحنات المحسوبة',
        'sent' => 'اللي اتحوّل للتاجر',
        'received' => 'اللي اتستلم من التاجر',
        'rule' => 'الشحنة بتتحسب بعد 7 أيام من توصيلها. في الدفع عند الاستلام الفلوس بتبقى مع التاجر، فعليه العمولة، وعليه الشحن كمان لو الإدارة مخلية رسوم الشحن للمتجر.',
        'lines' => 'الشحنات المحسوبة',
        'movements' => 'الحركات',
        'order' => 'الطلب',
        'delivered' => 'تاريخ التوصيل',
        'method' => 'الحساب',
        'card_net' => 'أونلاين: الصافي',
        'cod_commission' => 'عند الاستلام: على التاجر',
        'line_amount' => 'المبلغ',
    ],
];
