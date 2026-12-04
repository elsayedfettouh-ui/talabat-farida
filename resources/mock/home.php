<?php

/*
 * Home page picks: banners and the featured product.
 * Store content, not accounting data. Mock until the admin panel (section 08) manages it.
 */

return [
    'hero_art' => 'pot',

    // [category slug, title, illustration, style: a = gold, b = white]
    'promos' => [
        ['store', 'التخزين والتنظيم', 'jar', 'a'],
        ['clean', 'أدوات التنظيف', 'spray', 'b'],
    ],

    'featured' => [
        'sku' => 'TF-003',
        'title' => 'غلاية كهربائية لكل يوم',
        'text' => 'مقبض مريح ومؤشر واضح لمستوى الماء.',
    ],

    'new_count' => 8,
    'essentials' => 'cook',
];
