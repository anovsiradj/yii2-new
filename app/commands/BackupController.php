<?php

declare(strict_types=1);

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Database backups (FR-8.6).
 *
 * ./yii backup/create
 *   - dumps the configured database (mysqldump for MySQL/MariaDB, pg_dump for
 *     PostgreSQL) into storage/backups/backup-<timestamp>.sql,
 *   - keeps only the last N backups (params['backup']['keep'], default 7).
 *
 * SQLite is not supported by this command (tests-only backend, see 6.3 of the SRS).
 */
class BackupController extends Controller
{
    public function actionCreate(): int
    {
        // The DSN comes from the db component, not from $_ENV: config/local.php
        // may override it (FR-2.6), and the backup must dump the database the
        // application actually talks to.
        $dsn = (string) Yii::$app->db->dsn;
        $driver = strtolower((string) (preg_match('/^([a-z0-9]+):/', $dsn, $m) ? $m[1] : ''));

        $options = self::parseDsn($dsn);
        $database = $options['dbname'] ?? null;
        if ($database === null) {
            Console::error('DB_DSN does not contain a `dbname` — nothing to dump.');

            return ExitCode::DATAERR;
        }

        $host = $options['host'] ?? '127.0.0.1';
        $port = isset($options['port']) ? (int) $options['port'] : null;

        // Credentials come from the db component as well (config/local.php may
        // override them, FR-2.6) — the dump must use the same account as the app.
        $username = (string) (Yii::$app->db->username ?? '');
        $password = (string) (Yii::$app->db->password ?? '');

        switch ($driver) {
            case 'mysql':
                $command = 'MYSQL_PWD=' . escapeshellarg($password)
                    . ' mysqldump'
                    . ' --host=' . escapeshellarg($host)
                    . ($port !== null ? ' --port=' . $port : '')
                    . ' --user=' . escapeshellarg($username)
                    . ' ' . escapeshellarg($database);
                break;

            case 'pgsql':
                $command = 'PGPASSWORD=' . escapeshellarg($password)
                    . ' pg_dump'
                    . ' --host=' . escapeshellarg($host)
                    . ($port !== null ? ' --port=' . $port : '')
                    . ' --username=' . escapeshellarg($username)
                    . ' ' . escapeshellarg($database);
                break;

            case 'sqlite':
                Console::error('backup/create does not support SQLite (tests-only backend). File-copy the database instead.');

                return ExitCode::UNSPECIFIED_ERROR;

            default:
                Console::error("Unsupported DB driver \"{$driver}\" in DB_DSN.");

                return ExitCode::DATAERR;
        }

        $dir = Yii::$app->storage->backupPath();
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            Console::error("Cannot create backup directory: {$dir}");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $file = $dir . '/backup-' . date('Ymd-His') . '.sql';
        $dump = shell_exec($command . ' 2>/dev/null');

        if (!is_string($dump) || trim($dump) === '') {
            Console::error('The dump produced no output. Is the dump binary installed and are the credentials correct?');

            return ExitCode::UNSPECIFIED_ERROR;
        }

        file_put_contents($file, $dump);
        self::prune((int) (Yii::$app->params['backup']['keep'] ?? 7));

        Console::output('Backup written: ' . $file . ' (' . number_format(strlen($dump) / 1024, 1) . ' KiB)');

        return ExitCode::OK;
    }

    /**
     * Parses `mysql:host=127.0.0.1;port=3306;dbname=myapp` into key/value pairs.
     *
     * @return array<string, string>
     */
    private static function parseDsn(string $dsn): array
    {
        $options = [];
        foreach (explode(';', substr($dsn, (int) strpos($dsn, ':') + 1)) as $pair) {
            if (str_contains($pair, '=')) {
                [$key, $value] = explode('=', $pair, 2);
                $options[trim(strtolower($key))] = trim($value);
            }
        }

        return $options;
    }

    /**
     * Retains only the newest N backup files (FR-8.6).
     */
    private static function prune(int $keep): void
    {
        $files = glob(Yii::$app->storage->backupPath() . '/backup-*.sql') ?: [];
        sort($files);
        $excess = count($files) - max(1, $keep);
        foreach (array_slice($files, 0, max(0, $excess)) as $old) {
            unlink($old);
            Console::output('Pruned old backup: ' . basename($old));
        }
    }
}
