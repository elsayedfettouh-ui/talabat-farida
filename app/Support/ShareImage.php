<?php

namespace App\Support;

use App\Models\Setting;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The picture a shared link shows on WhatsApp, Facebook, Instagram and TikTok (docs/15-pre-launch.md,
 * part 16): a product's JPG copy, or the store picture for every other page and for products without
 * a real photo. The store picture is public/brand/share.jpg until the super admin uploads another one
 * in the settings (D-357, D-360, D-361).
 */
final class ShareImage
{
    public const KEY = 'share_image';

    public const WIDTH = 1200;

    public const HEIGHT = 630;

    public const DEFAULT = 'brand/share.jpg';

    /** The light ground behind the logo and around an uploaded picture (part 16.5). */
    public const GROUND = [0xF8, 0xFA, 0xFC];

    public const NAVY = [0x0F, 0x17, 0x2A];

    public const GOLD = [0xD4, 0xAF, 0x37];

    /** @return array{url: string, width: int, height: int, type: string} */
    public static function store(): array
    {
        $path = Setting::read(self::KEY);
        $url = $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : asset(self::DEFAULT);

        return ['url' => $url, 'width' => self::WIDTH, 'height' => self::HEIGHT, 'type' => 'image/jpeg'];
    }

    /**
     * The JPG copy of a product's first photo (D-356); the store picture when there is none.
     *
     * @return array{url: string, width: int, height: int, type: string}
     */
    public static function product(?string $path): array
    {
        $share = $path ? ProductImages::share($path) : null;
        $size = $share ? @getimagesize(Storage::disk('public')->path($share)) : false;
        if (! $size) {
            return self::store();
        }

        return ['url' => Storage::disk('public')->url($share), 'width' => $size[0], 'height' => $size[1], 'type' => 'image/jpeg'];
    }

    /**
     * Fit an uploaded picture into 1200×630 on the light ground without cropping, store it as the
     * store picture and delete the one it replaces; returns the new path.
     */
    public static function save(UploadedFile $file): string
    {
        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        try {
            $bytes = ProductImages::jpeg(self::canvas(ProductImages::read((string) $file->getRealPath())));
        } finally {
            ini_set('memory_limit', $memory);
        }

        $path = 'share/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, $bytes);
        $old = Setting::read(self::KEY);
        Setting::write(self::KEY, $path);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $path;
    }

    /** Back to public/brand/share.jpg. */
    public static function reset(): void
    {
        $old = Setting::read(self::KEY);
        Setting::write(self::KEY, null);
        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }

    /** True when the super admin uploaded a picture. */
    public static function custom(): bool
    {
        return (bool) Setting::read(self::KEY);
    }

    /**
     * The default picture: the logo on the light ground over a navy band with a gold line (part 16.5).
     */
    public static function makeDefault(string $logo): string
    {
        $band = 90;
        $image = self::ground();
        $mark = ProductImages::read($logo);
        self::place($image, $mark, 0, 40, self::WIDTH, self::HEIGHT - $band - 80);
        imagefilledrectangle($image, 0, self::HEIGHT - $band, self::WIDTH, self::HEIGHT, imagecolorallocate($image, ...self::NAVY));
        imagefilledrectangle($image, 0, self::HEIGHT - $band, self::WIDTH, self::HEIGHT - $band + 6, imagecolorallocate($image, ...self::GOLD));

        return ProductImages::jpeg($image);
    }

    /** The picture inside 1200×630 on the light ground, centred, never cropped (D-361). */
    private static function canvas(GdImage $picture): GdImage
    {
        $image = self::ground();
        self::place($image, $picture, 0, 0, self::WIDTH, self::HEIGHT);

        return $image;
    }

    private static function ground(): GdImage
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($image, 0, 0, imagecolorallocate($image, ...self::GROUND));

        return $image;
    }

    /** Shrink $picture to fit the box (x, y, w, h), never enlarge it, and centre it there. */
    private static function place(GdImage $image, GdImage $picture, int $x, int $y, int $w, int $h): void
    {
        $scale = min(1, $w / imagesx($picture), $h / imagesy($picture));
        $pw = max(1, (int) round(imagesx($picture) * $scale));
        $ph = max(1, (int) round(imagesy($picture) * $scale));
        imagealphablending($image, true);
        imagecopyresampled($image, $picture, $x + intdiv($w - $pw, 2), $y + intdiv($h - $ph, 2), 0, 0, $pw, $ph, imagesx($picture), imagesy($picture));
    }
}
