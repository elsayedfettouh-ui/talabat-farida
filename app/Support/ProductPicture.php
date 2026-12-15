<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Product image paths: real uploads on the public disk under products/{id}/ (D-068),
 * or demo paths like "demo/art/pan.svg" that stand for a line drawing (D-079).
 */
final class ProductPicture
{
    public const DEMO_ART = '#^demo/art/([a-z]+)\.svg$#';

    /** Public URL of a real upload; null for a demo drawing. */
    public static function url(?string $path): ?string
    {
        return $path && ! self::art($path) ? Storage::disk('public')->url($path) : null;
    }

    /** Public URL of the small copy (600 px, docs/15-pre-launch.md part 15.4); a photo without copies keeps its URL. */
    public static function smallUrl(?string $path): ?string
    {
        return self::url($path === null ? null : ProductImages::small($path));
    }

    /** Name of the line drawing for a demo path, e.g. "pan"; null for a real upload. */
    public static function art(?string $path): ?string
    {
        return $path && preg_match(self::DEMO_ART, $path, $m) ? $m[1] : null;
    }
}
