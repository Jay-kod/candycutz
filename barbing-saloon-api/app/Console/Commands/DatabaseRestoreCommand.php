<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Shared\Services\BackupEncryptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseRestoreCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:restore 
                            {file? : Path to the backup snapshot file}
                            {--force : Bypass confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore database from a backup snapshot file and verify post-restore integrity';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = config('database.default');
        $filePath = $this->argument('file');

        if (! $filePath) {
            // Find most recent backup in default directory
            $dir = storage_path('app/backups');
            if (! is_dir($dir)) {
                $this->error("Backup directory does not exist: {$dir}");

                return self::FAILURE;
            }

            $files = glob($dir.DIRECTORY_SEPARATOR.'candycutz_*backup_*.*');
            if (empty($files)) {
                $this->error("No backup files found in: {$dir}");

                return self::FAILURE;
            }

            // Sort by modification time descending
            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
            $filePath = $files[0];
        }

        if (! file_exists($filePath)) {
            $this->error("Backup file not found at: {$filePath}");

            return self::FAILURE;
        }

        $this->warn("About to restore database [{$connection}] from: {$filePath}");

        if (! $this->option('force') && ! $this->confirm('Are you sure you want to restore? Current database records will be overwritten.')) {
            $this->info('Restore aborted by user.');

            return self::SUCCESS;
        }

        $tempFiles = [];

        try {
            $workingPath = $this->prepareRestorePayload((string) $filePath, $connection, $tempFiles);

            if ($connection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');

                if ($dbPath === ':memory:') {
                    $source = new \PDO("sqlite:{$workingPath}");
                    $target = DB::connection('sqlite')->getPdo();
                    $this->importSqliteDatabase($source, $target);
                } else {
                    DB::purge('sqlite');
                    try {
                        copy($workingPath, $dbPath);
                    } catch (Throwable) {
                        $source = new \PDO("sqlite:{$workingPath}");
                        $target = DB::connection('sqlite')->getPdo();
                        $this->importSqliteDatabase($source, $target);
                    }
                    DB::reconnect('sqlite');
                }
            } elseif ($connection === 'mysql') {
                $host = config('database.connections.mysql.host');
                $port = config('database.connections.mysql.port');
                $database = config('database.connections.mysql.database');
                $username = config('database.connections.mysql.username');
                $password = config('database.connections.mysql.password');

                $restoreExecutable = $this->resolveExecutable([
                    'mariadb',
                    'mysql',
                    'C:\\xampp\\mysql\\bin\\mysql.exe',
                ]);

                $sql = file_get_contents($workingPath);
                if ($sql === false) {
                    throw new \RuntimeException('Unable to read the selected backup file.');
                }

                if (! $restoreExecutable) {
                    $this->warn('mariadb/mysql CLI unavailable; executing SQL statements via PDO fallback...');
                    DB::unprepared($sql);
                } else {
                    $process = new Process([
                        $restoreExecutable,
                        '--protocol=TCP',
                        '--host='.(string) $host,
                        '--port='.(string) $port,
                        '--user='.(string) $username,
                        '--default-character-set=utf8mb4',
                        (string) $database,
                    ]);
                    $process->setTimeout(null);
                    $process->setInput($sql);
                    $process->run(null, ['MYSQL_PWD' => (string) $password]);

                    if (! $process->isSuccessful()) {
                        $error = trim($process->getErrorOutput() ?: $process->getOutput());
                        throw new \RuntimeException($error !== '' ? $error : 'MySQL restore exited unsuccessfully.');
                    }
                }
            } else {
                $sql = file_get_contents($workingPath);
                if ($sql) {
                    DB::unprepared($sql);
                }
            }

            // Post-restore integrity verification
            $this->info('Performing post-restore integrity check...');

            DB::connection()->getPdo();
            if ($connection === 'sqlite') {
                $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            } else {
                $tables = DB::select('SHOW TABLES');
            }
            $tableCount = count($tables);

            $userCount = DB::table('users')->count();

            $this->info('Database restore drill SUCCESSFUL!');
            $this->line("Tables verified: <comment>{$tableCount}</comment>");
            $this->line("Users verified: <comment>{$userCount}</comment>");
            $this->line('Status: <comment>Operational</comment>');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Restore failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            foreach ($tempFiles as $tempFile) {
                if (is_string($tempFile) && file_exists($tempFile)) {
                    @unlink($tempFile);
                }
            }
        }
    }

    /**
     * Unwrap optional AES-256-CBC encryption and gzip compression, then validate payload compatibility.
     *
     * @param  array<int, string>  $tempFiles
     */
    private function prepareRestorePayload(string $filePath, string $connection, array &$tempFiles): string
    {
        $workingPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath);
        $tempDir = storage_path('app/backups/.tmp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0700, true);
        }

        $encryptionService = app(BackupEncryptionService::class);
        if ($encryptionService->isEncrypted($workingPath) || str_ends_with(strtolower($workingPath), '.enc')) {
            $this->line('Decrypting encrypted backup archive...');
            $decryptedPath = $tempDir.DIRECTORY_SEPARATOR.'tmp_restore_dec_'.uniqid('', true);
            $encryptionService->decryptFile($workingPath, $decryptedPath);
            $tempFiles[] = $decryptedPath;
            $workingPath = $decryptedPath;
        }

        if ($this->isGzipFile($workingPath)) {
            $this->line('Decompressing gzip backup archive...');
            $decompressedPath = $tempDir.DIRECTORY_SEPARATOR.'tmp_restore_raw_'.uniqid('', true);
            $this->decompressGzipFile($workingPath, $decompressedPath);
            $tempFiles[] = $decompressedPath;
            $workingPath = $decompressedPath;
        }

        clearstatcache(true, $workingPath);
        if (! file_exists($workingPath) || filesize($workingPath) === 0) {
            throw new \RuntimeException('Backup snapshot payload is empty after decryption/decompression.');
        }

        $header = $this->readHeaderBytes($workingPath, 16);
        $isSqliteHeader = $header === "SQLite format 3\0";

        if ($connection === 'sqlite' && ! $isSqliteHeader) {
            throw new \RuntimeException('Backup archive is not a valid SQLite database file.');
        }

        if ($connection === 'mysql' && $isSqliteHeader) {
            throw new \RuntimeException('Cannot restore a SQLite snapshot into a MySQL database.');
        }

        return $workingPath;
    }

    private function isGzipFile(string $filePath): bool
    {
        $magic = $this->readHeaderBytes($filePath, 2);

        return $magic === "\x1f\x8b" || str_ends_with(strtolower($filePath), '.gz');
    }

    private function readHeaderBytes(string $filePath, int $length): string
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return '';
        }

        try {
            $bytes = fread($handle, $length);

            return is_string($bytes) ? $bytes : '';
        } finally {
            fclose($handle);
        }
    }

    private function decompressGzipFile(string $sourcePath, string $targetPath): void
    {
        if (! function_exists('gzopen')) {
            throw new \RuntimeException('PHP zlib extension is required to restore compressed .gz backups.');
        }

        $in = @gzopen($sourcePath, 'rb');
        if ($in === false) {
            throw new \RuntimeException("Unable to open compressed backup archive: {$sourcePath}");
        }

        $out = @fopen($targetPath, 'wb');
        if ($out === false) {
            gzclose($in);
            throw new \RuntimeException("Unable to write decompressed temporary backup: {$targetPath}");
        }

        try {
            while (! gzeof($in)) {
                $chunk = gzread($in, 524288);
                if ($chunk === false) {
                    throw new \RuntimeException('Failed reading compressed backup archive.');
                }
                if ($chunk !== '' && fwrite($out, $chunk) === false) {
                    throw new \RuntimeException('Failed writing decompressed backup payload.');
                }
            }
        } finally {
            gzclose($in);
            fclose($out);
        }

        @chmod($targetPath, 0600);
    }

    private function resolveExecutable(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (str_contains($candidate, DIRECTORY_SEPARATOR) && is_file($candidate)) {
                return $candidate;
            }

            $probe = @shell_exec(defined('PHP_OS_FAMILY') && PHP_OS_FAMILY === 'Windows'
                ? 'where '.$candidate.' 2>NUL'
                : 'command -v '.$candidate.' 2>/dev/null');
            if (is_string($probe) && trim($probe) !== '') {
                $firstLine = trim(strtok($probe, "\r\n"));
                if ($firstLine !== '') {
                    return $firstLine;
                }
            }
        }

        return null;
    }

    private function importSqliteDatabase(\PDO $source, \PDO $target): void
    {
        $inTx = $target->inTransaction();
        if (! $inTx) {
            $target->exec('PRAGMA foreign_keys = OFF;');
            $target->beginTransaction();
        } else {
            $target->exec('PRAGMA defer_foreign_keys = ON;');
        }

        try {
            $tables = $source->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_ASSOC);
            $orderedTables = $this->orderSqliteTablesByDependencies($source, $tables);

            // Drop child tables before parent tables so active-transaction restores never trip FK constraints
            foreach (array_reverse($orderedTables) as $table) {
                $tableName = $table['name'];
                $target->exec("DROP TABLE IF EXISTS \"{$tableName}\"");
            }

            foreach ($orderedTables as $table) {
                $tableName = $table['name'];
                $tableSql = $table['sql'];

                if (! empty($tableSql)) {
                    $target->exec($tableSql);
                }

                $rows = $source->query("SELECT * FROM \"{$tableName}\"")->fetchAll(\PDO::FETCH_ASSOC);
                if (! empty($rows)) {
                    $cols = array_keys($rows[0]);
                    $colList = implode(', ', array_map(fn ($c) => "\"{$c}\"", $cols));
                    $paramList = implode(', ', array_fill(0, count($cols), '?'));
                    $stmt = $target->prepare("INSERT INTO \"{$tableName}\" ({$colList}) VALUES ({$paramList})");
                    foreach ($rows as $row) {
                        $stmt->execute(array_values($row));
                    }
                }
            }

            $indices = $source->query("SELECT sql FROM sqlite_master WHERE type='index' AND sql IS NOT NULL AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($indices as $indexSql) {
                if (! empty($indexSql)) {
                    try {
                        $target->exec($indexSql);
                    } catch (Throwable) {
                        // Ignore duplicate index errors if created with table schema
                    }
                }
            }

            if (! $inTx && $target->inTransaction()) {
                $target->commit();
            }
        } catch (Throwable $e) {
            if (! $inTx && $target->inTransaction()) {
                $target->rollBack();
            }
            throw $e;
        } finally {
            if (! $inTx) {
                $target->exec('PRAGMA foreign_keys = ON;');
            }
        }
    }

    /**
     * Order SQLite tables so referenced parent tables come before child tables.
     *
     * @param  array<int, array<string, mixed>>  $tables
     * @return array<int, array<string, mixed>>
     */
    private function orderSqliteTablesByDependencies(\PDO $source, array $tables): array
    {
        $byName = [];
        $deps = [];
        foreach ($tables as $table) {
            $name = (string) $table['name'];
            $byName[$name] = $table;
            $deps[$name] = [];
            $fkStmt = $source->query("PRAGMA foreign_key_list(\"{$name}\")");
            $fks = $fkStmt ? $fkStmt->fetchAll(\PDO::FETCH_ASSOC) : [];
            foreach ($fks as $fk) {
                $ref = (string) ($fk['table'] ?? '');
                if ($ref !== '' && $ref !== $name) {
                    $deps[$name][$ref] = true;
                }
            }
        }

        $ordered = [];
        $visited = [];
        $visiting = [];

        $visit = function (string $name) use (&$visit, &$ordered, &$visited, &$visiting, $byName, $deps): void {
            if (isset($visited[$name]) || isset($visiting[$name]) || ! isset($byName[$name])) {
                return;
            }
            $visiting[$name] = true;
            foreach (array_keys($deps[$name] ?? []) as $parent) {
                $visit($parent);
            }
            unset($visiting[$name]);
            $visited[$name] = true;
            $ordered[] = $byName[$name];
        };

        foreach (array_keys($byName) as $tableName) {
            $visit($tableName);
        }

        return $ordered;
    }
}
