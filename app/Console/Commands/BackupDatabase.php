<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Nightly database backup to storage/app/private/backups (never web-accessible),
 * gzip-compressed, keeping the most recent N days. Copy these off-server
 * (e.g. with your host's backup tool) — a backup on the same disk is not enough.
 */
class BackupDatabase extends Command
{
    protected $signature = 'nemart:backup {--keep=14 : Number of days of backups to keep}';

    protected $description = 'Dump the database to a compressed, private backup file';

    public function handle(): int
    {
        $dir = storage_path('app/private/backups');
        File::ensureDirectoryExists($dir, 0700);
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");
        $file = $dir.'/nemart-'.now()->format('Y-m-d_His').'.sql.gz';

        if ($cfg['driver'] === 'sqlite') {
            $data = file_get_contents($cfg['database']);
            file_put_contents($file, gzencode($data, 9));
        } elseif (in_array($cfg['driver'], ['mysql', 'mariadb'], true)) {
            // Credentials go through the environment, not the command line (not visible in `ps`).
            $process = Process::fromShellCommandline(
                'mysqldump --single-transaction --quick --routines --no-tablespaces -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" | gzip -9 > "$OUT"',
                null,
                ['DB_HOST' => $cfg['host'], 'DB_PORT' => (string) $cfg['port'], 'DB_USER' => $cfg['username'], 'MYSQL_PWD' => (string) $cfg['password'], 'DB_NAME' => $cfg['database'], 'OUT' => $file],
                null,
                600,
            );
            $process->run();
            if (! $process->isSuccessful() || filesize($file) < 100) {
                @unlink($file);
                $this->error('Backup failed: '.trim($process->getErrorOutput()));

                return self::FAILURE;
            }
        } else {
            $this->error("Unsupported driver {$cfg['driver']}.");

            return self::FAILURE;
        }

        chmod($file, 0600);

        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::glob($dir.'/nemart-*.sql.gz') as $old) {
            if (filemtime($old) < $cutoff) {
                File::delete($old);
            }
        }

        $this->info('Backup written: '.basename($file).' ('.number_format(filesize($file) / 1024, 1).' KB)');

        return self::SUCCESS;
    }
}
