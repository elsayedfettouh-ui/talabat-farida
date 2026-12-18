<?php

namespace App\Support;

use App\Catalog\Catalog;
use App\Catalog\Product;
use App\Models\Category;
use App\Models\Setting;
use InvalidArgumentException;

/**
 * What the super admin picks for the home page (docs/15-pre-launch.md, parts 37 to 40): the banner's
 * products in order (up to five, D-485), the featured product (one, D-491), the essentials category
 * (D-493) and how many "new" products show (D-494). Until a pick is saved, each keeps what
 * resources/mock/home.php names, as before.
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
        $home = self::home();

        return $kind === 'featured' ? $home['featured']['sku'] : $home['hero'];
    }

    /** Where the essentials category is kept: its id, so renaming the category or its link changes nothing (part 39). */
    public const ESSENTIALS_KEY = 'home_essentials';

    /** The picked essentials category id, or null when the super admin never picked one. */
    public static function essentialsId(): ?int
    {
        $value = Setting::read(self::ESSENTIALS_KEY);

        return $value === null ? null : (int) $value;
    }

    public static function saveEssentials(int $id): void
    {
        Setting::write(self::ESSENTIALS_KEY, (string) $id);
    }

    /** The essentials category's slug, or null when the picked one was deleted (the section then hides). */
    public static function essentialsSlug(): ?string
    {
        $id = self::essentialsId();

        return $id === null ? self::home()['essentials'] : Category::query()->whereKey($id)->value('slug');
    }

    /** Where the number of "new" products is kept, and the numbers the super admin may pick (part 40, D-494). */
    public const NEW_COUNT_KEY = 'home_new_count';

    public const NEW_COUNTS = [4, 8, 12, 16];

    /** The picked number of "new" products, or null when the super admin never picked one. */
    public static function newCountPicked(): ?int
    {
        $value = Setting::read(self::NEW_COUNT_KEY);

        return $value === null ? null : (int) $value;
    }

    /** The number of "new" products the store shows: the pick, else the number in the file. */
    public static function newCount(): int
    {
        $picked = self::newCountPicked();

        return in_array($picked, self::NEW_COUNTS, true) ? $picked : (int) self::home()['new_count'];
    }

    public static function saveNewCount(int $count): void
    {
        Setting::write(self::NEW_COUNT_KEY, (string) $count);
    }

    private static function home(): array
    {
        return require resource_path('mock/home.php');
    }

    private static function kind(string $kind): array
    {
        return self::KINDS[$kind] ?? throw new InvalidArgumentException("Unknown home pick: {$kind}");
    }
}
