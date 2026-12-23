<?php

namespace App\Imports;

use App\Admin\OwnerStore;
use App\Admin\ProductData;
use App\Admin\ProductEditor;
use App\Livewire\Admin\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The owner's products (docs/15-pre-launch.md, part 11.3, D-261 to D-264, D-270). One row per
 * variant; rows with the same "ref" are one product. A product whose SKUs are all new becomes a
 * draft without images; one whose SKU is already a variant of an owner product updates that
 * product: its fields are replaced, its variants are added to or updated, and the ones left out
 * of the sheet stay as they are.
 */
final class ProductSheet extends Sheet
{
    public const MAX_PRODUCTS = 100;

    public const MAX_OPTIONS = 2;

    /** Product fields read from a product's first row; its other rows leave them empty or the same. */
    private const PRODUCT_KEYS = ['name', 'description', 'category', 'weight', 'length', 'width', 'height', 'option1', 'option2'];

    /** @var list<array{product: ?Product, data: array}> */
    private array $plan = [];

    /** SKUs on file for owner products, in capitals => product id; their quantity column is not read (D-282). */
    private array $owned = [];

    /** @var list<Product> */
    public array $drafts = [];

    public function type(): string
    {
        return 'products';
    }

    public function keys(): array
    {
        return ['ref', 'name', 'description', 'category', 'weight', 'length', 'width', 'height', 'option1', 'value1', 'option2', 'value2', 'sku', 'price', 'compare_at_price', 'qty'];
    }

    public function lists(): array
    {
        return ['category' => Category::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->unique()->values()->all()];
    }

    public function current(): array
    {
        $rows = [];
        $products = Product::query()->where('merchant_id', OwnerStore::get()->id)
            ->with(['category' => fn ($q) => $q->withTrashed(), 'options.values', 'variants.optionValue1', 'variants.optionValue2'])
            ->orderBy('id')->get();
        foreach ($products as $product) {
            $options = $product->options->sortBy('position')->pluck('name')->values();
            foreach ($product->variants->sortBy('id')->values() as $i => $v) {
                $rows[] = [
                    'ref' => (string) $product->id,
                    'name' => $i === 0 ? $product->name : '',
                    'description' => $i === 0 ? $product->description : '',
                    'category' => $i === 0 ? (string) $product->category?->name : '',
                    'weight' => $i === 0 ? self::weight($product->weight) : '',
                    'length' => $i === 0 ? (string) $product->length : '',
                    'width' => $i === 0 ? (string) $product->width : '',
                    'height' => $i === 0 ? (string) $product->height : '',
                    'option1' => (string) ($options[0] ?? ''),
                    'value1' => (string) $v->optionValue1?->value,
                    'option2' => (string) ($options[1] ?? ''),
                    'value2' => (string) $v->optionValue2?->value,
                    'sku' => $v->sku,
                    'price' => Money::fromStored($v->price),
                    'compare_at_price' => $v->compare_at_price === null ? '' : Money::fromStored($v->compare_at_price),
                    'qty' => (string) $v->qty,
                ];
            }
        }

        return $rows;
    }

    public function check(array $rows): array
    {
        $this->errors = $this->plan = [];
        $rows = self::fillSkus($rows);

        $groups = [];
        foreach ($rows as $r => $row) {
            if ($row['ref'] === '') {
                $this->fail($r, 'ref', __('import.errors.required'));

                continue;
            }
            $groups[$row['ref']][$r] = $row;
        }
        if (count($groups) > self::MAX_PRODUCTS) {
            $this->fail(null, 'ref', __('import.errors.products', ['max' => self::MAX_PRODUCTS]));

            return $this->errors;
        }

        $owned = $this->owned = $this->checkSkus($rows);
        $categories = Category::query()->get()->groupBy('name');
        $targets = [];

        foreach ($groups as $ref => $group) {
            $first = array_key_first($group);
            $head = $group[$first];
            foreach (array_slice($group, 1, null, true) as $r => $row) {
                foreach (self::PRODUCT_KEYS as $key) {
                    if ($row[$key] !== '' && $row[$key] !== $head[$key]) {
                        $this->fail($r, $key, __('import.errors.same', ['row' => $first]));
                    }
                }
            }

            $fields = $this->productFields($first, $head, $categories);
            $options = $this->optionNames($first, $head);
            $variants = [];
            foreach ($group as $r => $row) {
                $variants[$r] = $this->variant($r, $row, $options);
            }

            // Which product the group updates, by its SKUs (D-262).
            $ids = array_unique(array_filter(array_map(fn ($row) => $owned[strtoupper($row['sku'])] ?? null, $group)));
            $product = null;
            if (count($ids) > 1) {
                $this->fail($first, 'sku', __('import.errors.two_products'));
            } elseif ($ids) {
                $id = reset($ids);
                if (isset($targets[$id])) {
                    $this->fail($first, 'ref', __('import.errors.product_twice', ['ref' => $targets[$id]]));
                }
                $targets[$id] = $ref;
                $product = Product::query()->findOrFail($id);
            }

            // A new product needs its weight; one on file from before may stay without (D-510).
            if ($fields !== null && $fields['weight'] === null && (! $product || $product->weight !== null)) {
                $this->fail($first, 'weight', __('import.errors.required'));
                $fields = null;
            }
            if ($fields === null || $options === null || in_array(null, $variants, true)) {
                continue;
            }
            $data = $product ? $this->merge($product, $fields, $options, $variants, $first) : $this->fresh($fields, $options, $variants);
            if ($data !== null) {
                $this->plan[] = ['product' => $product, 'data' => $data];
            }
        }

        return $this->errors;
    }

    public function save(): array
    {
        $counts = ['created' => 0, 'updated' => 0, 'same' => 0];
        $this->drafts = [];
        foreach ($this->plan as ['product' => $product, 'data' => $data]) {
            if ($product) {
                $before = ProductData::from($product);
                if (! ProductData::diff($before, $data + ['images' => $before['images']])) {
                    $counts['same']++;

                    continue;
                }
                ProductEditor::importStore($product, $data);
                $counts['updated']++;
            } else {
                $this->drafts[] = ProductEditor::importStore(null, $data);
                $counts['created']++;
            }
        }

        return $counts;
    }

    /**
     * An empty SKU gets the next automatic one, like the form (D-067, D-273), after every SKU
     * typed in the sheet so none of those is taken twice. Such a row is always a new variant.
     */
    private static function fillSkus(array $rows): array
    {
        $taken = [];
        foreach ($rows as $row) {
            if (($sku = self::number($row['sku'])) !== '') {
                $taken[] = $sku;
            }
        }
        foreach ($rows as $r => $row) {
            if (self::number($row['sku']) === '') {
                $taken[] = $rows[$r]['sku'] = ProductData::nextSku($taken);
            }
        }

        return $rows;
    }

    /**
     * SKUs that are variants of an owner product, keyed in capitals; other errors are listed.
     *
     * @return array<string, int>
     */
    private function checkSkus(array $rows): array
    {
        $skus = [];
        foreach ($rows as $r => $row) {
            $sku = self::number($row['sku']);
            if (! preg_match('/^[A-Za-z0-9-]{1,50}$/', $sku)) {
                $this->fail($r, 'sku', __('import.errors.sku'));
            } elseif (isset($skus[strtoupper($sku)])) {
                $this->fail($r, 'sku', __('import.errors.twice', ['row' => $skus[strtoupper($sku)]]));
            } else {
                $skus[strtoupper($sku)] = $r;
            }
        }
        if (! $skus) {
            return [];
        }

        $owner = OwnerStore::get()->id;
        $owned = [];
        $variants = ProductVariant::withTrashed()->whereIn(DB::raw('UPPER(sku)'), array_keys($skus))
            ->with(['product' => fn ($q) => $q->withTrashed()])->get();
        foreach ($variants as $v) {
            $key = strtoupper($v->sku);
            if ($v->product->merchant_id !== $owner) {
                $this->fail($skus[$key], 'sku', __('import.errors.sku_merchant'));
            } elseif ($v->trashed() || $v->product->trashed()) {
                $this->fail($skus[$key], 'sku', __('admin.product.errors.sku_taken'));
            } else {
                $owned[$key] = $v->product_id;
            }
        }
        // SKUs in edits that wait for review are taken too (docs/13-merchant.md, part 3.4).
        foreach (array_map('strtoupper', ProductData::revisionSkus()) as $waiting) {
            if (isset($skus[$waiting])) {
                $this->fail($skus[$waiting], 'sku', __('admin.product.errors.sku_taken'));
            }
        }

        return $owned;
    }

    /** @return array{name: string, description: string, category_id: int, weight: ?string, length: ?int, width: ?int, height: ?int}|null */
    private function productFields(int $r, array $row, Collection $categories): ?array
    {
        $ok = true;
        foreach (['name' => 200, 'description' => 5000] as $key => $max) {
            if ($row[$key] === '') {
                $this->fail($r, $key, __('import.errors.required'));
                $ok = false;
            } elseif (self::length($row[$key]) > $max) {
                $this->fail($r, $key, __('import.errors.max', ['max' => $max]));
                $ok = false;
            }
        }
        $found = $categories->get($row['category']);
        if ($row['category'] === '') {
            $this->fail($r, 'category', __('import.errors.required'));
            $ok = false;
        } elseif (! $found) {
            $this->fail($r, 'category', __('import.pick'));
            $ok = false;
        } elseif ($found->count() > 1) {
            $this->fail($r, 'category', __('import.errors.category_twice'));
            $ok = false;
        }
        $weight = self::number($row['weight']);
        if ($weight !== '' && (! preg_match('/^\d{1,5}(\.\d{1,3})?$/', $weight) || Amount::milli($weight) === 0)) {
            $this->fail($r, 'weight', __('import.errors.weight'));
            $ok = false;
        }
        // The parcel's size, all three sides or none (docs/14-egypt.md, part 5.1, D-510).
        $sides = array_map(fn (string $side) => self::number($row[$side]), ['length' => 'length', 'width' => 'width', 'height' => 'height']);
        foreach ($sides as $side => $value) {
            if ($value === '' && implode('', $sides) !== '') {
                $this->fail($r, $side, __('import.errors.size_all'));
                $ok = false;
            } elseif ($value !== '' && (! preg_match('/^\d{1,3}$/', $value) || (int) $value < 1 || (int) $value > ProductForm::MAX_SIDE)) {
                $this->fail($r, $side, __('import.errors.size', ['max' => ProductForm::MAX_SIDE]));
                $ok = false;
            }
        }

        return $ok ? [
            'name' => $row['name'],
            'description' => $row['description'],
            'category_id' => $found->first()->id,
            'weight' => $weight === '' ? null : Money::toStored($weight),
        ] + array_map(fn (string $value) => $value === '' ? null : (int) $value, $sides) : null;
    }

    /** @return list<string>|null */
    private function optionNames(int $r, array $row): ?array
    {
        $ok = true;
        foreach (['option1', 'option2'] as $key) {
            if (self::length($row[$key]) > 50) {
                $this->fail($r, $key, __('import.errors.max', ['max' => 50]));
                $ok = false;
            }
        }
        if ($row['option2'] !== '' && $row['option1'] === '') {
            $this->fail($r, 'option2', __('import.errors.option2'));
            $ok = false;
        } elseif ($row['option2'] !== '' && $row['option2'] === $row['option1']) {
            $this->fail($r, 'option2', __('import.errors.option_same'));
            $ok = false;
        }

        return $ok ? array_values(array_filter([$row['option1'], $row['option2']], fn ($o) => $o !== '')) : null;
    }

    /** @return array{sku: string, values: list<string>, price: string, compare_at_price: ?string, qty: int}|null */
    private function variant(int $r, array $row, ?array $options): ?array
    {
        $ok = true;
        $values = [];
        foreach ([1, 2] as $n) {
            $value = $row['value'.$n];
            $named = $options !== null && isset($options[$n - 1]);
            if ($named && $value === '') {
                $this->fail($r, 'value'.$n, __('import.errors.value'));
                $ok = false;
            } elseif ($options !== null && ! $named && $value !== '') {
                $this->fail($r, 'value'.$n, __('import.errors.no_option'));
                $ok = false;
            } elseif (self::length($value) > 100) {
                $this->fail($r, 'value'.$n, __('import.errors.max', ['max' => 100]));
                $ok = false;
            } elseif ($named) {
                $values[] = $value;
            }
        }

        $money = '/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/';
        $price = self::number($row['price']);
        $compare = self::number($row['compare_at_price']);
        $qty = self::number($row['qty']);
        if ($price === '') {
            $this->fail($r, 'price', __('import.errors.required'));
            $ok = false;
        } elseif (! preg_match($money, $price) || preg_match('/^0+(\.0*)?$/', $price)) {
            $this->fail($r, 'price', __('import.errors.price', ['n' => Currency::decimals()]));
            $ok = false;
        }
        if ($compare !== '' && ! preg_match($money, $compare)) {
            $this->fail($r, 'compare_at_price', __('import.errors.amount', ['n' => Currency::decimals()]));
            $ok = false;
        } elseif ($compare !== '' && $ok && Money::toMinor($compare) <= Money::toMinor($price)) {
            $this->fail($r, 'compare_at_price', __('admin.product.errors.compare_at'));
            $ok = false;
        }
        $sku = self::number($row['sku']);
        // A variant on file changes its quantity only through its item card, so the column is not read (D-282).
        $known = isset($this->owned[strtoupper($sku)]);
        if ($known) {
            $qty = '0';
        } elseif ($qty === '') {
            $this->fail($r, 'qty', __('import.errors.required'));
            $ok = false;
        } elseif (! preg_match('/^\d{1,7}$/', $qty) || (int) $qty > 1000000) {
            $this->fail($r, 'qty', __('import.errors.qty'));
            $ok = false;
        }
        if (! preg_match('/^[A-Za-z0-9-]{1,50}$/', $sku)) {
            $ok = false; // Already listed by checkSkus().
        }

        return $ok ? [
            'sku' => $sku,
            'values' => $values,
            'price' => Money::toStored($price),
            'compare_at_price' => $compare === '' ? null : Money::toStored($compare),
            'qty' => (int) $qty,
        ] : null;
    }

    /** A new product, a draft without images (D-264). */
    private function fresh(array $fields, array $options, array $variants): ?array
    {
        $optionValues = [];
        foreach ($options as $i => $name) {
            $optionValues[] = ['name' => $name, 'values' => array_values(array_unique(array_map(fn ($v) => $v['values'][$i], $variants)))];
        }
        $rows = [];
        foreach ($variants as $r => $v) {
            $rows[$r] = ['id' => null] + $v;
        }
        if (! $this->uniqueCombos($rows, $options, [])) {
            return null;
        }

        return $fields + ['has_variants' => (bool) $options, 'options' => $optionValues, 'variants' => array_values($rows), 'images' => []];
    }

    /** An owner product updated by SKU; variants not in the sheet stay (D-270). */
    private function merge(Product $product, array $fields, array $options, array $variants, int $first): ?array
    {
        $current = ProductData::from($product);
        $names = array_column($current['options'], 'name');
        if ($names !== $options) {
            $this->fail($first, 'option1', __('import.errors.options_differ', ['names' => $names ? implode('، ', $names) : __('import.errors.no_options')]));

            return null;
        }

        $optionValues = $current['options'];
        foreach ($options as $i => $name) {
            foreach ($variants as $v) {
                if (! in_array($v['values'][$i], $optionValues[$i]['values'], true)) {
                    $optionValues[$i]['values'][] = $v['values'][$i];
                }
            }
        }

        $kept = [];
        foreach ($current['variants'] as $v) {
            $kept[strtoupper($v['sku'])] = $v;
        }
        $rows = [];
        foreach ($variants as $r => $v) {
            $old = $kept[strtoupper($v['sku'])] ?? null;
            unset($kept[strtoupper($v['sku'])]);
            $rows[$r] = ['id' => $old['id'] ?? null] + ($old ? ['sku' => $old['sku']] + $v : $v);
        }
        if (! $this->uniqueCombos($rows, $options, $kept)) {
            return null;
        }

        return $fields + ['has_variants' => (bool) $options, 'options' => $optionValues, 'variants' => array_merge(array_values($kept), array_values($rows))];
    }

    /** Each variant has its own option values; a product without options has one row. */
    private function uniqueCombos(array $rows, array $options, array $kept): bool
    {
        $seen = [];
        foreach ($kept as $v) {
            $seen[implode("\u{1F}", $v['values'])] = null;
        }
        $ok = true;
        foreach ($rows as $r => $v) {
            $combo = implode("\u{1F}", $v['values']);
            if (array_key_exists($combo, $seen)) {
                $this->fail($r, $options ? 'value1' : 'sku', __($options ? 'import.errors.combo_twice' : 'import.errors.one_row'));
                $ok = false;
            }
            $seen[$combo] = $r;
        }

        return $ok;
    }

    /** "1.200" as stored → "1.2". */
    private static function weight(?string $weight): string
    {
        return $weight === null ? '' : rtrim(rtrim($weight, '0'), '.');
    }
}
