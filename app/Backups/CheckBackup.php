<?php

namespace App\Backups;

use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;
use ZipArchive;

/**
 * Was the database backed up? Opens the newest backup in every place and reads the database
 * inside it, so a file that is there but does not open counts as no backup (D-519).
 */
final class CheckBackup
{
    /** The backup runs once a day; one hour more, so the check is right at backup time too. */
    public const MAX_HOURS = 25;

    /** @return array{place: string, ok: bool, lines: list<string>} */
    public function place(string $disk): array
    {
        $lines = [];
        try {
            $destination = BackupDestination::create($disk, config('backup.backup.name'));
            if (! $destination->isReachable()) {
                throw new RuntimeException('cannot connect');
            }
            $newest = $destination->newestBackup() ?? throw new RuntimeException('no backup here');

            $hours = (int) floor($newest->date()->diffInMinutes(now()) / 60);
            $lines[] = 'Last backup: '.$newest->date()->timezone('Asia/Riyadh')->format('Y-m-d H:i').' ('.$this->ago($hours).'), '
                .round($newest->sizeInBytes() / 1024 / 1024, 1).' MB, '.$destination->backups()->count().' kept';
            $lines[] = 'Database:    '.$this->database($newest);
            if ($hours >= self::MAX_HOURS) {
                throw new RuntimeException('the last backup is more than a day old');
            }
        } catch (Throwable $e) {
            $lines[] = 'PROBLEM:     '.($e instanceof RuntimeException && $e::class === RuntimeException::class ? $e->getMessage() : 'cannot read it, '.class_basename($e));

            return ['place' => $this->name($disk), 'ok' => false, 'lines' => $lines];
        }

        return ['place' => $this->name($disk), 'ok' => true, 'lines' => $lines];
    }

    private function name(string $disk): string
    {
        return $disk === KeepBackups::ON_SERVER ? 'Server' : 'Cloudflare R2';
    }

    private function ago(int $hours): string
    {
        return match (true) {
            $hours < 1 => 'less than an hour ago',
            $hours < 48 => $hours.' '.($hours === 1 ? 'hour' : 'hours').' ago',
            default => intdiv($hours, 24).' days ago',
        };
    }

    /** Reads the database out of the zip: it must open, and the dump must have reached its last line. */
    private function database(Backup $backup): string
    {
        $file = tempnam(storage_path('app'), 'check-');
        $zip = new ZipArchive;
        $open = false;
        try {
            file_put_contents($file, $backup->stream());
            $open = $zip->open($file) === true ?: throw new RuntimeException('the backup file does not open');
            $zip->setPassword((string) config('backup.backup.password'));

            $name = collect(range(0, max(0, $zip->numFiles - 1)))->map(fn (int $i) => (string) $zip->getNameIndex($i))
                ->first(fn (string $name) => str_ends_with($name, '.sql')) ?? throw new RuntimeException('the database is not in the backup');
            $sql = $zip->getFromName($name);
            if ($sql === false) {
                throw new RuntimeException('the database does not open, check BACKUP_ARCHIVE_PASSWORD');
            }
            $tables = preg_match_all('/^CREATE TABLE /m', $sql);
            if ($tables === 0 || ! str_contains(substr($sql, -400), 'Dump completed')) {
                throw new RuntimeException('the database in the backup is not complete');
            }

            return 'complete, '.$tables.' tables (the store has '.count(Schema::getTables(Schema::getCurrentSchemaName())).')';
        } finally {
            if ($open) {
                $zip->close();
            }
            @unlink($file);
        }
    }
}
