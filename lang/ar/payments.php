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
        'rule' => 'تُحتسب الشحنة يوم توصيلها، والمرتجع قيد عكسي يوم رجوعه. في الدفع عند الاستلام يبقى المبلغ مع التاجر، فتكون العمولة عليه، ويكون الشحن عليه أيضاً إذا جعلت الإدارة رسوم الشحن للمتجر.',
        'in_window' => 'منه :amount لا يزال في مدة الإرجاع.',
        'in_window_short' => 'منه في مدة الإرجاع',
        'statement' => 'كشف الحساب',
        'columns' => [
            'date' => 'التاريخ',
            'details' => 'البيان',
            'debit' => 'مدين (على التاجر)',
            'credit' => 'دائن (للتاجر)',
            'debit_you' => 'مدين (عليك)',
            'credit_you' => 'دائن (لك)',
            'balance' => 'الرصيد',
        ],
        'side' => ['credit' => 'له', 'debit' => 'عليه', 'credit_you' => 'لك', 'debit_you' => 'عليك'],
        'opening_line' => 'رصيد أول المدة',
        'closing_line' => 'رصيد آخر المدة',
        'ledger' => [
            'delivery' => 'توصيل طلب :number',
            'delivery_card' => 'توصيل طلب :number (مدفوع إلكترونياً): الصافي',
            'commission' => 'عمولة :amount',
            'shipping' => 'وشحن :amount',
            'return' => 'مرتجع طلب :number',
            'to_merchant' => 'تحويل إلى التاجر',
            'from_merchant' => 'استلام من التاجر',
            'to_merchant_you' => 'تحويل إليك',
            'from_merchant_you' => 'استلام منك',
            'reference' => 'مرجع :ref',
        ],
        'movements' => 'الحركات',
    ],
];
