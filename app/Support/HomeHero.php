<?php

namespace App\Support;

use App\Catalog\Catalog;
use App\Catalog\Product;
use App\Models\Setting;

/**
 * The products on the home banner, in order (docs/15-pre-launch.md, part 37, D-484 to D-490).
 * The super admin picks them in /admin/content/home; until then the banner uses the SKU in
 * resources/mock/home.php, as before.
 */
final class HomeHero
{
    public const KEY = 'home_hero';

    /** At most five products take turns on the banner (D-485). */
    public const MAX = 5;

    /** Seconds each product stays before the next one (D-486). */
    public const SECONDS = 6;

    /** @return list<int>|null The picked product ids, or null when the super admin never picked any. */
    public static function ids(): ?array
    {
        $value = Setting::read(self::KEY);
        if ($value === null) {
            return null;
        }
        $ids = json_decode($value, true);

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)) : [];
    }

    /** @param  list<int>  $ids */
    public static function save(array $ids): void
    {
        Setting::write(self::KEY, json_encode(array_values(array_map('intval', $ids))));
    }

    /**
     * The banner's products the store shows, in order. A product the store no longer shows is skipped.
     *
     * @return list<Product>
     */
    public static function products(Catalog $catalog, string $fallbackSku): array
    {
        $ids = self::ids();
        $products = $ids === null
            ? [$catalog->find($fallbackSku)]
            : array_map(fn (int $id) => $catalog->findById($id), $ids);

        return array_values(array_filter($products));
    }
}
