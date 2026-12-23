<?php

namespace App\Admin;

use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Models\ProductVariant;
use App\Support\Money;

/**
 * A product as one plain array: the shape kept in product_revisions.data
 * (docs/08-admin.md, part 4). Section 13 writes it; this section reads it.
 *
 * ['name', 'description', 'category_id', 'weight' (stored "1.200" or null), 'length', 'width', 'height' (centimetres or null), 'has_variants',
 *  'options' => [['name' => 'اللون', 'values' => ['أحمر', 'أزرق']]],
 *  'variants' => [['id' => 5|null, 'sku', 'values' => ['أحمر'], 'price' => '139.000', 'compare_at_price' => null, 'qty' => 20]],
 *  'images' => [['id' => 9|null, 'path' => 'products/3/a1b2.webp']]]
 */
final class ProductData
{
    public static function from(Product $product): array
    {
        $product->loadMissing(['options.values', 'variants.optionValue1', 'variants.optionValue2', 'images']);

        return [
            'name' => $product->name,
            'description' => $product->description,
            'category_id' => $product->category_id,
            'weight' => $product->weight,
            'length' => $product->length,
            'width' => $product->width,
            'height' => $product->height,
            'has_variants' => $product->has_variants,
            'options' => $product->options->map(fn ($o) => ['name' => $o->name, 'values' => $o->values->pluck('value')->all()])->all(),
            'variants' => $product->variants->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'values' => array_values(array_filter([$v->optionValue1?->value, $v->optionValue2?->value])),
                'price' => $v->price,
                'compare_at_price' => $v->compare_at_price,
                'qty' => $v->qty,
            ])->all(),
            'images' => $product->images->map(fn ($i) => ['id' => $i->id, 'path' => $i->path])->all(),
        ];
    }

    /**
     * Write the data onto the product, in the caller's transaction.
     * Removed variants are soft deleted, so old orders keep them (D-065). The quantity is written only
     * for a new variant, as its opening balance; a kept one changes only through its item card (D-282).
     *
     * @return list<string> Paths of removed images, to delete from the disk after commit.
     */
    public static function apply(Product $product, array $data): array
    {
        $product->fill([
            'name' => $data['name'],
            'description' => $data['description'],
            'category_id' => $data['category_id'],
            'weight' => $data['weight'],
            // Edits saved before the size fields have none (docs/14-egypt.md, part 5.1).
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'has_variants' => $data['has_variants'],
        ])->save();

        // Options are rebuilt; the variants below point at the new values.
        $product->options()->delete();
        $valueIds = [];
        foreach (array_values($data['options']) as $position => $option) {
            $row = $product->options()->create(['name' => $option['name'], 'position' => $position + 1]);
            foreach (array_values($option['values']) as $i => $value) {
                $valueIds[$position][$value] = $row->values()->create(['value' => $value, 'position' => $i])->id;
            }
        }

        $existing = $product->variants()->get()->keyBy('id');
        $kept = [];
        foreach ($data['variants'] as $variant) {
            $attributes = [
                'sku' => $variant['sku'],
                'price' => $variant['price'],
                'compare_at_price' => $variant['compare_at_price'],
                'qty' => $variant['qty'],
                'option_value1_id' => isset($variant['values'][0]) ? $valueIds[0][$variant['values'][0]] : null,
                'option_value2_id' => isset($variant['values'][1]) ? $valueIds[1][$variant['values'][1]] : null,
            ];
            $row = isset($variant['id']) ? $existing->get($variant['id']) : null;
            if ($row) {
                $row->update(array_diff_key($attributes, ['qty' => true]));
            } else {
                $row = $product->variants()->create($attributes);
            }
            $kept[] = $row->id;
        }
        $existing->except($kept)->each->delete();

        $images = $product->images()->get()->keyBy('id');
        $keptImages = [];
        foreach (array_values($data['images']) as $position => $image) {
            $row = isset($image['id']) ? $images->get($image['id']) : null;
            if ($row) {
                $row->update(['position' => $position]);
            } else {
                $row = $product->images()->create(['path' => $image['path'], 'position' => $position]);
            }
            $keptImages[] = $row->id;
        }
        $removed = $images->except($keptImages);
        $removed->each->delete();

        $product->unsetRelations();

        return $removed->pluck('path')->all();
    }

    /**
     * What changed, for the review screen (D-100) and the log. A kept variant's quantity is not compared:
     * it changes only through its item card (D-282).
     *
     * @return list<array{field: string, old: string, new: string}>
     */
    public static function diff(array $old, array $new): array
    {
        $rows = [];
        $add = function (string $field, ?string $before, ?string $after) use (&$rows) {
            if ($before !== $after) {
                $rows[] = ['field' => $field, 'old' => $before ?? '—', 'new' => $after ?? '—'];
            }
        };

        $add(__('admin.product.name'), $old['name'], $new['name']);
        $add(__('admin.product.description'), $old['description'], $new['description']);
        $add(__('admin.product.category'), self::categoryName($old['category_id']), self::categoryName($new['category_id']));
        $add(__('admin.product.weight'), $old['weight'], $new['weight']);
        $add(__('admin.product.size'), self::sizeText($old), self::sizeText($new));
        $add(__('admin.product.options'), self::optionsText($old['options']), self::optionsText($new['options']));
        $add(__('admin.product.images'), self::imagesText($old['images']), self::imagesText($new['images']));

        $before = collect($old['variants'])->keyBy('id');
        foreach ($new['variants'] as $v) {
            $o = isset($v['id']) ? $before->get($v['id']) : null;
            $name = self::variantName($v);
            if (! $o) {
                $add(__('admin.product.variant_added', ['name' => $name]), null, self::variantText($v));

                continue;
            }
            $add(__('admin.product.sku').' ('.$name.')', $o['sku'], $v['sku']);
            $add(__('admin.product.price').' ('.$name.')', self::amount($o['price']), self::amount($v['price']));
            $add(__('admin.product.compare_at').' ('.$name.')', self::amount($o['compare_at_price']), self::amount($v['compare_at_price']));
        }
        $kept = collect($new['variants'])->pluck('id')->filter()->all();
        foreach ($before->except($kept) as $o) {
            $add(__('admin.product.variant_removed', ['name' => self::variantName($o)]), self::variantText($o), null);
        }

        return $rows;
    }

    /** The diff as the log keeps it: label => [old, new]. */
    public static function logChanges(array $diff): array
    {
        $changes = [];
        foreach ($diff as $row) {
            $changes[$row['field']] = [$row['old'], $row['new']];
        }

        return $changes;
    }

    /** Next free automatic SKU, e.g. "TF-0013" (D-067). Deleted variants keep theirs. */
    public static function nextSku(array $taken = []): string
    {
        $numbers = ProductVariant::withTrashed()->where('sku', 'like', 'TF-%')->pluck('sku')->merge($taken)->merge(self::revisionSkus())
            ->map(fn ($sku) => preg_match('/^TF-(\d+)$/', (string) $sku, $m) ? (int) $m[1] : 0);

        return 'TF-'.str_pad((string) ($numbers->max() + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * SKUs held by edits that wait for review, except the given product's own edit
     * (docs/13-merchant.md, part 3.4). They are not variants yet, so the unique index does not see them.
     *
     * @return list<string>
     */
    public static function revisionSkus(?int $exceptProductId = null): array
    {
        return ProductRevision::query()->where('status', ReviewStatus::Pending)
            ->when($exceptProductId, fn ($q) => $q->where('product_id', '!=', $exceptProductId))
            ->whereHas('product')
            ->pluck('data')
            ->flatMap(fn ($data) => array_column($data['variants'] ?? [], 'sku'))
            ->values()->all();
    }

    private static function categoryName(?int $id): ?string
    {
        return $id ? Category::withTrashed()->whereKey($id)->value('name') : null;
    }

    private static function optionsText(array $options): ?string
    {
        return $options ? implode(' | ', array_map(fn ($o) => $o['name'].': '.implode('، ', $o['values']), $options)) : null;
    }

    /** The parcel's size, e.g. "60 × 40 × 40", or null. */
    public static function sizeText(array $data): ?string
    {
        return isset($data['length'], $data['width'], $data['height']) ? $data['length'].' × '.$data['width'].' × '.$data['height'] : null;
    }

    private static function imagesText(array $images): string
    {
        return implode('، ', array_map(fn ($i) => basename($i['path']), $images));
    }

    private static function variantName(array $v): string
    {
        return $v['values'] ? implode(' / ', $v['values']) : $v['sku'];
    }

    private static function variantText(array $v): string
    {
        return $v['sku'].'، '.self::amount($v['price']).'، '.__('admin.product.qty').' '.$v['qty'];
    }

    private static function amount(?string $stored): ?string
    {
        return $stored === null ? null : Money::fromStored($stored);
    }
}
