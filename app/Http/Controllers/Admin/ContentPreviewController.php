<?php

namespace App\Http\Controllers\Admin;

use App\Catalog\Catalog;
use App\Content\Content;
use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\SpecialRequestController;
use App\Orders\CancelTerms;
use App\Orders\QuoteMessage;
use App\Orders\SpecialRequests;
use App\Support\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Shows a store page with the draft from /admin/content, for the super admin only, without saving it
 * (docs/15-pre-launch.md, part 13.3, D-338). The page carries a "not saved yet" bar.
 */
class ContentPreviewController extends Controller
{
    public function __invoke(string $key): View|RedirectResponse
    {
        abort_unless(isset(Content::PAGES[$key]), 404);
        $draft = session('content.preview.'.$key);
        if (! is_array($draft)) {
            return redirect()->route('admin.content.edit', $key);
        }
        Content::preview($key, $draft);
        if (Content::isEnglish($key)) {
            app()->setLocale(Language::ENGLISH);
        }

        return match ($page = Content::page($key)) {
            'home', 'footer', 'whatsapp', 'ticker' => app(HomeController::class)(app(Catalog::class)),
            'merchant_terms' => view('panel.merchant.terms'),
            QuoteMessage::PAGE => view('panel.admin.quote-preview', ['message' => SpecialRequests::message(QuoteMessage::sample())]),
            CancelTerms::PAGE => app(SpecialRequestController::class)->create(request()),
            default => app(InfoController::class)($page),
        };
    }
}
