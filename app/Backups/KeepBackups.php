<?php

namespace App\Backups;

use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupCollection;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;

/**
 * Which backups stay (D-153, D-518): 14 days on every disk, but once a copy also goes outside the
 * server, the server keeps the newest one only. backup:clean runs after a backup reached every disk.
 */
final class KeepBackups extends DefaultStrategy
{
    public const ON_SERVER = 'local-backups';

    public function deleteOldBackups(BackupCollection $backups): void
    {
        $outside = array_diff($this->config->backup->destination->disks, [self::ON_SERVER]);
        if ($outside && $this->backupDestination()->diskName() === self::ON_SERVER) {
            $backups->skip(1)->each(fn (Backup $backup) => $backup->delete());

            return;
        }

        parent::deleteOldBackups($backups);
    }
}
