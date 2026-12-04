<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/** The five static pages (D-015, D-025). Wording is a draft until Q-19. */
class InfoController extends Controller
{
    public const PAGES = ['about', 'contact', 'returns', 'shipping', 'privacy'];

    public function __invoke(string $page): View
    {
        return view('pages.info.'.$page, [
            'page' => $page,
            'title' => __('store.info.pages.'.$page),
            'description' => __('store.info.descriptions.'.$page),
        ]);
    }
}
