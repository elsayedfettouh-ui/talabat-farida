<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Links the licensed Wikimedia stand-in photos to local products while the store
 * is being redesigned, or removes them again (D-301, docs/17-redesign.md part 8.3).
 * Local only. The photos and their manifest live in design-samples/ on the public
 * disk, which is outside Git; credits are in docs/17-photo-credits.md.
 */
class DesignPhotos extends Command
{
    public const DIR = 'design-samples';

    protected $signature = 'design:photos {--remove : Remove the stand-in photos and their image rows}';

    protected $description = 'Link the Wikimedia stand-in photos to local products, or remove them (local only)';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('هذا الأمر يشتغل على local بس.');

            return self::FAILURE;
        }

        return $this->option('remove') ? $this->remove() : $this->link();
    }

    private function link(): int
    {
        $disk = Storage::disk('public');
        $manifest = self::DIR.'/manifest.json';
        if (! $disk->exists($manifest)) {
            $this->error("الملف {$manifest} غير موجود.");

            return self::FAILURE;
        }

        $linked = 0;
        foreach ((array) json_decode($disk->get($manifest), true) as $entry) {
            $path = self::DIR.'/'.basename((string) ($entry['file'] ?? ''));
            $productId = (int) ($entry['product'] ?? 0);
            if (! $disk->exists($path) || ! DB::table('products')->where('id', $productId)->exists()) {
                $this->warn("تخطيت المنتج {$productId}: الصورة أو المنتج غير موجود.");

                continue;
            }
            if (ProductImage::where('product_id', $productId)->where('path', $path)->exists()) {
                continue;
            }

            DB::transaction(function () use ($productId, $path) {
                ProductImage::where('product_id', $productId)->increment('position');
                ProductImage::forceCreate(['product_id' => $productId, 'path' => $path, 'position' => 0]);
            });
            $linked++;
        }

        $this->info("انربطت {$linked} صورة.");

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $rows = ProductImage::where('path', 'like', self::DIR.'/%')->get();

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $row->delete();
                ProductImage::where('product_id', $row->product_id)->where('position', '>', $row->position)->decrement('position');
            }
        });
        Storage::disk('public')->deleteDirectory(self::DIR);

        $this->info("انشالت {$rows->count()} صورة.");

        return self::SUCCESS;
    }
}
