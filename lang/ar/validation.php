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
    // A file over the server's limit fails here, before the "max" rule (BUG-004); files and photos are both 2 MB at most.
    // No :attribute: Livewire's upload check only knows the field as "files.0". The message shows under the field anyway.
    'uploaded' => 'ما قدرنا نرفع الملف. تأكد إن حجمه أقل من 2 ميجا وجرب مرة ثانية.',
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
        // Nested, not 'files.cr' => ...: labels and Livewire's upload message look them up
        // as validation.attributes.files.cr, which reads the dot as nesting (BUG-003).
        'files' => [
            'cr' => 'السجل التجاري',
            'id' => 'الهوية',
            'iban' => 'شهادة الآيبان',
            'vat' => 'شهادة الضريبة',
            'extra' => 'الملف الإضافي',
        ],
    ],
];
