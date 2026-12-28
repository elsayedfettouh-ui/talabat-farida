<?php

/* The store's error pages in English (docs/15-pre-launch.md, part 54). */
return [
    'home' => 'Home',
    'codes' => [
        401 => ['title' => 'Please sign in', 'text' => 'You need to sign in to open this page.'],
        403 => ['title' => 'Not allowed', 'text' => 'You do not have permission to open this page.'],
        404 => ['title' => 'Page not found', 'text' => 'The link is incorrect, or the page was removed.'],
        419 => ['title' => 'The page has expired', 'text' => 'The page was open for a long time. Refresh it and try again.'],
        429 => ['title' => 'Too many attempts', 'text' => 'Wait a moment and try again.'],
        500 => ['title' => 'Something went wrong on our side', 'text' => 'Try again shortly. If it happens again, contact us.'],
        503 => ['title' => 'We will be back soon', 'text' => 'We are doing maintenance and will be back shortly.'],
    ],
    'other_4xx' => ['title' => 'This page could not be opened', 'text' => 'Check the link and try again.'],
    'other_5xx' => ['title' => 'Something went wrong on our side', 'text' => 'Try again shortly.'],
];
