<?php

namespace App\Livewire;

use App\Catalog\Catalog;
use App\Catalog\Filters;
use App\Catalog\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Product listing with filters and sorting, used by the category page,
 * all products and search (docs/05-storefront.md, part 4).
 */
class CatalogListing extends Component
{
    #[Locked]
    public string $title = '';

    /** Category slug, or null for all products / search. */
    #[Locked]
    public ?string $category = null;

    /** Search text, or null when not searching. */
    #[Locked]
    public ?string $query = null;

    /** @var list<string> */
    #[Url(as: 'cat', except: [])]
    public array $cats = [];

    /** Highest price in whole units; null means no limit. */
    #[Url(except: null)]
    public ?int $max = null;

    #[Url(except: false)]
    public bool $available = false;

    /** Empty means the page's default sort: "best" on search, "new" elsewhere (D-345). */
    #[Url(except: '')]
    public string $sort = '';

    public function resetFilters(): void
    {
        $this->reset('cats', 'max', 'available', 'sort');
    }

    public function render(Catalog $catalog): View
    {
        $this->sanitize($catalog);

        $filters = new Filters(
            categories: $this->category ? [$this->category] : $this->cats,
            maxPriceMinor: $this->max === null ? null : $this->max * 100,
            inStockOnly: $this->available,
            sort: $this->sort ?: $this->sorts()[0],
        );

        $products = $this->query !== null
            ? $catalog->search($this->query, $filters)
            : $catalog->products($filters);

        [$low, $high] = $this->priceRange($catalog);

        return view('livewire.catalog-listing', [
            'products' => $products,
            'categories' => $catalog->categories(),
            'showCategories' => $this->category === null,
            'sorts' => $this->sorts(),
            'low' => $low,
            'high' => $high,
            'currentMax' => $this->max ?? $high,
        ]);
    }

    /** Drop values that came from a tampered URL. */
    private function sanitize(Catalog $catalog): void
    {
        $known = array_map(fn ($c) => $c->slug, $catalog->categories());
        $this->cats = array_values(array_intersect(array_map('strval', $this->cats), $known));
        // The default sort is kept empty, so the link stays /search?q=... without sort.
        if (! in_array($this->sort, $this->sorts(), true) || $this->sort === $this->sorts()[0]) {
            $this->sort = '';
        }
        if ($this->max !== null && $this->max < 0) {
            $this->max = null;
        }
    }

    /**
     * The sorts this page offers, its default first: "best" shows on search only (D-345).
     *
     * @return list<string>
     */
    private function sorts(): array
    {
        return $this->query !== null ? Filters::SORTS : array_values(array_diff(Filters::SORTS, ['best']));
    }

    /**
     * Slider bounds in whole units, rounded to 5, from all product prices.
     *
     * @return array{int, int}
     */
    private function priceRange(Catalog $catalog): array
    {
        $prices = array_map(fn (Product $p) => $p->priceMinor(), $catalog->products());
        if (! $prices) {
            return [0, 0];
        }

        return [intdiv(min($prices), 500) * 5, (int) ceil(max($prices) / 500) * 5];
    }
}
