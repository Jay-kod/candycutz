<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Shared\Services\BackupEncryptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup 
                            {--filename= : Custom filename for the backup}
                            {--directory= : Custom storage directory}
                            {--compress : Compress the backup snapshot with gzip before optional encryption}
                            {--encrypt : Encrypt the backup snapshot at rest using AES-256-CBC}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a consistent database backup snapshot for disaster recovery';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = config('database.default');
        $this->info("Initiating database backup for connection [{$connection}]...");

        $dir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($this->option('directory') ?: storage_path('app/backups')));
        if (! is_dir($dir)) {
            if (! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                $this->error("Backup directory could not be created: {$dir}");

                return self::FAILURE;
            }
        }

        $isWritable = is_writable($dir);
        if (! $isWritable) {
            $testFile = $dir.DIRECTORY_SEPARATOR.uniqid('test_', true).'.tmp';
            if (@file_put_contents($testFile, 'test') !== false) {
                @unlink($testFile);
                $isWritable = true;
            }
        }

        if (! $isWritable) {
            $this->error("Backup directory is not writable: {$dir}");

            return self::FAILURE;
        }

        $timestamp = date('Y-m-d_His');
        $ext = $connection === 'sqlite' ? 'sqlite' : 'sql';
        $shouldEncrypt = (bool) $this->option('encrypt');
        $shouldCompress = (bool) $this->option('compress');
        $defaultFilename = "candycutz_backup_{$timestamp}.{$ext}"
            .($shouldCompress ? '.gz' : '')
            .($shouldEncrypt ? '.enc' : '');
        $filename = $this->option('filename') ?: $defaultFilename;

        if (basename($filename) !== $filename || ! preg_match('/\.(sql|sqlite|gz|enc)$/i', $filename)) {
            $this->error('Backup filename must be a plain .sql, .sqlite, .gz, or .enc filename.');

            return self::FAILURE;
        }

        if (str_ends_with(strtolower($filename), '.enc')) {
            $shouldEncrypt = true;
        }
        if (str_contains(strtolower($filename), '.gz')) {
            $shouldCompress = true;
        }

        $destination = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dir.DIRECTORY_SEPARATOR.$filename);
        $needsStaging = $shouldCompress || $shouldEncrypt;
        $dumpTarget = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $needsStaging ? $destination.'.tmp_dump' : $destination);
        $gzTarget = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $shouldCompress ? ($shouldEncrypt ? $destination.'.tmp_gz' : $destination) : '');

        try {
            if (file_exists($destination)) {
                $this->error("A backup already exists with this filename: {$filename}");

                return self::FAILURE;
            }

            if ($connection === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath === ':memory:') {
                    // Memory database snapshot: export to file
                    $pdo = DB::connection('sqlite')->getPdo();
                    $fileDb = new \PDO("sqlite:{$dumpTarget}");
                    // Export schema and data
                    $this->exportSqliteDatabase($pdo, $fileDb);
                    unset($fileDb);
                } else {
                    if (! file_exists($dbPath)) {
                        $this->error("SQLite database file not found at: {$dbPath}");

                        return self::FAILURE;
                    }
                    if (! copy($dbPath, $dumpTarget)) {
                        $this->error("SQLite database copy failed for: {$dbPath}");

                        return self::FAILURE;
                    }
                }
            } elseif ($connection === 'mysql') {
                $host = config('database.connections.mysql.host');
                $port = config('database.connections.mysql.port');
                $database = config('database.connections.mysql.database');
                $username = config('database.connections.mysql.username');
                $password = config('database.connections.mysql.password');

                $dumpExecutable = $this->resolveExecutable([
                    'mariadb-dump',
                    'mysqldump',
                    'C:\\xampp\\mysql\\bin\\mariadb-dump.exe',
                    'C:\\xampp\\mysql\\bin\\mysqldump.exe',
                ]);

                if (! $dumpExecutable) {
                    $this->warn('mariadb-dump/mysqldump unavailable; using streaming PDO exporter fallback...');
                    $pdo = DB::connection('mysql')->getPdo();
                    $this->exportMysqlDatabaseViaPdo($pdo, $dumpTarget);
                } else {
                    $process = new Process([
                        $dumpExecutable,
                        '--protocol=TCP',
                        '--host='.(string) $host,
                        '--port='.(string) $port,
                        '--user='.(string) $username,
                        '--single-transaction',
                        '--quick',
                        '--routines',
                        '--triggers',
                        '--events',
                        '--hex-blob',
                        '--default-character-set=utf8mb4',
                        '--result-file='.$dumpTarget,
                        (string) $database,
                    ]);
                    $process->setTimeout(null);
                    $process->run(null, ['MYSQL_PWD' => (string) $password]);

                    if (! $process->isSuccessful()) {
                        $error = trim($process->getErrorOutput() ?: $process->getOutput());
                        throw new \RuntimeException($error !== '' ? $error : 'mariadb-dump exited unsuccessfully.');
                    }
                }
            } else {
                $this->error("Database driver [{$connection}] is not supported for backups.");

                return self::FAILURE;
            }

            clearstatcache(true, $dumpTarget);
            if (! file_exists($dumpTarget) || filesize($dumpTarget) === 0) {
                $this->error("Backup failed: target file {$dumpTarget} is empty or missing.");

                return self::FAILURE;
            }

            $stageSource = $dumpTarget;
            if ($shouldCompress) {
                $this->compressFileWithGzip($dumpTarget, $gzTarget);
                @unlink($dumpTarget);
                $stageSource = $gzTarget;
            }

            if ($shouldEncrypt) {
                $encryptionService = app(BackupEncryptionService::class);
                $encryptionService->encryptFile($stageSource, $destination);
                @unlink($stageSource);
            }

            @chmod($destination, 0600);

            $sizeKb = round(filesize($destination) / 1024, 2);
            $this->info('Backup successfully generated!');
            $this->line("Path: <comment>{$destination}</comment>");
            $this->line("Size: <comment>{$sizeKb} KB</comment>");
            $this->line("Timestamp: <comment>{$timestamp}</comment>");
            if ($shouldCompress) {
                $this->line('Compression: <comment>Gzip (level 9)</comment>');
            }
            if ($shouldEncrypt) {
                $this->line('Encryption: <comment>AES-256-CBC (HMAC-SHA256 authenticated)</comment>');
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            if ($dumpTarget !== '' && file_exists($dumpTarget)) {
                @unlink($dumpTarget);
            }
            if ($gzTarget !== '' && file_exists($gzTarget)) {
                @unlink($gzTarget);
            }
            if (file_exists($destination)) {
                @unlink($destination);
            }

            $this->error('Backup encountered an error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    private function compressFileWithGzip(string $sourcePath, string $targetPath): void
    {
        if (! function_exists('gzopen')) {
            throw new \RuntimeException('PHP zlib extension is required for --compress backups.');
        }

        $in = @fopen($sourcePath, 'rb');
        if ($in === false) {
            throw new \RuntimeException("Unable to open dump file for gzip compression: {$sourcePath}");
        }

        $out = @gzopen($targetPath, 'wb9');
        if ($out === false) {
            fclose($in);
            throw new \RuntimeException("Unable to open gzip output file: {$targetPath}");
        }

        try {
            while (! feof($in)) {
                $chunk = fread($in, 524288);
                if ($chunk === false) {
                    throw new \RuntimeException('Failed reading backup stream during gzip compression.');
                }
                if ($chunk !== '' && gzwrite($out, $chunk) === false) {
                    throw new \RuntimeException('Failed writing compressed backup stream.');
                }
            }
        } finally {
            fclose($in);
            gzclose($out);
        }

        clearstatcache(true, $targetPath);
        if (! file_exists($targetPath) || filesize($targetPath) === 0) {
            throw new \RuntimeException("Compressed backup output is empty: {$targetPath}");
        }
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

    private function exportSqliteDatabase(\PDO $source, \PDO $target): void
    {
        $target->exec('PRAGMA foreign_keys = OFF;');
        $inTx = $target->inTransaction();
        if (! $inTx) {
            $target->beginTransaction();
        }

        try {
            $tables = $source->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tables as $table) {
                if (! empty($table['sql'])) {
                    $target->exec($table['sql']);
                }
                $rows = $source->query("SELECT * FROM \"{$table['name']}\"")->fetchAll(\PDO::FETCH_ASSOC);
                if (! empty($rows)) {
                    $cols = array_keys($rows[0]);
                    $colList = implode(', ', array_map(fn ($c) => "\"{$c}\"", $cols));
                    $paramList = implode(', ', array_fill(0, count($cols), '?'));
                    $stmt = $target->prepare("INSERT INTO \"{$table['name']}\" ({$colList}) VALUES ({$paramList})");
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
            $target->exec('PRAGMA foreign_keys = ON;');
        }
    }

    private function exportMysqlDatabaseViaPdo(\PDO $pdo, string $dumpTarget): void
    {
        $handle = fopen($dumpTarget, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open backup output file for writing: {$dumpTarget}");
        }

        $previousBuffered = null;
        try {
            if (defined('\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                $previousBuffered = $pdo->getAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
            }
        } catch (Throwable) {
            $previousBuffered = null;
        }

        try {
            fwrite($handle, "-- CandyCutz PDO SQL Backup\n");
            fwrite($handle, '-- Generated at '.date('c')."\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt ? $tablesStmt->fetchAll(\PDO::FETCH_NUM) : [];

            foreach ($tables as $tableRow) {
                $table = (string) ($tableRow[0] ?? '');
                if ($table === '') {
                    continue;
                }
                $quotedTable = '`'.str_replace('`', '``', $table).'`';

                $createStmt = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
                $createRow = $createStmt ? $createStmt->fetch(\PDO::FETCH_NUM) : false;
                if (! is_array($createRow) || ! isset($createRow[1])) {
                    continue;
                }

                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                fwrite($handle, $createRow[1].";\n\n");

                if (defined('\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                }

                $rowsStmt = $pdo->query("SELECT * FROM {$quotedTable}");
                if ($rowsStmt) {
                    $colNames = null;
                    $colCount = $rowsStmt->columnCount();
                    $columnMeta = [];
                    for ($i = 0; $i < $colCount; $i++) {
                        $meta = $rowsStmt->getColumnMeta($i);
                        $columnMeta[$i] = $meta !== false ? $meta : [];
                    }

                    while ($row = $rowsStmt->fetch(\PDO::FETCH_ASSOC)) {
                        if ($colNames === null) {
                            $colNames = implode(', ', array_map(
                                fn (string $c): string => '`'.str_replace('`', '``', $c).'`',
                                array_keys($row)
                            ));
                        }

                        $values = [];
                        $idx = 0;
                        foreach ($row as $value) {
                            if ($value === null) {
                                $values[] = 'NULL';
                            } elseif (is_bool($value)) {
                                $values[] = $value ? '1' : '0';
                            } elseif (is_int($value) || is_float($value)) {
                                $values[] = (string) $value;
                            } else {
                                $nativeType = strtoupper((string) ($columnMeta[$idx]['native_type'] ?? ''));
                                if (is_string($value) && in_array($nativeType, ['BLOB', 'TINY_BLOB', 'MEDIUM_BLOB', 'LONG_BLOB', 'BINARY', 'VAR_BINARY'], true)) {
                                    $values[] = $value === '' ? "''" : '0x'.bin2hex($value);
                                } else {
                                    $quoted = $pdo->quote((string) $value);
                                    $values[] = $quoted !== false ? $quoted : "''";
                                }
                            }
                            $idx++;
                        }

                        fwrite($handle, "INSERT INTO {$quotedTable} ({$colNames}) VALUES (".implode(', ', $values).");\n");
                    }
                    $rowsStmt->closeCursor();
                }

                if (defined('\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY') && $previousBuffered !== null) {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $previousBuffered);
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            if (defined('\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY') && $previousBuffered !== null) {
                try {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $previousBuffered);
                } catch (Throwable) {
                    // Ignore restore failure
                }
            }
            fclose($handle);
        }
    }
}
