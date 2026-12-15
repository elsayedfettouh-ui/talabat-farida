<?php

/*
 * Home page picks: banners and the featured product.
 * Store content, not accounting data. Mock until the admin panel (section 08) manages it.
 */

return [
    // The product on the hero plate, with its price tag (D-302).
    'hero' => 'TF-001',

    // Its title and line are edited from /admin/content (docs/15-pre-launch.md, part 13).
    'featured' => [
        'sku' => 'TF-003',
    ],

    'new_count' => 8,
    'essentials' => 'cook',
];
