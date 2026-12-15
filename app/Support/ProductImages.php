<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Product photos as two WebP copies on the public disk, the longest side at most 1200 and
 * 600 pixels, and the original kept on the private disk (docs/15-pre-launch.md, part 15;
 * D-348 to D-350). The image row points at the large copy; the small one has the same name
 * with "-600", and the JPG copy for link previews "-1200.jpg" (part 16.4, D-356).
 */
final class ProductImages
{
    public const LARGE = 1200;

    public const SMALL = 600;

    /** Bigger photos need more memory than the server has (part 15.3). */
    public const MAX_PIXELS = 50_000_000;

    public const QUALITY = 80;

    public const JPEG_QUALITY = 82;

    /** WhatsApp wants link preview images under 600 KB (part 16.4). */
    public const JPEG_MAX_BYTES = 550_000;

    public const ORIGINALS = 'product-originals';

    private const PROCESSED = '#^(products/\d+/[A-Za-z0-9]+)-1200\.webp$#';

    public static function storeUpload(UploadedFile $file, int $productId): string
    {
        return self::store((string) $file->getRealPath(), $file->extension() ?: 'jpg', $productId);
    }

    /**
     * Make both copies of the photo at $file and keep the original; returns the large copy's path.
     *
     * @throws ValidationException When the photo cannot be read or is too big to process.
     */
    public static function store(string $file, string $extension, int $productId): string
    {
        $name = Str::random(40);
        $base = 'products/'.$productId.'/'.$name;
        $written = [];

        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        try {
            $image = self::read($file);
            foreach ([self::LARGE, self::SMALL] as $size) {
                Storage::disk('public')->put($written[] = $base.'-'.$size.'.webp', self::webp(self::fit($image, $size)));
            }
            Storage::disk('public')->put($written[] = $base.'-'.self::LARGE.'.jpg', self::jpeg(self::fit($image, self::LARGE)));
            $original = self::ORIGINALS.'/'.$productId.'/'.$name.'.'.strtolower($extension);
            Storage::disk('local')->put($original, (string) file_get_contents($file));
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($written);
            throw $e;
        } finally {
            ini_set('memory_limit', $memory);
        }

        return $base.'-'.self::LARGE.'.webp';
    }

    /** Delete both copies and the original of each photo; older single files and demo paths are handled too. */
    public static function delete(array $paths): void
    {
        foreach ($paths as $path) {
            if (! is_string($path) || ! str_starts_with($path, 'products/')) {
                continue;
            }
            if (preg_match(self::PROCESSED, $path, $m)) {
                Storage::disk('public')->delete([$path, $m[1].'-'.self::SMALL.'.webp', $m[1].'-'.self::LARGE.'.jpg']);
                $name = basename($m[1]);
                $dir = self::ORIGINALS.'/'.basename(dirname($m[1]));
                foreach (Storage::disk('local')->files($dir) as $original) {
                    if (pathinfo($original, PATHINFO_FILENAME) === $name) {
                        Storage::disk('local')->delete($original);
                    }
                }
            } else {
                Storage::disk('public')->delete($path);
            }
        }
    }

    /** True once the row points at a large copy made here. */
    public static function processed(string $path): bool
    {
        return (bool) preg_match(self::PROCESSED, $path);
    }

    /** The small copy's path; a photo without copies (like the local design photos) stays as it is. */
    public static function small(string $path): string
    {
        return preg_match(self::PROCESSED, $path, $m) ? $m[1].'-'.self::SMALL.'.webp' : $path;
    }

    /** The JPG copy for link previews; null for a photo without copies. */
    public static function share(string $path): ?string
    {
        return preg_match(self::PROCESSED, $path, $m) ? $m[1].'-'.self::LARGE.'.jpg' : null;
    }

    /**
     * Make the JPG copy of a photo converted before part 16, from its original when it is kept,
     * else from the large WebP copy. False when there is nothing to make it from.
     */
    public static function addShareCopy(string $path): bool
    {
        $share = self::share($path);
        if ($share === null || ! Storage::disk('public')->exists($path)) {
            return false;
        }
        $name = pathinfo(substr($path, 0, -strlen('-1200.webp')), PATHINFO_FILENAME);
        $source = Storage::disk('public')->path($path);
        foreach (Storage::disk('local')->files(self::ORIGINALS.'/'.basename(dirname($path))) as $original) {
            if (pathinfo($original, PATHINFO_FILENAME) === $name) {
                $source = Storage::disk('local')->path($original);
            }
        }

        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        try {
            Storage::disk('public')->put($share, self::jpeg(self::fit(self::read($source), self::LARGE)));
        } finally {
            ini_set('memory_limit', $memory);
        }

        return true;
    }

    /**
     * Read a photo, turned the right way.
     *
     * @throws ValidationException When it cannot be read or is too big to process.
     */
    public static function read(string $file): GdImage
    {
        $info = @getimagesize($file);
        if (! $info) {
            throw self::invalid('photo_type');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw self::invalid('photo_pixels');
        }

        $image = @imagecreatefromstring((string) file_get_contents($file));
        if (! $image) {
            throw self::invalid('photo_type');
        }
        imagepalettetotruecolor($image);

        return $info[2] === IMAGETYPE_JPEG ? self::orient($image, $file) : $image;
    }

    /** Phone photos taken upright carry their turn in EXIF; apply it so they do not show on their side. */
    private static function orient(GdImage $image, string $file): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (int) (@exif_read_data($file)['Orientation'] ?? 1) : 1;
        $angle = match ($orientation) {
            3 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };
        if ($angle) {
            $image = imagerotate($image, $angle, 0);
        }
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    /** The image with its longest side at most $size; smaller images are never enlarged. */
    public static function fit(GdImage $image, int $size): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $size / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));

        $copy = imagecreatetruecolor($w, $h);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $w, $h, $width, $height);

        return $copy;
    }

    private static function webp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, self::QUALITY);

        return (string) ob_get_clean();
    }

    /** JPG on white, as JPG has no transparency; the quality drops until it is under the WhatsApp limit. */
    public static function jpeg(GdImage $image): string
    {
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        for ($quality = self::JPEG_QUALITY; ; $quality -= 8) {
            ob_start();
            imagejpeg($flat, null, $quality);
            $bytes = (string) ob_get_clean();
            if (strlen($bytes) <= self::JPEG_MAX_BYTES || $quality <= 50) {
                return $bytes;
            }
        }
    }

    private static function invalid(string $key): ValidationException
    {
        return ValidationException::withMessages(['images' => __('admin.product.errors.'.$key)]);
    }
}
