<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Http\Middleware\AdminCan;
use App\Imports\BadSheet;
use App\Imports\ProductSheet;
use App\Imports\Sheet;
use App\Imports\Workbook;
use App\Livewire\Admin\Concerns\AdminScreen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The Excel import page (docs/15-pre-launch.md, part 11.1): one card per sheet, to download it
 * with the current data (D-271) and upload it back. A sheet with any error saves nothing (D-266).
 */
class Import extends Component
{
    use AdminScreen;
    use WithFileUploads;

    public const NEEDS = 'store';

    public const MAX_KB = 2048;

    /** Errors shown at most; the rest are counted. */
    public const SHOWN = 200;

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $files = ['products' => null, 'categories' => null, 'shipping' => null];

    /** The card the result below belongs to. */
    #[Locked]
    public ?string $done = null;

    /** @var list<array{row: ?int, column: ?string, message: string}> */
    #[Locked]
    public array $problems = [];

    #[Locked]
    public int $more = 0;

    #[Locked]
    public ?string $summary = null;

    /** @var list<array{name: string, url: string}> New drafts, to add their images. */
    #[Locked]
    public array $drafts = [];

    /**
     * Not named "upload": in the browser $wire.upload() is Livewire's own file upload, so a button
     * calling upload() never reached the server.
     */
    public function importSheet(string $type): void
    {
        abort_unless(in_array($type, Sheet::TYPES, true), 404);
        abort_unless(in_array($type, self::types(), true), 403);
        $this->reset('problems', 'more', 'summary', 'drafts');
        $this->done = $type;
        $key = 'files.'.$type;
        $this->validate([$key => ['required', 'file', 'extensions:xlsx', 'max:'.self::MAX_KB]], [
            $key.'.required' => __('import.file.required'),
            $key.'.extensions' => __('import.file.type'),
            $key.'.max' => __('import.file.size'),
        ]);

        $file = $this->files[$type];
        $sheet = Sheet::for($type);
        try {
            $rows = Workbook::read($file->getRealPath(), $sheet);
        } catch (BadSheet $e) {
            $this->addError($key, $e->getMessage());

            return;
        }

        $problems = $sheet->check($rows);
        if ($problems) {
            $this->problems = array_slice($problems, 0, self::SHOWN);
            $this->more = max(0, count($problems) - self::SHOWN);

            return;
        }

        $name = mb_substr($file->getClientOriginalName(), 0, 200);
        $counts = DB::transaction(function () use ($sheet, $type, $name) {
            $counts = $sheet->save();
            Audit::record('import.'.$type, 'setting', [
                __('import.created') => [null, $counts['created']],
                __('import.updated') => [null, $counts['updated']],
                __('import.same') => [null, $counts['same']],
            ], $name);

            return $counts;
        });

        if ($sheet instanceof ProductSheet) {
            $this->drafts = array_map(fn ($p) => ['name' => $p->name, 'url' => route('admin.store.products.edit', $p)], $sheet->drafts);
        }
        $this->summary = __('import.saved', $counts);
        $this->files[$type] = null;
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** The sheets this account may use: shipping prices need "shop" too (docs/08-admin.md, part 6.1, D-509). @return list<string> */
    public static function types(): array
    {
        return array_values(array_filter(Sheet::TYPES, fn (string $type) => $type !== 'shipping' || AdminCan::may('shop')));
    }

    public function render(): View
    {
        return view('livewire.admin.import', ['types' => self::types()]);
    }
}
