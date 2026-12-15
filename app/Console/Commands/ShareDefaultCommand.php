<?php

namespace App\Console\Commands;

use App\Support\ShareImage;
use Illuminate\Console\Command;

/**
 * Makes public/brand/share.jpg, the store picture for shared links, from the logo
 * (docs/15-pre-launch.md, part 16.5; D-357). Run once; the file is kept in Git.
 */
class ShareDefaultCommand extends Command
{
    protected $signature = 'share:default';

    protected $description = 'Make public/brand/share.jpg from the logo';

    public function handle(): int
    {
        file_put_contents(public_path(ShareImage::DEFAULT), ShareImage::makeDefault(public_path('brand/logo.png')));
        $this->info('تم إنشاء public/'.ShareImage::DEFAULT);

        return self::SUCCESS;
    }
}
