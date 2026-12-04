<?php

/*
 * Mock catalog: the 12 products and 5 categories from the approved preview.
 * Same fields the accounting system will provide (docs/05-storefront.md, part 1).
 * Products are listed newest first. Used on local only until section 04.
 */

return [
    'categories' => [
        ['slug' => 'cook', 'name' => 'أدوات الطبخ', 'art' => 'pot'],
        ['slug' => 'serve', 'name' => 'التقديم والسفرة', 'art' => 'plates'],
        ['slug' => 'store', 'name' => 'التخزين والتنظيم', 'art' => 'jar'],
        ['slug' => 'clean', 'name' => 'التنظيف', 'art' => 'spray'],
        ['slug' => 'dev', 'name' => 'أجهزة المطبخ', 'art' => 'kettle'],
    ],

    'products' => [
        ['sku' => 'TF-001', 'name' => 'قدر طبخ بغطاء', 'category' => 'cook', 'art' => 'pot', 'price' => '149.00', 'qty' => 12, 'description' => 'قدر بمقابض جانبية وغطاء محكم للطبخ اليومي.'],
        ['sku' => 'TF-002', 'name' => 'مقلاة غير لاصقة', 'category' => 'cook', 'art' => 'pan', 'price' => '89.00', 'qty' => 20, 'description' => 'مقلاة بمقبض طويل وسطح سهل التنظيف.'],
        ['sku' => 'TF-003', 'name' => 'غلاية كهربائية', 'category' => 'dev', 'art' => 'kettle', 'price' => '129.00', 'qty' => 5, 'description' => 'غلاية بمقبض مريح ومؤشر لمستوى الماء.'],
        ['sku' => 'TF-004', 'name' => 'طقم ملاعق طبخ', 'category' => 'cook', 'art' => 'utensils', 'price' => '69.00', 'qty' => 25, 'description' => 'ملعقة وملعقة تقليب وشوكة مع حامل.'],
        ['sku' => 'TF-005', 'name' => 'لوح تقطيع', 'category' => 'cook', 'art' => 'board', 'price' => '49.00', 'qty' => 18, 'description' => 'لوح متين بمقبض للتعليق.'],
        ['sku' => 'TF-006', 'name' => 'كوب سيراميك', 'category' => 'serve', 'art' => 'mug', 'price' => '29.00', 'qty' => 40, 'description' => 'كوب بمقبض مريح للمشروبات الساخنة.'],
        ['sku' => 'TF-007', 'name' => 'طقم صحون', 'category' => 'serve', 'art' => 'plates', 'price' => '119.00', 'qty' => 9, 'description' => 'صحون تقديم بحافة ملونة.'],
        ['sku' => 'TF-008', 'name' => 'سلة تنظيم', 'category' => 'store', 'art' => 'basket', 'price' => '59.00', 'qty' => 0, 'description' => 'سلة بمقبض لترتيب الأغراض.'],
        ['sku' => 'TF-009', 'name' => 'برطمان حفظ', 'category' => 'store', 'art' => 'jar', 'price' => '35.00', 'qty' => 30, 'description' => 'برطمان بغطاء محكم للبقوليات والتوابل.'],
        ['sku' => 'TF-010', 'name' => 'دلو تنظيف', 'category' => 'clean', 'art' => 'bucket', 'price' => '39.00', 'qty' => 0, 'description' => 'دلو بمقبض قوي لأعمال التنظيف.'],
        ['sku' => 'TF-011', 'name' => 'بخاخ متعدد الاستخدام', 'category' => 'clean', 'art' => 'spray', 'price' => '19.00', 'qty' => 50, 'description' => 'بخاخ خفيف بزناد سهل الضغط.'],
        ['sku' => 'TF-012', 'name' => 'خلاط كهربائي', 'category' => 'dev', 'art' => 'blender', 'price' => '189.00', 'qty' => 7, 'description' => 'خلاط بوعاء كبير وقاعدة ثابتة.'],
    ],
];
