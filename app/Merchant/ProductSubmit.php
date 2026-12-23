<?php

namespace App\Merchant;

use App\Admin\ProductData;
use App\Admin\ProductReview;
use App\Admin\StaleState;
use App\Enums\AdminPermission;
use App\Enums\ProductStatus;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Notifications\Inbox;
use App\Support\ProductImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A merchant's own products (docs/13-merchant.md, parts 3.3 and 3.4, D-114, D-115).
 * New products and edits wait for the super admin; an approved product stays on
 * sale as it is until its edit is approved (D-057).
 */
final class ProductSubmit
{
    public const CREATED = 'created';

    public const UPDATED = 'updated';

    public const RESENT = 'resent';

    public const REVISION = 'revision';

    public const UNCHANGED = 'unchanged';

    /**
     * @param  array  $data  ProductData shape; 'images' is replaced by $images.
     * @param  list<array{id: ?int, path: ?string, file: ?UploadedFile}>  $images  In display order.
     * @return array{0: Product, 1: string} The product and what happened (one of the constants).
     *
     * @throws StaleState When the product is not the merchant's or its status does not allow this.
     */
    public static function save(MerchantUser $user, ?Product $product, array $data, array $images): array
    {
        $stored = [];
        $fresh = false;
        try {
            [$product, $result, $unused] = DB::transaction(function () use ($user, $product, $data, $images, &$stored, &$fresh) {
                if ($product === null) {
                    $product = new Product;
                    $product->merchant()->associate($user->merchant_id);
                    $product->forceFill(['status' => ProductStatus::Pending]);
                    $product->fill(array_intersect_key($data, array_flip(['name', 'description', 'category_id', 'weight', 'length', 'width', 'height', 'has_variants'])))->save();
                    $data['images'] = self::storeImages($product, $images, $stored);
                    ProductData::apply($product, $data);

                    return [$product, self::CREATED, []];
                }

                $product = self::lock($user, $product);

                if ($product->status === ProductStatus::Approved) {
                    return self::revision($user, $product, $data, $images, $stored, $fresh);
                }
                if (! in_array($product->status, [ProductStatus::Pending, ProductStatus::Rejected], true)) {
                    throw new StaleState(__('merchant.products.stale'));
                }

                $resent = $product->status === ProductStatus::Rejected;
                $data['images'] = self::storeImages($product, $images, $stored);
                $removed = ProductData::apply($product, $data);
                if ($resent) {
                    $product->forceFill(['status' => ProductStatus::Pending, 'rejection_reason' => null])->save();
                }

                return [$product, $resent ? self::RESENT : self::UPDATED, $removed];
            });
        } catch (Throwable $e) {
            if ($stored) {
                ProductImages::delete($stored);
            }
            throw $e;
        }

        ProductReview::deleteFiles($unused);

        // The admins hear of a new or resent product and of a new edit; changing one that
        // still waits sends nothing new (docs/15-pre-launch.md, part 9.2).
        $inbox = app(Inbox::class);
        if (in_array($result, [self::CREATED, self::RESENT], true)) {
            $inbox->admins('notifications.admin.new_product', ['name' => $product->name], route('admin.products.show', $product->id, absolute: false), AdminPermission::Review);
        } elseif ($result === self::REVISION && $fresh) {
            $inbox->admins('notifications.admin.new_revision', ['name' => $product->name], route('admin.products.revision', $product->id, absolute: false), AdminPermission::Review);
        }

        return [$product, $result];
    }

    /** Take back the edit that waits for review; the approved version stays (D-114). */
    public static function withdraw(MerchantUser $user, Product $product): void
    {
        $unused = DB::transaction(function () use ($user, $product) {
            $product = self::lock($user, $product);
            $revision = $product->pendingRevision()->lockForUpdate()->first() ?? throw new StaleState(__('merchant.products.stale'));
            $revision->delete();

            return self::newImages($revision->data);
        });

        ProductReview::deleteFiles($unused);
    }

    /** Soft delete: gone from the store at once, old orders keep pointing at it (D-065, D-115). */
    public static function delete(MerchantUser $user, Product $product): void
    {
        $unused = DB::transaction(function () use ($user, $product) {
            $product = self::lock($user, $product);
            $unused = [];
            foreach ($product->pendingRevision()->lockForUpdate()->get() as $revision) {
                $unused = [...$unused, ...self::newImages($revision->data)];
                $revision->delete();
            }
            $product->delete();

            return $unused;
        });

        ProductReview::deleteFiles($unused);
    }

    /** An edit of an approved product: one waiting row per product, replaced by the next edit. */
    /** $fresh is set when no edit was waiting before this one. */
    private static function revision(MerchantUser $user, Product $product, array $data, array $images, array &$stored, bool &$fresh): array
    {
        $hasFiles = collect($images)->contains(fn ($i) => isset($i['file']));
        $data['images'] = array_map(fn ($i) => ['id' => $i['id'], 'path' => $i['path']], array_filter($images, fn ($i) => ! isset($i['file'])));
        if (! $hasFiles && ! ProductData::diff(ProductData::from($product), $data)) {
            return [$product, self::UNCHANGED, []];
        }

        $data['images'] = self::storeImages($product, $images, $stored);
        $revision = $product->pendingRevision()->lockForUpdate()->first();
        $unused = [];
        if ($revision) {
            $kept = array_column($data['images'], 'path');
            $unused = array_values(array_diff(self::newImages($revision->data), $kept));
        } else {
            $revision = new ProductRevision;
            $revision->product()->associate($product);
            $fresh = true;
        }
        $revision->data = $data;
        $revision->merchant_user_id = $user->id;
        $revision->save();

        return [$product, self::REVISION, $unused];
    }

    private static function lock(MerchantUser $user, Product $product): Product
    {
        return Product::query()->whereKey($product->id)->where('merchant_id', $user->merchant_id)->lockForUpdate()->first()
            ?? throw new StaleState(__('merchant.products.stale'));
    }

    /** New uploads become two copies under products/{id}/ (part 15); kept images keep their id and path. */
    private static function storeImages(Product $product, array $images, array &$stored): array
    {
        return array_values(array_map(function (array $image) use ($product, &$stored) {
            if (isset($image['file'])) {
                $stored[] = $path = ProductImages::storeUpload($image['file'], $product->id);

                return ['id' => null, 'path' => $path];
            }

            return ['id' => $image['id'], 'path' => $image['path']];
        }, $images));
    }

    /** Images uploaded for an edit only (not yet product rows). */
    private static function newImages(array $data): array
    {
        return collect($data['images'] ?? [])->whereNull('id')->pluck('path')->all();
    }
}
