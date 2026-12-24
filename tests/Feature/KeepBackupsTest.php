<?php

namespace Tests\Feature;

use App\Backups\KeepBackups;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Config\Config;
use Tests\TestCase;

/** Which backups stay on the server and outside it (docs/09-security.md, part 5, D-518). */
class KeepBackupsTest extends TestCase
{
    /** One backup a day for 16 days on both disks, the newest from today. */
    private function disks(string ...$names): void
    {
        $this->freezeSecond(); // the names below are worked out twice
        config(['backup.backup.destination.disks' => $names]);
        $this->app->forgetInstance(Config::class);
        foreach ($names as $name) {
            $disk = Storage::fake($name);
            foreach (range(0, 15) as $days) {
                $disk->put('talabat-farida/'.now()->subDays($days)->subHour()->format('Y-m-d-H-i-s').'.zip', 'zip');
            }
        }
    }

    /** @return list<string> */
    private function left(Filesystem $disk): array
    {
        return array_map('basename', $disk->allFiles('talabat-farida'));
    }

    public function test_the_strategy_is_the_one_in_use_and_the_server_is_the_default_place(): void
    {
        $this->assertSame(KeepBackups::class, config('backup.cleanup.strategy'));
        $this->assertSame(['local-backups'], config('backup.backup.destination.disks'));
        $this->assertSame(['local-backups'], config('backup.monitor_backups.0.disks'));
    }

    public function test_the_server_alone_keeps_14_days(): void
    {
        $this->disks('local-backups');
        $this->artisan('backup:clean')->assertExitCode(0);
        $this->assertCount(14, $this->left(Storage::disk('local-backups')));
    }

    public function test_with_a_copy_outside_the_server_keeps_the_newest_one_only(): void
    {
        $this->disks('local-backups', 'backups');
        $newest = now()->subHour()->format('Y-m-d-H-i-s').'.zip';
        $this->artisan('backup:clean')->assertExitCode(0);
        $this->assertSame([$newest], $this->left(Storage::disk('local-backups')));
        $outside = $this->left(Storage::disk('backups'));
        $this->assertCount(14, $outside);
        $this->assertContains($newest, $outside);

        // Running it again deletes nothing more.
        $this->artisan('backup:clean')->assertExitCode(0);
        $this->assertSame([$newest], $this->left(Storage::disk('local-backups')));
    }
}
