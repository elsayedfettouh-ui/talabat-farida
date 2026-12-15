<?php

namespace App\Http\Controllers;

use App\Catalog\SearchText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $query = Str::limit(trim(self::text($request->query('q'))), 100, '');
        // Nothing left to search for after the clean-up, like "و" alone (docs/15-pre-launch.md, part 14.2).
        if (SearchText::words($query) === []) {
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

    /**
     * The search text as valid UTF-8, without the broken bytes; anything that is not a string
     * (like ?q[]=x) is no search. Broken bytes used to end in a 500 (BUG-011, docs/10-testing.md).
     */
    private static function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        $substitute = mb_substitute_character();
        mb_substitute_character('none');
        $value = mb_scrub($value, 'UTF-8');
        mb_substitute_character($substitute);

        return $value;
    }
}
