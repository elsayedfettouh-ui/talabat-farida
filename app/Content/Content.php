<?php

namespace App\Content;

use App\Models\ContentVersion;
use App\Orders\QuoteMessage;
use App\Support\Language;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The store texts the super admin edits from /admin/content (docs/15-pre-launch.md, part 13, D-329 to D-339).
 * Each page is the last saved version. A preview swaps in a draft for one request, and nothing is saved.
 */
final class Content
{
    /** Longest paragraph, point and section title (part 13.3). */
    public const TEXT_MAX = 2000;

    public const TITLE_MAX = 120;

    /** Most sections in a page, and most paragraphs or points in one part. */
    public const MAX_ITEMS = 30;

    /**
     * Each page: its named fields with their longest length, and whether it has an intro and sections.
     *
     * @var array<string, array{fields: array<string, int>, intro: bool, sections: bool}>
     */
    public const PAGES = self::ARABIC + [
        'about_en' => self::ARABIC['about'],
        'returns_en' => self::ARABIC['returns'],
        'privacy_en' => self::ARABIC['privacy'],
        'shipping_en' => self::ARABIC['shipping'],
        'contact_en' => self::ARABIC['contact'],
        'terms_en' => self::ARABIC['terms'],
        'home_en' => self::ARABIC['home'],
        'footer_en' => self::ARABIC['footer'],
        'whatsapp_en' => self::ARABIC['whatsapp'],
        'special_cancel_en' => self::ARABIC['special_cancel'],
        'ticker_en' => self::ARABIC['ticker'],
    ];

    /** The buyer's pages have an English text of their own, saved and restored like any other (docs/15-pre-launch.md, part 54, D-541). */
    private const ARABIC = [
        'about' => ['fields' => ['description' => 160], 'intro' => true, 'sections' => true],
        'returns' => ['fields' => ['description' => 160], 'intro' => true, 'sections' => true],
        'privacy' => ['fields' => ['description' => 160], 'intro' => true, 'sections' => true],
        'shipping' => ['fields' => ['description' => 160, 'after_table' => self::TEXT_MAX, 'note' => self::TEXT_MAX], 'intro' => true, 'sections' => false],
        'contact' => ['fields' => ['description' => 160, 'hours' => self::TITLE_MAX, 'note' => self::TEXT_MAX], 'intro' => true, 'sections' => false],
        'terms' => ['fields' => ['description' => 160], 'intro' => true, 'sections' => true],
        'merchant_terms' => ['fields' => ['title' => self::TITLE_MAX], 'intro' => false, 'sections' => true],
        'home' => ['fields' => [
            'description' => 160, 'hero_title' => self::TITLE_MAX, 'hero_text' => 300,
            'new' => self::TITLE_MAX, 'essentials' => self::TITLE_MAX,
            'featured_title' => self::TITLE_MAX, 'featured_text' => 300,
            'service_1_title' => 60, 'service_1_text' => 120,
            'service_2_title' => 60, 'service_2_text' => 120,
            'service_3_title' => 60, 'service_3_text' => 120,
            'service_4_title' => 60, 'service_4_text' => 120,
        ], 'intro' => false, 'sections' => false],
        'footer' => ['fields' => ['about' => 300], 'intro' => false, 'sections' => false],
        // The floating WhatsApp button's two messages (docs/15-pre-launch.md, part 28; D-444 to D-446).
        'whatsapp' => ['fields' => ['general' => 300, 'product' => 300], 'intro' => false, 'sections' => false],
        // The WhatsApp message with a special request's price; always in Arabic, so it has no English text (part 58.12; D-561).
        'special_quote' => ['fields' => ['message' => QuoteMessage::MAX], 'intro' => false, 'sections' => false],
        // The cancel terms of special requests; "more" is one term a line (part 58.13; D-562).
        'special_cancel' => ['fields' => ['title' => self::TITLE_MAX, 'free' => 300, 'mid' => 300, 'late' => 300, 'more' => self::TEXT_MAX, 'short' => 300], 'intro' => false, 'sections' => false],
        // The moving bar's lines, under the header of every store page (docs/15-pre-launch.md, part 47; D-531).
        'ticker' => ['fields' => ['line_1' => 160, 'line_2' => 160, 'line_3' => 160, 'line_4' => 160, 'line_5' => 160], 'intro' => false, 'sections' => false],
    ];

    /** The store pages a section may link to (D-339): link => route name. */
    public const LINKS = [
        'contact' => 'info.contact',
        'track' => 'track',
        'returns' => 'info.returns',
        'shipping' => 'info.shipping',
        'privacy' => 'info.privacy',
        'terms' => 'info.terms',
        'about' => 'info.about',
    ];

    /** The text to show for a page: the English one on an English page. */
    public static function localized(string $key): string
    {
        return Language::english() && isset(self::PAGES[$key.'_en']) ? $key.'_en' : $key;
    }

    /** The page a text belongs to: "about" for "about_en". */
    public static function page(string $key): string
    {
        return self::isEnglish($key) ? substr($key, 0, -3) : $key;
    }

    public static function isEnglish(string $key): bool
    {
        return str_ends_with($key, '_en');
    }

    /** Its name in the admin panel. */
    public static function title(string $key): string
    {
        $name = __('admin.content.pages.'.self::page($key));

        return self::isEnglish($key) ? __('admin.content.in_english', ['page' => $name]) : $name;
    }

    /** The page as the store shows it, every part present. */
    public static function get(string $key): array
    {
        $key = self::localized($key);

        return self::drafts()[$key] ?? self::shape($key, self::current($key)['body']);
    }

    public static function field(string $key, string $field): string
    {
        return self::get($key)['fields'][$field] ?? '';
    }

    /** The floating button's message on store pages; an empty field falls back to the first text (part 28.2). */
    public static function whatsappGeneral(): string
    {
        return self::field('whatsapp', 'general') ?: self::defaults()[self::localized('whatsapp')]['fields']['general'];
    }

    /** On a product page: the message, then the product's name, then its link on a line of its own (D-446). */
    public static function whatsappProduct(string $name, string $url): string
    {
        $text = self::field('whatsapp', 'product') ?: self::defaults()[self::localized('whatsapp')]['fields']['product'];

        return $text.' '.$name."\n".$url;
    }

    /** @return list<string> The moving bar's lines that have a text; none hides the bar (part 47). */
    public static function ticker(): array
    {
        return array_values(array_filter(self::get('ticker')['fields'], fn (string $line) => $line !== ''));
    }

    /** The version number in use: what an order or a store agrees to (D-336). The Arabic terms are the ones agreed to. */
    public static function version(string $key): int
    {
        return self::current($key)['version'];
    }

    /** The four points under the home page, also next to the buy button: [[title, text], ...]. */
    public static function services(): array
    {
        $f = self::get('home')['fields'];

        return array_map(fn ($i) => [$f["service_{$i}_title"] ?? '', $f["service_{$i}_text"] ?? ''], [1, 2, 3, 4]);
    }

    /** Saves a new version and shows it at once. A restore keeps the old version it came from (D-335). */
    public static function save(string $key, array $body, ?int $adminId, ?int $restoredFrom = null): ContentVersion
    {
        $row = DB::transaction(function () use ($key, $body, $adminId, $restoredFrom) {
            $last = (int) ContentVersion::query()->where('key', $key)->lockForUpdate()->max('version');
            $row = new ContentVersion(['key' => $key, 'version' => $last + 1, 'body' => self::shape($key, $body), 'restored_from' => $restoredFrom]);
            $row->admin_id = $adminId;
            $row->save();

            return $row;
        });
        Cache::forget(self::cacheKey($key));

        return $row;
    }

    /** Shows a draft instead of the saved text, for the rest of this request (D-338). */
    public static function preview(string $key, array $body): void
    {
        // Kept on this request only, so a draft never outlives the preview page that shows it.
        request()->attributes->set('content.drafts', [$key => self::shape($key, $body)] + self::drafts());
    }

    public static function previewing(): bool
    {
        return self::drafts() !== [];
    }

    /** Every part present and nothing else: fields of this page, lists of strings, known links. */
    public static function shape(string $key, array $body): array
    {
        $page = self::PAGES[$key];
        $defaults = self::defaults()[$key]['fields'] ?? [];
        $strings = fn ($list) => array_values(array_filter(array_map(fn ($v) => is_string($v) ? $v : '', is_array($list) ? $list : []), fn ($v) => $v !== ''));

        $fields = [];
        foreach (array_keys($page['fields']) as $name) {
            $value = $body['fields'][$name] ?? null;
            $fields[$name] = is_string($value) ? $value : ($defaults[$name] ?? '');
        }

        $sections = [];
        foreach ($page['sections'] && is_array($body['sections'] ?? null) ? $body['sections'] : [] as $s) {
            $link = $s['link'] ?? null;
            $sections[] = [
                'title' => is_string($s['title'] ?? null) ? $s['title'] : '',
                'text' => $strings($s['text'] ?? []),
                'list' => $strings($s['list'] ?? []),
                'link' => is_string($link) && isset(self::LINKS[$link]) ? $link : null,
            ];
        }

        return ['fields' => $fields, 'intro' => $page['intro'] ? $strings($body['intro'] ?? []) : [], 'sections' => $sections];
    }

    /** @return array<string, array> The first version of every page (database/content/defaults.php). */
    public static function defaults(): array
    {
        static $defaults;

        return $defaults ??= require database_path('content/defaults.php');
    }

    /** @return array{version: int, body: array} */
    private static function current(string $key): array
    {
        return Cache::rememberForever(self::cacheKey($key), function () use ($key) {
            $row = ContentVersion::query()->where('key', $key)->orderByDesc('version')->first();

            // Before the first migration has run, the defaults stand in as version 1.
            return $row ? ['version' => $row->version, 'body' => $row->body] : ['version' => 1, 'body' => self::defaults()[$key]];
        });
    }

    /** Drafts live in the container, so they end with the request (and with each test). */
    private static function drafts(): array
    {
        return request()->attributes->get('content.drafts', []);
    }

    private static function cacheKey(string $key): string
    {
        return 'content.'.$key;
    }
}
