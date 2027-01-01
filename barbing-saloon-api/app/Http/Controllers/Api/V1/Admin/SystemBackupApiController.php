<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\BackupEncryptionService;
use App\Domain\Shared\Services\ScheduledBackupEmailService;
use App\Http\Responses\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SystemBackupApiController
{
    public function __construct(
        protected ?BackupEncryptionService $encryptionService = null
    ) {
        $this->encryptionService = $this->encryptionService ?? app(BackupEncryptionService::class);
    }

    private function getBackupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    public function index(): JsonResponse
    {
        $dir = $this->getBackupDirectory();
        $files = File::files($dir);

        $backups = [];
        foreach ($files as $file) {
            $filename = $file->getFilename();
            $ext = strtolower($file->getExtension());
            // Skip hidden files, decrypted download scratch files, active SQLite journal/WAL files, and temporary dump files
            if (
                str_starts_with($filename, '.') ||
                str_starts_with($filename, 'tmp_dec_') ||
                in_array($ext, ['tmp', 'tmp_dump', 'sqlite-journal', 'sqlite-wal', 'sqlite-shm'], true)
            ) {
                continue;
            }

            $pathname = $file->getPathname();
            clearstatcache(true, $pathname);
            if (! is_file($pathname)) {
                continue;
            }

            $bytes = @filesize($pathname);
            $mtime = @filemtime($pathname);
            if ($bytes === false || $mtime === false) {
                // Skip files removed or finalized concurrently mid-scan
                continue;
            }

            $isEnc = $this->encryptionService->isEncrypted($pathname) || str_ends_with($filename, '.enc');

            $backups[] = [
                'filename' => $filename,
                'size_bytes' => $bytes,
                'size_formatted' => $this->formatBytes($bytes),
                'created_at' => Carbon::createFromTimestamp($mtime)->toIso8601String(),
                'extension' => $ext,
                'is_valid' => in_array($ext, ['sql', 'sqlite', 'gz', 'enc'], true),
                'is_encrypted' => $isEnc,
            ];
        }

        // Sort latest first
        usort($backups, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return ApiResponse::success([
            'backups' => $backups,
            'total_count' => count($backups),
            'storage_directory' => 'storage/app/backups',
        ], 'System backups retrieved successfully');
    }

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filename' => 'nullable|string|max:120',
            'encrypt' => 'nullable|boolean',
        ]);

        $dir = $this->getBackupDirectory();
        $driver = DB::connection()->getDriverName();
        $extension = match ($driver) {
            'mysql' => 'sql',
            'sqlite' => 'sqlite',
            default => null,
        };

        if ($extension === null) {
            return ApiResponse::error("Database driver [{$driver}] is not supported for backups.", [], 422, 'BACKUP_UNSUPPORTED_DRIVER');
        }

        $encrypt = $request->has('encrypt') ? $request->boolean('encrypt') : true;
        $customName = trim((string) ($validated['filename'] ?? ''));
        if ($customName !== '') {
            $cleanName = (string) preg_replace('/\.(sql|sqlite|enc)$/i', '', $customName);
            $sanitisedStem = trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '_', $cleanName), '_-');
            if ($sanitisedStem === '') {
                return ApiResponse::error('Enter a filename containing letters or numbers.', [], 422, 'VALIDATION_FAILED');
            }
            $filename = $sanitisedStem.'.'.$extension.($encrypt ? '.enc' : '');
        } else {
            $filename = 'candycutz_backup_'.now()->format('Y-m-d_His_u').'.'.$extension.($encrypt ? '.enc' : '');
        }

        $destination = $dir.DIRECTORY_SEPARATOR.$filename;
        if (File::exists($destination)) {
            return ApiResponse::error('A backup already exists with that filename. Choose a different name.', [], 409, 'BACKUP_ALREADY_EXISTS');
        }

        try {
            $artisanParams = [
                '--filename' => $filename,
                '--directory' => $dir,
            ];
            if ($encrypt) {
                $artisanParams['--encrypt'] = true;
            }

            $exitCode = Artisan::call('db:backup', $artisanParams);
            $output = Artisan::output();

            if ($exitCode !== 0 || ! File::exists($destination) || File::size($destination) === 0) {
                $message = trim($output) ?: 'The backup command did not produce a valid file.';
                Log::error('Database snapshot generation failed.', [
                    'connection' => $driver,
                    'filename' => $filename,
                    'command_output' => $message,
                ]);

                return ApiResponse::error('Database backup failed: '.$message, [], 500, 'BACKUP_FAILED');
            }

            $isEncrypted = $this->encryptionService->isEncrypted($destination);
            AuditLogger::log('backup_created', 'SystemBackup', null, [], [
                'filename' => $filename,
                'is_encrypted' => $isEncrypted,
                'size_bytes' => File::size($destination),
            ]);

            return ApiResponse::success([
                'filename' => $filename,
                'size_bytes' => File::size($destination),
                'size_formatted' => $this->formatBytes(File::size($destination)),
                'created_at' => Carbon::createFromTimestamp(File::lastModified($destination))->toIso8601String(),
                'is_encrypted' => $isEncrypted,
                'output' => trim($output),
            ], 'Database snapshot generated successfully');
        } catch (Throwable $e) {
            Log::error('Database snapshot generation threw an exception.', [
                'connection' => $driver,
                'filename' => $filename,
                'exception' => $e,
            ]);

            return ApiResponse::error('Failed generating backup: '.$e->getMessage(), [], 500, 'BACKUP_FAILED');
        }
    }

    public function restore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filename' => 'required|string',
            'confirm' => 'required|accepted',
        ]);

        $safeFilename = basename($validated['filename']);
        $dir = $this->getBackupDirectory();
        $filePath = $dir.DIRECTORY_SEPARATOR.$safeFilename;

        if (! File::exists($filePath)) {
            return ApiResponse::error("Backup file not found: {$safeFilename}", [], 404, 'RESOURCE_NOT_FOUND');
        }

        try {
            $exitCode = Artisan::call('db:restore', [
                'file' => $filePath,
                '--force' => true,
            ]);
            $output = Artisan::output();

            if ($exitCode !== 0) {
                Log::error('Database snapshot restoration failed.', [
                    'filename' => $safeFilename,
                    'command_output' => trim($output),
                ]);

                return ApiResponse::error('Database restoration failed: '.$output, [], 500, 'RESTORE_FAILED');
            }

            AuditLogger::log('backup_restored', 'SystemBackup', null, [], [
                'filename' => $safeFilename,
            ]);

            return ApiResponse::success([
                'restored_file' => $safeFilename,
                'restored_at' => now()->toIso8601String(),
                'output' => trim($output),
            ], 'Database restored successfully from backup snapshot');
        } catch (Throwable $e) {
            Log::error('Database snapshot restoration threw an exception.', [
                'filename' => $safeFilename,
                'exception' => $e,
            ]);

            return ApiResponse::error('Database restore error: '.$e->getMessage(), [], 500, 'RESTORE_FAILED');
        }
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'backup_file' => 'required|file|max:102400', // 100MB max
        ]);

        $uploadedFile = $request->file('backup_file');
        $origName = $uploadedFile->getClientOriginalName();
        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $origName);

        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if (! in_array($ext, ['sql', 'sqlite', 'gz', 'enc'], true)) {
            return ApiResponse::error('Invalid backup format. Only .sql, .sqlite, .gz, and .enc archives are allowed.', [], 422, 'UPLOAD_INVALID');
        }

        $tempPath = $uploadedFile->getRealPath() ?: $uploadedFile->getPathname();
        $isEncrypted = ($tempPath && $this->encryptionService->isEncrypted($tempPath)) || $ext === 'enc';

        if ($isEncrypted) {
            if (! $tempPath || ! $this->encryptionService->verifyIntegrity($tempPath)) {
                return ApiResponse::error(
                    'Encrypted backup archive failed integrity verification. Ensure the file is intact and matches this server APP_KEY.',
                    [],
                    422,
                    'UPLOAD_INVALID_ENCRYPTED'
                );
            }
        } elseif ($ext === 'gz' && $tempPath) {
            $handle = @fopen($tempPath, 'rb');
            $magic = $handle ? fread($handle, 2) : '';
            if ($handle) {
                fclose($handle);
            }
            if ($magic !== "\x1f\x8b") {
                return ApiResponse::error('Uploaded .gz file is not a valid gzip archive.', [], 422, 'UPLOAD_INVALID_GZIP');
            }
        }

        $dir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->getBackupDirectory());
        $finalFilename = 'upload_'.date('Y-m-d_His').'_'.$safeName;
        $savedPath = $dir.DIRECTORY_SEPARATOR.$finalFilename;

        if (! $tempPath || ! @copy($tempPath, $savedPath)) {
            $uploadedFile->move($dir, $finalFilename);
        } else {
            @chmod($savedPath, 0600);
            if (! app()->runningUnitTests() && is_uploaded_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        $sizeBytes = File::size($savedPath);

        AuditLogger::log('backup_uploaded', 'SystemBackup', null, [], [
            'filename' => $finalFilename,
            'is_encrypted' => $isEncrypted,
            'size_bytes' => $sizeBytes,
        ]);

        return ApiResponse::success([
            'filename' => $finalFilename,
            'size_bytes' => $sizeBytes,
            'size_formatted' => $this->formatBytes($sizeBytes),
            'created_at' => now()->toIso8601String(),
            'extension' => $ext,
            'is_encrypted' => $isEncrypted,
            'is_valid' => true,
            'sha256' => hash_file('sha256', $savedPath) ?: null,
        ], 'Backup file uploaded and verified successfully');
    }

    public function emailSchedule(ScheduledBackupEmailService $service): JsonResponse
    {
        return ApiResponse::success($service->getConfig(), 'Backup email schedule retrieved successfully');
    }

    public function updateEmailSchedule(Request $request, ScheduledBackupEmailService $service): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => 'sometimes|boolean',
            'recipient' => 'sometimes|nullable|email|max:255',
            'weekly_enabled' => 'sometimes|boolean',
            'weekly_day' => 'sometimes|integer|between:0,6',
            'monthly_enabled' => 'sometimes|boolean',
            'monthly_day' => 'sometimes|integer|between:1,28',
            'time' => ['sometimes', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'max_attachment_mb' => 'sometimes|integer|between:1,18',
            'retention_count' => 'sometimes|integer|between:3,60',
        ]);

        $config = $service->updateConfig($validated);

        return ApiResponse::success($config, 'Backup email schedule updated successfully');
    }

    public function emailNow(Request $request, ScheduledBackupEmailService $service): JsonResponse
    {
        $validated = $request->validate([
            'filename' => 'nullable|string|max:180',
            'recipient' => 'nullable|email|max:255',
            'cadence' => 'nullable|string|in:manual,weekly,monthly',
        ]);

        try {
            $result = $service->generateAndEmail(
                cadence: (string) ($validated['cadence'] ?? 'manual'),
                overrideRecipient: $validated['recipient'] ?? null,
                existingFilename: $validated['filename'] ?? null,
            );

            return ApiResponse::success($result, 'Encrypted backup emailed to Super Admin inbox');
        } catch (Throwable $e) {
            $statusCode = str_contains($e->getMessage(), 'recipient') || str_contains($e->getMessage(), 'not found') ? 422 : 500;

            return ApiResponse::error('Backup email delivery failed: '.$e->getMessage(), [], $statusCode, 'BACKUP_EMAIL_FAILED');
        }
    }

    public function download(string $filename, Request $request): StreamedResponse|BinaryFileResponse|JsonResponse
    {
        $safeFilename = basename($filename);
        $dir = $this->getBackupDirectory();
        $filePath = $dir.DIRECTORY_SEPARATOR.$safeFilename;

        if (! File::exists($filePath)) {
            return ApiResponse::error("Backup file not found: {$safeFilename}", [], 404, 'RESOURCE_NOT_FOUND');
        }

        $isEncrypted = $this->encryptionService->isEncrypted($filePath);
        $wantsDecrypted = $request->boolean('decrypt');

        AuditLogger::log('backup_downloaded', 'SystemBackup', null, [], [
            'filename' => $safeFilename,
            'decrypted' => (bool) ($isEncrypted && $wantsDecrypted),
        ]);

        if ($isEncrypted && $wantsDecrypted) {
            $decryptedFilename = preg_replace('/\.enc$/i', '', $safeFilename);
            $tempDir = $dir.DIRECTORY_SEPARATOR.'.tmp';
            if (! File::isDirectory($tempDir)) {
                File::makeDirectory($tempDir, 0700, true);
            }
            $tempDecrypted = $tempDir.DIRECTORY_SEPARATOR.'tmp_dec_'.uniqid().'_'.$decryptedFilename;

            try {
                $this->encryptionService->decryptFile($filePath, $tempDecrypted);

                return response()->streamDownload(function () use ($tempDecrypted) {
                    try {
                        $stream = fopen($tempDecrypted, 'rb');
                        if ($stream !== false) {
                            fpassthru($stream);
                            fclose($stream);
                        }
                    } finally {
                        if (file_exists($tempDecrypted)) {
                            @unlink($tempDecrypted);
                        }
                    }
                }, $decryptedFilename, [
                    'Content-Type' => 'application/octet-stream',
                    'Content-Length' => (string) File::size($tempDecrypted),
                    'X-Backup-Encrypted' => '0',
                ]);
            } catch (Throwable $e) {
                if (file_exists($tempDecrypted)) {
                    @unlink($tempDecrypted);
                }

                return ApiResponse::error('Failed decrypting backup for download: '.$e->getMessage(), [], 500, 'DECRYPT_FAILED');
            }
        }

        return response()->streamDownload(function () use ($filePath) {
            $stream = fopen($filePath, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
        }, $safeFilename, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) File::size($filePath),
            'X-Backup-Encrypted' => $isEncrypted ? '1' : '0',
        ]);
    }

    public function destroy(string $filename): JsonResponse
    {
        $safeFilename = basename($filename);
        $dir = $this->getBackupDirectory();
        $filePath = $dir.DIRECTORY_SEPARATOR.$safeFilename;

        if (! File::exists($filePath)) {
            return ApiResponse::error("Backup file not found: {$safeFilename}", [], 404, 'RESOURCE_NOT_FOUND');
        }

        File::delete($filePath);
        AuditLogger::log('backup_deleted', 'SystemBackup', null, [], ['filename' => $safeFilename]);

        return ApiResponse::success([
            'deleted_file' => $safeFilename,
        ], 'Backup file deleted successfully');
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2).' KB';
        }
        if ($bytes < 1073741824) {
            return round($bytes / 1048576, 2).' MB';
        }

        return round($bytes / 1073741824, 2).' GB';
    }
}
