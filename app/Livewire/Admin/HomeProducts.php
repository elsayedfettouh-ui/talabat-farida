<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Catalog\Catalog;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Product;
use App\Support\HomePicks;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Picks home page products in /admin/content/home, each card with its own save (docs/15-pre-launch.md,
 * parts 37 and 38): the banner's products in order ('hero', up to five, D-484 and D-485) and the
 * featured product ('featured', one, D-491).
 */
class HomeProducts extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    #[Locked]
    public string $kind = 'hero';

    /** @var list<int> */
    public array $ids = [];

    public string $q = '';

    public function mount(string $kind = 'hero'): void
    {
        abort_unless(isset(HomePicks::KINDS[$kind]), 404);
        $this->kind = $kind;
        $this->ids = HomePicks::ids($kind) ?? $this->fallbackIds();
    }

    public function add(int $id): void
    {
        if (count($this->ids) < $this->max() && ! in_array($id, $this->ids, true) && Product::query()->visible()->whereKey($id)->exists()) {
            $this->ids[] = $id;
            $this->q = '';
        }
    }

    public function remove(int $i): void
    {
        unset($this->ids[$i]);
        $this->ids = array_values($this->ids);
    }

    /** Moves a product up (-1) or down (+1). */
    public function move(int $i, int $by): void
    {
        $to = $i + ($by < 0 ? -1 : 1);
        if (isset($this->ids[$i], $this->ids[$to])) {
            [$this->ids[$i], $this->ids[$to]] = [$this->ids[$to], $this->ids[$i]];
        }
    }

    public function save(): void
    {
        $this->ids = array_values(array_unique(array_map('intval', $this->ids)));
        if ($this->ids === []) {
            $this->addError('ids', __("admin.{$this->kind}.empty"));

            return;
        }
        if (count($this->ids) > $this->max()) {
            $this->addError('ids', __('admin.hero.too_many', ['n' => $this->max()]));

            return;
        }

        $before = HomePicks::ids($this->kind) ?? $this->fallbackIds();
        if ($before === $this->ids) {
            $this->dispatch('toast', message: __('admin.saved'));

            return;
        }

        DB::transaction(function () use ($before) {
            HomePicks::save($this->kind, $this->ids);
            Audit::record("content.{$this->kind}", 'content', [__("admin.{$this->kind}.title") => [$this->names($before), $this->names($this->ids)]]);
        });

        $this->resetErrorBag();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function render(): View
    {
        $picked = Product::withTrashed()->with(['images', 'variants', 'category'])->whereIn('id', $this->ids)->get()->keyBy('id');
        $shown = Product::query()->visible()->whereIn('id', $this->ids)->pluck('id')->all();
        $catalog = app(Catalog::class);

        $results = [];
        $term = trim($this->q);
        if ($term !== '' && count($this->ids) < $this->max()) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $results = Product::query()->visible()->with(['images', 'category'])
                ->whereNotIn('id', $this->ids)
                ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like)))
                ->orderBy('name')->limit(8)->get()
                ->map(fn (Product $p) => ['product' => $p, 'price' => $catalog->findById($p->id)?->price])
                ->filter(fn ($row) => $row['price'] !== null)
                ->values()->all();
        }

        return view('livewire.admin.home-products', [
            'rows' => array_map(fn (int $id) => [
                'id' => $id,
                'product' => $picked[$id] ?? null,
                'price' => in_array($id, $shown, true) ? $catalog->findById($id)?->price : null,
                'shown' => in_array($id, $shown, true),
            ], $this->ids),
            'results' => $results,
            'max' => $this->max(),
        ]);
    }

    private function max(): int
    {
        return HomePicks::max($this->kind);
    }

    /** The product behind the SKU in resources/mock/home.php, so the card opens on what the store shows. */
    private function fallbackIds(): array
    {
        $id = app(Catalog::class)->find(HomePicks::fallbackSku($this->kind))?->id;

        return $id ? [$id] : [];
    }

    /** @param  list<int>  $ids */
    private function names(array $ids): string
    {
        $names = Product::withTrashed()->whereIn('id', $ids)->pluck('name', 'id');

        return implode('، ', array_map(fn ($id) => $names[$id] ?? '#'.$id, $ids));
    }
}
