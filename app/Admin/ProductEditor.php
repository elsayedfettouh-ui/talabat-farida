<?php

namespace App\Admin;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Support\Money;
use App\Support\ProductImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Direct saves from the product form in the admin panel (docs/08-admin.md, parts 2.7 and 2.8):
 * the owner's own products go live at once without commission (D-095), and a super admin edit
 * of a merchant product applies at once and is logged (D-101).
 */
final class ProductEditor
{
    /**
     * @param  array  $data  ProductData shape; 'images' is replaced by $images.
     * @param  list<array{id: ?int, path: ?string, file: ?UploadedFile}>  $images  In display order.
     * @param  ?array{name_en: ?string, description_en: ?string, options_en: ?array<string, string>}  $english
     * @param  ?array{on_request: bool, on_request_days: ?string}  $onRequest  Sold on request when it runs out (part 58.7); null leaves it as it is.
     */
    public static function saveStore(?Product $product, array $data, array $images, ?bool $fromGulf = null, ?string $brand = null, ?array $english = null, ?string $marketPrice = null, ?array $onRequest = null): Product
    {
        return self::save($product, $data, $images, null, fromGulf: $fromGulf, brand: $brand, english: $english, marketPrice: $marketPrice, onRequest: $onRequest);
    }

    /**
     * One owner product from an Excel sheet (docs/15-pre-launch.md, part 11.3): a new one is a draft
     * without images (D-264); an update keeps its images and its status.
     */
    public static function importStore(?Product $product, array $data): Product
    {
        $images = $product ? array_map(fn ($i) => ['id' => $i['id'], 'path' => $i['path']], ProductData::from($product)['images']) : [];

        return self::save($product, $data, $images, null, $product === null);
    }

    public static function saveMerchant(Product $product, array $data, array $images, Commission $commission, ?bool $fromGulf = null, ?string $brand = null, ?array $english = null, ?string $marketPrice = null): Product
    {
        return self::save($product, $data, $images, $commission, fromGulf: $fromGulf, brand: $brand, english: $english, marketPrice: $marketPrice);
    }

    /** Soft delete one of the owner's products; old orders keep pointing at it (D-065). */
    public static function deleteStore(Product $product): void
    {
        DB::transaction(function () use ($product) {
            if (! $product->merchant->is_owner) {
                throw new StaleState;
            }
            $product->delete();
            Audit::record('store_product.delete', $product, [__('admin.product.name') => [$product->name, null]]);
        });
    }

    /**
     * @param  ?bool  $fromGulf  The "وارد الخليج" mark (part 35); null leaves it as it is.
     * @param  ?string  $brand  The brand for search engines (part 45); null leaves it as it is, '' clears it.
     * @param  ?array  $english  The English texts (part 54); null leaves them as they are. Beside ProductData, like the brand:
     *                           a merchant never writes them, so an approved edit does not touch them.
     * @param  ?string  $marketPrice  The market price as stored, "5499.000" (part 56); null leaves it as it is, '' clears it.
     */
    private static function save(?Product $product, array $data, array $images, ?Commission $commission, bool $draft = false, ?bool $fromGulf = null, ?string $brand = null, ?array $english = null, ?string $marketPrice = null, ?array $onRequest = null): Product
    {
        $stored = [];
        try {
            [$product, $removed] = DB::transaction(function () use ($product, $data, $images, $commission, $draft, $fromGulf, $brand, $english, $marketPrice, $onRequest, &$stored) {
                $isNew = $product === null;
                if ($isNew) {
                    $product = new Product;
                    $product->merchant()->associate(OwnerStore::get());
                    $product->forceFill($draft ? ['status' => ProductStatus::Draft] : ['status' => ProductStatus::Approved, 'approved_at' => now()]);
                    $product->fill(array_intersect_key($data, array_flip(['name', 'description', 'category_id', 'weight', 'length', 'width', 'height', 'has_variants'])))->save();
                    $before = null;
                } else {
                    $product = Product::query()->with('merchant')->whereKey($product->id)->lockForUpdate()->firstOrFail();
                    if ($product->merchant->is_owner === ($commission !== null) || ($commission && $product->pendingRevision()->exists())) {
                        throw new StaleState;
                    }
                    $before = ProductData::from($product);
                }

                $data['images'] = array_map(function (array $image) use ($product, &$stored) {
                    if (isset($image['file'])) {
                        $stored[] = $path = ProductImages::storeUpload($image['file'], $product->id);

                        return ['id' => null, 'path' => $path];
                    }

                    return ['id' => $image['id'], 'path' => $image['path']];
                }, $images);

                $removed = ProductData::apply($product, $data);
                $changes = $before ? ProductData::logChanges(ProductData::diff($before, $data)) : [];

                // A draft saved with images from the form shows in the store (part 11.5).
                if (! $isNew && ! $commission && $product->status === ProductStatus::Draft && $data['images']) {
                    $product->forceFill(['status' => ProductStatus::Approved, 'approved_at' => now()])->save();
                    $changes[__('admin.status')] = [__('admin.product_status.draft'), __('admin.product_status.approved')];
                }

                if ($commission) {
                    $old = Commission::text($product->commission_type, $product->commission_value);
                    $new = Commission::text($commission->type, $commission->value);
                    if ($old !== $new) {
                        $changes[__('admin.commission')] = [$old, $new];
                    }
                    $product->forceFill(['commission_type' => $commission->type, 'commission_value' => $commission->value])->save();
                }

                if ($fromGulf !== null && $fromGulf !== $product->from_gulf) {
                    if (! $isNew) {
                        $changes[__('store.gulf')] = [__($product->from_gulf ? 'admin.yes' : 'admin.no'), __($fromGulf ? 'admin.yes' : 'admin.no')];
                    }
                    $product->forceFill(['from_gulf' => $fromGulf])->save();
                }

                if ($onRequest !== null) {
                    if ($onRequest['on_request'] !== (bool) $product->on_request && ! $isNew) {
                        $changes[__('admin.product.on_request')] = [__($product->on_request ? 'admin.yes' : 'admin.no'), __($onRequest['on_request'] ? 'admin.yes' : 'admin.no')];
                    }
                    if ($onRequest['on_request_days'] !== $product->on_request_days && ! $isNew) {
                        $changes[__('admin.product.on_request_days')] = [$product->on_request_days, $onRequest['on_request_days']];
                    }
                    $product->forceFill($onRequest)->save();
                }

                if ($brand !== null && $brand !== (string) $product->brand) {
                    if (! $isNew) {
                        $changes[__('admin.product.brand')] = [$product->brand, $brand === '' ? null : $brand];
                    }
                    $product->forceFill(['brand' => $brand === '' ? null : $brand])->save();
                }

                if ($marketPrice !== null && $marketPrice !== (string) $product->market_price) {
                    if (! $isNew) {
                        $changes[__('admin.product.market_price')] = array_map(
                            fn (?string $v) => $v === null || $v === '' ? null : Money::fromStored($v), [$product->market_price, $marketPrice]);
                    }
                    $product->forceFill(['market_price' => $marketPrice === '' ? null : $marketPrice])->save();
                }

                foreach ($english ?? [] as $field => $value) {
                    if ($value == $product->{$field}) {
                        continue;
                    }
                    if (! $isNew) {
                        $text = fn (array|string|null $v) => is_array($v) ? implode('، ', array_map(fn ($ar, $en) => $ar.' = '.$en, array_keys($v), $v)) : $v;
                        $changes[__('admin.product.'.$field)] = [$text($product->{$field}), $text($value)];
                    }
                    $product->forceFill([$field => $value])->save();
                }

                $action = $commission ? 'product.update' : ($isNew ? 'store_product.create' : 'store_product.update');
                Audit::record($action, $product, $isNew ? [__('admin.product.name') => [null, $product->name]] : $changes);

                return [$product, $removed];
            });
        } catch (Throwable $e) {
            if ($stored) {
                ProductImages::delete($stored);
            }
            throw $e;
        }

        ProductReview::deleteFiles($removed);

        return $product;
    }
}
