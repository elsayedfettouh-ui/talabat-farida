<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Content\Content;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\ContentVersion;
use App\Orders\QuoteMessage;
use App\Support\Language;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Edits one store text in fixed parts: named fields, intro paragraphs, and sections with a title,
 * paragraphs, points and a link (docs/15-pre-launch.md, part 13.3, D-333 to D-339).
 * Every save is a new version; a restore copies an old one into a new version.
 */
class ContentEdit extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    /** Fields a page may leave empty. The rest would leave a hole in the store. */
    public const OPTIONAL = ['shipping.after_table', 'shipping.note', 'contact.note', 'whatsapp.general', 'whatsapp.product',
        'ticker.line_1', 'ticker.line_2', 'ticker.line_3', 'ticker.line_4', 'ticker.line_5'];

    /** Pages that may be saved with no text at all: that is how the moving bar is hidden (part 47). */
    public const MAY_BE_EMPTY = ['ticker'];

    /** Fields that keep their line breaks. In the rest a text is one line. */
    public const LINES = ['special_quote.message'];

    public string $key = '';

    /** @var array<string, string> */
    public array $fields = [];

    /** @var list<string> */
    public array $intro = [];

    /** @var list<array{title: string, text: list<string>, list: list<string>, link: string}> */
    public array $sections = [];

    /** The version the form opened on: a save on top of a newer one is refused. */
    public int $loaded = 0;

    public function mount(string $key): void
    {
        abort_unless(isset(Content::PAGES[$key]), 404);
        $this->key = $key;
        $this->load();
    }

    public function addIntro(): void
    {
        if (count($this->intro) < Content::MAX_ITEMS) {
            $this->intro[] = '';
        }
    }

    public function removeIntro(int $i): void
    {
        unset($this->intro[$i]);
        $this->intro = array_values($this->intro);
    }

    public function addSection(): void
    {
        if ($this->page()['sections'] && count($this->sections) < Content::MAX_ITEMS) {
            $this->sections[] = ['title' => '', 'text' => [''], 'list' => [], 'link' => ''];
        }
    }

    public function removeSection(int $s): void
    {
        unset($this->sections[$s]);
        $this->sections = array_values($this->sections);
    }

    /** Moves a section up (-1) or down (+1). */
    public function moveSection(int $s, int $by): void
    {
        $to = $s + ($by < 0 ? -1 : 1);
        if (isset($this->sections[$s], $this->sections[$to])) {
            [$this->sections[$s], $this->sections[$to]] = [$this->sections[$to], $this->sections[$s]];
        }
    }

    /** Adds a paragraph ('text') or a point ('list') to a section. */
    public function addLine(int $s, string $part): void
    {
        if (isset($this->sections[$s]) && in_array($part, ['text', 'list'], true) && count($this->sections[$s][$part]) < Content::MAX_ITEMS) {
            $this->sections[$s][$part][] = '';
        }
    }

    public function removeLine(int $s, string $part, int $i): void
    {
        if (isset($this->sections[$s][$part][$i]) && in_array($part, ['text', 'list'], true)) {
            unset($this->sections[$s][$part][$i]);
            $this->sections[$s][$part] = array_values($this->sections[$s][$part]);
        }
    }

    /** Keeps the draft for the preview tab and returns its address; nothing reaches the store (D-338). */
    public function preview(): ?string
    {
        $body = $this->checked();
        if ($body === null) {
            return null;
        }

        return $this->previewUrl($body);
    }

    /** Opens an old version in the preview tab. */
    public function view(int $version): ?string
    {
        $row = $this->version($version);

        return $row ? $this->previewUrl($row->body) : null;
    }

    public function save(): void
    {
        $body = $this->checked();
        if ($body === null) {
            return;
        }
        if (Content::version($this->key) !== $this->loaded) {
            $this->addError('stale', __('admin.content.stale'));

            return;
        }

        DB::transaction(function () use ($body) {
            $from = Content::version($this->key);
            $row = Content::save($this->key, $body, Auth::guard('admin')->id());
            Audit::record('content.updated', 'content', [$this->name() => [$from, $row->version]]);
        });

        $this->load();
        $this->dispatch('form-saved');
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function restore(int $version): void
    {
        $old = $this->version($version);
        if (! $old) {
            return;
        }

        DB::transaction(function () use ($old) {
            $from = Content::version($this->key);
            $row = Content::save($this->key, $old->body, Auth::guard('admin')->id(), $old->version);
            Audit::record('content.restored', 'content', [$this->name() => [$from, $row->version]], __('admin.content.restored_from', ['n' => $old->version]));
        });

        $this->resetErrorBag();
        $this->load();
        $this->dispatch('form-saved');
        $this->dispatch('toast', message: __('admin.content.restored'));
    }

    public function render(): View
    {
        return view('livewire.admin.content-edit', [
            'page' => $this->page(),
            'name' => $this->name(),
            'english' => Content::isEnglish($this->key),
            'versions' => ContentVersion::query()->with('admin:id,name')->where('key', $this->key)->orderByDesc('version')->limit(50)->get(),
            'links' => array_keys(Content::LINKS),
            // What each place in the price message becomes, on a made-up request.
            'places' => $this->key === QuoteMessage::PAGE ? Language::in(Language::ARABIC, fn () => QuoteMessage::values(QuoteMessage::sample())) : [],
        ]);
    }

    private function load(): void
    {
        $body = Content::get($this->key);
        $this->fields = $body['fields'];
        $this->intro = $body['intro'];
        $this->sections = array_map(fn ($s) => ['title' => $s['title'], 'text' => $s['text'], 'list' => $s['list'], 'link' => (string) $s['link']], $body['sections']);
        $this->loaded = Content::version($this->key);
    }

    /** The form trimmed, checked and without empty parts; null when something is wrong. */
    private function checked(): ?array
    {
        $trim = fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : '';
        $fields = array_intersect_key($this->fields, $this->page()['fields']) + array_fill_keys(array_keys($this->page()['fields']), '');
        foreach ($fields as $field => $value) {
            // Line by line, and never more than one empty line together.
            $this->fields[$field] = in_array(Content::page($this->key).'.'.$field, self::LINES, true) && is_string($value)
                ? trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", array_map($trim, preg_split('/\R/u', $value))))) : $trim($value);
        }
        $this->fields = array_intersect_key($this->fields, $fields);
        $this->intro = array_map($trim, $this->intro);
        foreach ($this->sections as $s => $section) {
            $this->sections[$s] = [
                'title' => $trim($section['title'] ?? ''),
                'text' => array_map($trim, array_values((array) ($section['text'] ?? []))),
                'list' => array_map($trim, array_values((array) ($section['list'] ?? []))),
                'link' => (string) ($section['link'] ?? ''),
            ];
        }

        $this->validate($this->rules(), [], $this->attributes());

        $keep = fn (array $lines) => array_values(array_filter($lines, fn ($v) => $v !== ''));
        $sections = [];
        foreach ($this->sections as $section) {
            $section = ['title' => $section['title'], 'text' => $keep($section['text']), 'list' => $keep($section['list']), 'link' => $section['link'] ?: null];
            if ($section['title'] !== '' || $section['text'] || $section['list']) {
                $sections[] = $section;
            }
        }
        $body = ['fields' => $this->fields, 'intro' => $keep($this->intro), 'sections' => $sections];

        if (! in_array(Content::page($this->key), self::MAY_BE_EMPTY, true) && ! array_filter($body['fields']) && ! $body['intro'] && ! $sections) {
            $this->addError('body', __('admin.content.empty'));

            return null;
        }

        return $body;
    }

    private function rules(): array
    {
        $rules = [];
        foreach ($this->page()['fields'] as $field => $max) {
            $rules['fields.'.$field] = [in_array(Content::page($this->key).'.'.$field, self::OPTIONAL, true) ? 'nullable' : 'required', 'string', 'max:'.$max];
        }
        // A place missing from the price message would reach the buyer without a number (part 58.12, D-561).
        if ($this->key === QuoteMessage::PAGE) {
            $rules['fields.'.QuoteMessage::FIELD][] = function (string $attribute, mixed $value, Closure $fail): void {
                $problem = QuoteMessage::problem((string) $value);
                if ($problem !== null) {
                    $fail($problem);
                }
            };
        }
        $rules['intro'] = ['array', 'max:'.Content::MAX_ITEMS];
        $rules['intro.*'] = ['nullable', 'string', 'max:'.Content::TEXT_MAX];
        $rules['sections'] = ['array', 'max:'.Content::MAX_ITEMS];
        $rules['sections.*.title'] = ['nullable', 'string', 'max:'.Content::TITLE_MAX];
        $rules['sections.*.text'] = ['array', 'max:'.Content::MAX_ITEMS];
        $rules['sections.*.text.*'] = ['nullable', 'string', 'max:'.Content::TEXT_MAX];
        $rules['sections.*.list'] = ['array', 'max:'.Content::MAX_ITEMS];
        $rules['sections.*.list.*'] = ['nullable', 'string', 'max:'.Content::TEXT_MAX];
        $rules['sections.*.link'] = ['nullable', Rule::in(array_keys(Content::LINKS))];

        return $rules;
    }

    private function attributes(): array
    {
        $names = [];
        foreach (array_keys($this->page()['fields']) as $field) {
            $names['fields.'.$field] = __('admin.content.fields.'.$field);
        }

        return $names + [
            'intro' => __('admin.content.intro'),
            'intro.*' => __('admin.content.paragraph'),
            'sections' => __('admin.content.sections'),
            'sections.*.title' => __('admin.content.section_title'),
            'sections.*.text' => __('admin.content.paragraphs'),
            'sections.*.text.*' => __('admin.content.paragraph'),
            'sections.*.list' => __('admin.content.points'),
            'sections.*.list.*' => __('admin.content.point'),
            'sections.*.link' => __('admin.content.link'),
        ];
    }

    private function previewUrl(array $body): string
    {
        session()->put('content.preview.'.$this->key, $body);

        return route('admin.content.preview', $this->key);
    }

    private function version(int $version): ?ContentVersion
    {
        return ContentVersion::query()->where('key', $this->key)->where('version', $version)->first();
    }

    private function page(): array
    {
        return Content::PAGES[$this->key];
    }

    private function name(): string
    {
        return Content::title($this->key);
    }
}
