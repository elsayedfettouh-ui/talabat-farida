<?php

namespace Tests\Feature;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** backup:check, run by deploy/backup-check.sh (docs/11-deployment.md, part 12.5, D-519). */
class CheckBackupTest extends TestCase
{
    use RefreshDatabase;

    private const DUMP = "CREATE TABLE `orders` (`id` int);\nINSERT INTO `orders` VALUES (1);\nCREATE TABLE `products` (`id` int);\n-- Dump completed on 2026-12-25  1:00:01\n";

    protected function setUp(): void
    {
        parent::setUp();
        config(['backup.backup.destination.disks' => ['local-backups', 'backups']]);
        Storage::fake('local-backups');
        Storage::fake('backups');
    }

    /** @param array<string, string> $files */
    private function backup(string $disk, CarbonInterface $at, array $files = ['private/backup-db/database.sql' => self::DUMP]): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('public/products/1.webp', 'photo');
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        Storage::disk($disk)->put('talabat-farida/'.$at->format('Y-m-d-H-i-s').'.zip', file_get_contents($path));
        unlink($path);
    }

    public function test_a_good_backup_in_both_places(): void
    {
        $this->travelTo('2026-12-25 06:15:00');
        $this->backup('local-backups', now()->setTime(1, 0));
        $this->backup('backups', now()->subDay()->setTime(1, 0));
        $this->backup('backups', now()->setTime(1, 0));

        $this->artisan('backup:check')
            ->expectsOutputToContain('2026-12-25 09:15 (Riyadh time)')
            ->expectsOutputToContain('Server')
            ->expectsOutputToContain('Cloudflare R2')
            ->expectsOutputToContain('2026-12-25 04:00 (5 hours ago)')
            ->expectsOutputToContain('2 kept')
            ->expectsOutputToContain('complete, 2 tables')
            ->expectsOutputToContain('=== BACKUP OK ===')
            ->assertExitCode(0);
        $this->assertSame([], glob(storage_path('app/check-*')), 'the temporary copy is gone');
    }

    public function test_an_old_backup_is_a_problem(): void
    {
        $this->backup('local-backups', now()->subHours(3));
        $this->backup('backups', now()->subHours(50));
        $this->artisan('backup:check')
            ->expectsOutputToContain('2 days ago')
            ->expectsOutputToContain('the last backup is more than a day old')
            ->expectsOutputToContain('=== BACKUP PROBLEM ===')
            ->assertExitCode(1);
    }

    public function test_a_missing_backup_is_a_problem(): void
    {
        $this->backup('local-backups', now()->subHours(3));
        $this->artisan('backup:check')
            ->expectsOutputToContain('no backup here')
            ->expectsOutputToContain('=== BACKUP PROBLEM ===')
            ->assertExitCode(1);
    }

    public function test_a_backup_without_a_whole_database_is_a_problem(): void
    {
        config(['backup.backup.destination.disks' => ['backups']]);
        $this->backup('backups', now()->subHours(4), []);
        $this->artisan('backup:check')->expectsOutputToContain('the database is not in the backup')->assertExitCode(1);

        $this->backup('backups', now()->subHours(3), ['private/backup-db/database.sql' => "CREATE TABLE `orders` (`id` int);\nINSERT"]);
        $this->artisan('backup:check')->expectsOutputToContain('is not complete')->assertExitCode(1);

        Storage::disk('backups')->put('talabat-farida/'.now()->subHour()->format('Y-m-d-H-i-s').'.zip', 'not a zip');
        $this->artisan('backup:check')->expectsOutputToContain('does not open')->assertExitCode(1);
        $this->assertSame([], glob(storage_path('app/check-*')));
    }
}
