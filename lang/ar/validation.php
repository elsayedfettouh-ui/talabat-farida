<?php

/* Arabic messages for the rules used in the panels (docs/12-accounts.md), in simple Fusha (D-240, D-241). */
return [
    'required' => 'أدخل :attribute.',
    'required_if' => 'أدخل :attribute.',
    'email' => 'أدخل :attribute بشكل صحيح.',
    'unique' => ':attribute مستخدم في حساب آخر.',
    'confirmed' => 'تأكيد :attribute غير مطابق.',
    'regex' => ':attribute غير صحيح.',
    'mimes' => 'يجب أن يكون :attribute بصيغة PDF.',
    'max' => [
        'file' => ':attribute أكبر من :max كيلوبايت (2 ميجابايت).',
        'string' => ':attribute أطول من :max حرف.',
    ],
    'min' => ['string' => 'يجب ألا يقل :attribute عن :min خانات.'],
    'file' => 'يجب أن يكون :attribute ملفاً.',
    // A file over the server's limit fails here, before the "max" rule (BUG-004): files are 2 MB at most and product photos 10 MB (D-351).
    // No :attribute: Livewire's upload check only knows the field as "files.0". The message shows under the field anyway.
    'uploaded' => 'تعذّر رفع الملف. تأكد أن حجمه أقل من 2 ميجابايت للملفات و10 ميجابايت للصور، وحاول مرة أخرى.',
    'password' => [
        'letters' => 'يجب أن تحتوي :attribute على حروف.',
        'mixed' => 'يجب أن تحتوي :attribute على حروف كبيرة وصغيرة.',
        'numbers' => 'يجب أن تحتوي :attribute على أرقام.',
        'symbols' => 'يجب أن تحتوي :attribute على رموز.',
        'uncompromised' => 'ظهرت :attribute في تسريب بيانات. اختر غيرها.',
    ],

    'attributes' => [
        'name' => 'الاسم',
        'trade_name' => 'الاسم التجاري',
        'contact_name' => 'اسم المسؤول',
        'phone' => 'رقم الهاتف',
        'email' => 'البريد الإلكتروني',
        'cr_number' => 'رقم السجل التجاري',
        'iban' => 'رقم الآيبان',
        'vat_number' => 'رقم التسجيل الضريبي',
        'city' => 'المحافظة',
        'password' => 'كلمة المرور',
        'code' => 'الرمز',
        // Nested, not 'files.cr' => ...: labels and Livewire's upload message look them up
        // as validation.attributes.files.cr, which reads the dot as nesting (BUG-003).
        'files' => [
            'cr' => 'السجل التجاري',
            'id' => 'بطاقة الرقم القومي',
            'iban' => 'شهادة الآيبان',
            'vat' => 'البطاقة الضريبية',
            'extra' => 'الملف الإضافي',
        ],
    ],
];
