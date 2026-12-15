<?php

namespace App\Console\Commands;

use App\Enums\ReviewStatus;
use App\Models\ProductImage;
use App\Models\ProductRevision;
use App\Support\ProductImages;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gives photos uploaded before part 15 their two WebP copies (docs/15-pre-launch.md, part 15.6; D-352):
 * the original moves to the private disk, the row and any edit still waiting for review point at
 * the large copy, then the old public file is deleted. Photos converted before part 16 get their JPG
 * copy for link previews (part 16.4, D-356). Photos that already have every copy are skipped, so it
 * can run more than once.
 */
class ProductImagesCommand extends Command
{
    protected $signature = 'products:images';

    protected $description = 'Make the two WebP copies of product photos uploaded before part 15';

    private int $done = 0;

    private int $skipped = 0;

    private int $failed = 0;

    public function handle(): int
    {
        $this->done = $this->skipped = $this->failed = 0;

        ProductImage::query()->where('path', 'like', 'products/%')->orderBy('id')->each(function (ProductImage $image) {
            if (ProductImages::processed($image->path)) {
                $this->shareCopy($image->path, 'الصف '.$image->id);

                return;
            }
            $old = $image->path;
            $new = $this->convert($old, $image->product_id, 'الصف '.$image->id);
            if ($new === null) {
                return;
            }

            DB::transaction(function () use ($image, $old, $new) {
                $image->forceFill(['path' => $new])->save();
                $this->pending($image->product_id, fn (array $i) => ($i['id'] ?? null) === $image->id && $i['path'] === $old, $new);
            });
            Storage::disk('public')->delete($old);
        });

        // Photos added in an edit that still waits for review are not rows yet.
        ProductRevision::query()->where('status', ReviewStatus::Pending)->orderBy('id')->each(function (ProductRevision $revision) {
            foreach ($revision->data['images'] ?? [] as $i) {
                $old = $i['path'] ?? '';
                if (isset($i['id']) || ! str_starts_with($old, 'products/')) {
                    continue;
                }
                if (ProductImages::processed($old)) {
                    $this->shareCopy($old, 'تعديل '.$revision->id);

                    continue;
                }
                $new = $this->convert($old, $revision->product_id, 'تعديل '.$revision->id);
                if ($new === null) {
                    continue;
                }
                $this->pending($revision->product_id, fn (array $image) => empty($image['id']) && $image['path'] === $old, $new);
                Storage::disk('public')->delete($old);
            }
        });

        $this->info("حُوّلت: {$this->done}، وتُركت لأنها محوّلة: {$this->skipped}، وفشلت: {$this->failed}.");

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    /** Make the missing JPG copy of a converted photo; one that has it is skipped. */
    private function shareCopy(string $path, string $label): void
    {
        if (Storage::disk('public')->exists((string) ProductImages::share($path))) {
            $this->skipped++;

            return;
        }
        try {
            $made = ProductImages::addShareCopy($path);
        } catch (Throwable) {
            $made = false;
        }
        if ($made) {
            $this->done++;
        } else {
            $this->failed++;
            $this->warn("{$label}: الملف {$path} غير موجود أو تالف.");
        }
    }

    /** The large copy's path, or null when the file is missing or cannot be read. */
    private function convert(string $path, int $productId, string $label): ?string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $this->failed++;
            $this->warn("{$label}: الملف {$path} غير موجود.");

            return null;
        }
        try {
            $new = ProductImages::store($disk->path($path), pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg', $productId);
        } catch (Throwable) {
            $this->failed++;
            $this->warn("{$label}: الملف {$path} تالف أو كبير جداً.");

            return null;
        }
        $this->done++;

        return $new;
    }

    /** Point the matching image of every edit of this product that waits for review at the new path. */
    private function pending(int $productId, callable $matches, string $new): void
    {
        ProductRevision::query()->where('product_id', $productId)->where('status', ReviewStatus::Pending)->each(function (ProductRevision $revision) use ($matches, $new) {
            $data = $revision->data;
            $changed = false;
            foreach ($data['images'] ?? [] as $n => $image) {
                if ($matches($image)) {
                    $data['images'][$n]['path'] = $new;
                    $changed = true;
                }
            }
            if ($changed) {
                $revision->forceFill(['data' => $data])->save();
            }
        });
    }
}
