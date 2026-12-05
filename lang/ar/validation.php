<?php

/* Arabic messages for the rules used in the panels (docs/12-accounts.md). */
return [
    'required' => 'اكتب :attribute.',
    'required_if' => 'اكتب :attribute.',
    'email' => 'اكتب :attribute صحيح.',
    'unique' => ':attribute مستخدم في حساب ثاني.',
    'confirmed' => 'تأكيد :attribute ما يطابق.',
    'regex' => ':attribute بصيغة غير صحيحة.',
    'mimes' => ':attribute لازم يكون PDF.',
    'max' => [
        'file' => ':attribute أكبر من :max كيلوبايت (2 ميجا).',
        'string' => ':attribute أطول من :max حرف.',
    ],
    'min' => ['string' => ':attribute لازم :min خانات على الأقل.'],
    'file' => ':attribute لازم يكون ملف.',
    'uploaded' => 'ما قدرنا نرفع :attribute. جرب مرة ثانية.',
    'password' => [
        'letters' => ':attribute لازم يكون فيها حروف.',
        'mixed' => ':attribute لازم يكون فيها حروف كبيرة وصغيرة.',
        'numbers' => ':attribute لازم يكون فيها أرقام.',
        'symbols' => ':attribute لازم يكون فيها رموز.',
        'uncompromised' => ':attribute ظهرت في تسريب بيانات. اختر غيرها.',
    ],

    'attributes' => [
        'name' => 'الاسم',
        'trade_name' => 'الاسم التجاري',
        'contact_name' => 'اسم المسؤول',
        'phone' => 'رقم الجوال',
        'email' => 'الإيميل',
        'cr_number' => 'رقم السجل التجاري',
        'iban' => 'رقم الآيبان',
        'vat_number' => 'الرقم الضريبي',
        'city' => 'المدينة',
        'password' => 'كلمة السر',
        'code' => 'الرمز',
        'files.cr' => 'السجل التجاري',
        'files.id' => 'الهوية',
        'files.iban' => 'شهادة الآيبان',
        'files.vat' => 'شهادة الضريبة',
        'files.extra' => 'الملف الإضافي',
    ],
];
