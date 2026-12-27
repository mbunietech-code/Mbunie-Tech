<?php

namespace App\Console;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Writes a compressed copy of the database to storage/app/backups.
 * Restore: gunzip -c file.sql.gz | mysql -u USER -p DB   (PostgreSQL: | psql -U USER DB)
 */
class Backup
{
    private const KEEP = 14;

    public function run(): string
    {
        $db = config('database.connections.'.config('database.default'));
        $dir = storage_path('app/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0700, true)) {
            throw new RuntimeException('Cannot create the backup folder.');
        }

        $plain = $dir.'/db-'.now()->format('Ymd-His').($db['driver'] === 'sqlite' ? '.sqlite' : '.sql');

        try {
            match ($db['driver']) {
                'sqlite' => copy($db['database'], $plain) ?: throw new RuntimeException('Could not copy the database file.'),
                'mysql', 'mariadb' => $this->dump([
                    'mysqldump', '--single-transaction', '--quick', '--no-tablespaces',
                    '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
                    '--result-file='.$plain, $db['database'],
                ], ['MYSQL_PWD' => (string) $db['password']]),
                'pgsql' => $this->dump([
                    'pg_dump', '--no-owner', '--host='.$db['host'], '--port='.$db['port'],
                    '--username='.$db['username'], '--file='.$plain, $db['database'],
                ], ['PGPASSWORD' => (string) $db['password']]),
                default => throw new RuntimeException("Backups are not supported for {$db['driver']}."),
            };

            $file = $this->compress($plain);
        } finally {
            if (is_file($plain)) {
                unlink($plain);
            }
        }

        $old = glob($dir.'/db-*.gz') ?: [];
        rsort($old);
        array_map('unlink', array_slice($old, self::KEEP));

        return $file;
    }

    /** The password travels in the environment, never on the command line. */
    private function dump(array $command, array $env): void
    {
        $process = new Process($command, null, $env, null, 600);
        $process->mustRun();
    }

    private function compress(string $plain): string
    {
        $file = $plain.'.gz';
        $in = fopen($plain, 'rb');
        $out = gzopen($file, 'wb9');
        while (! feof($in)) {
            gzwrite($out, fread($in, 1 << 19));
        }
        fclose($in);
        gzclose($out);
        chmod($file, 0600);

        return $file;
    }
}
