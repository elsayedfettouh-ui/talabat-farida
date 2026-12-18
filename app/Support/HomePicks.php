<?php

namespace App\Support;

use App\Catalog\Catalog;
use App\Catalog\Product;
use App\Models\Setting;
use InvalidArgumentException;

/**
 * The products the super admin picks for the home page, in order (docs/15-pre-launch.md, parts 37 and 38):
 * the banner's products (up to five, D-485) and the featured product (one, D-491). Until a pick is saved,
 * each keeps the SKU in resources/mock/home.php, as before.
 */
final class HomePicks
{
    /** Where each pick is kept and how many products it takes. */
    public const KINDS = [
        'hero' => ['key' => 'home_hero', 'max' => 5],
        'featured' => ['key' => 'home_featured', 'max' => 1],
    ];

    /** Seconds each banner product stays before the next one (D-486). */
    public const SECONDS = 6;

    public static function max(string $kind): int
    {
        return self::kind($kind)['max'];
    }

    /** @return list<int>|null The picked product ids, or null when the super admin never picked any. */
    public static function ids(string $kind): ?array
    {
        $value = Setting::read(self::kind($kind)['key']);
        if ($value === null) {
            return null;
        }
        $ids = json_decode($value, true);

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)) : [];
    }

    /** @param  list<int>  $ids */
    public static function save(string $kind, array $ids): void
    {
        Setting::write(self::kind($kind)['key'], json_encode(array_values(array_map('intval', $ids))));
    }

    /**
     * The picked products the store shows, in order. A product the store no longer shows is skipped.
     *
     * @return list<Product>
     */
    public static function products(string $kind, Catalog $catalog, string $fallbackSku): array
    {
        $ids = self::ids($kind);
        $products = $ids === null
            ? [$catalog->find($fallbackSku)]
            : array_map(fn (int $id) => $catalog->findById($id), $ids);

        return array_values(array_filter($products));
    }

    /** The SKU in resources/mock/home.php that each pick falls back to. */
    public static function fallbackSku(string $kind): string
    {
        $home = require resource_path('mock/home.php');

        return $kind === 'featured' ? $home['featured']['sku'] : $home['hero'];
    }

    private static function kind(string $kind): array
    {
        return self::KINDS[$kind] ?? throw new InvalidArgumentException("Unknown home pick: {$kind}");
    }
}
