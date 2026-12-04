<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $query = Str::limit(trim((string) $request->query('q', '')), 100, '');
        if ($query === '') {
            return redirect()->route('home');
        }

        $title = __('store.listing.search', ['q' => $query]);

        return view('pages.listing', [
            'title' => $title,
            'description' => null,
            'category' => null,
            'query' => $query,
            'noindex' => true,
        ]);
    }
}
