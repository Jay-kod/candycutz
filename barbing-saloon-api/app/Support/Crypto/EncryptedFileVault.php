<?php

declare(strict_types=1);

namespace App\Support\Crypto;

use App\Domain\Shared\Services\BackupEncryptionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EncryptedFileVault
{
    public function __construct(
        private readonly BackupEncryptionService $encryptionService,
    ) {}

    public function storeUploadedEncrypted(UploadedFile $file, string $relativePath, string $disk = 'local'): string
    {
        $sourcePath = $file->getRealPath();
        if (! is_string($sourcePath) || $sourcePath === '' || ! is_file($sourcePath)) {
            $stored = Storage::disk($disk)->putFileAs(
                dirname($relativePath),
                $file,
                basename($relativePath)
            );
            if (! is_string($stored)) {
                throw new RuntimeException('Failed reading uploaded file for encrypted vault.');
            }
            $this->encryptStoredFile($stored, $disk);

            return $stored;
        }

        $targetPath = Storage::disk($disk)->path($relativePath);
        $this->encryptionService->encryptFile($sourcePath, $targetPath);

        return $relativePath;
    }

    public function encryptStoredFile(string $relativePath, string $disk = 'local'): void
    {
        if (! Storage::disk($disk)->exists($relativePath)) {
            return;
        }

        $fullPath = Storage::disk($disk)->path($relativePath);
        if ($this->encryptionService->isEncrypted($fullPath)) {
            return;
        }

        $tmpPath = $fullPath.'.enc.tmp';
        $this->encryptionService->encryptFile($fullPath, $tmpPath);
        if (! @rename($tmpPath, $fullPath)) {
            @unlink($tmpPath);
            throw new RuntimeException("Failed replacing file with encrypted payload: {$relativePath}");
        }
        @chmod($fullPath, 0600);
    }

    public function readDecryptedBytes(string $relativePath, string $disk = 'local'): string
    {
        if (! Storage::disk($disk)->exists($relativePath)) {
            throw new RuntimeException("Vault file not found: {$relativePath}");
        }

        $fullPath = Storage::disk($disk)->path($relativePath);
        if (! $this->encryptionService->isEncrypted($fullPath)) {
            $raw = file_get_contents($fullPath);
            if ($raw === false) {
                throw new RuntimeException("Failed reading file: {$relativePath}");
            }

            return $raw;
        }

        $tempDecrypted = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cc_dec_'.bin2hex(random_bytes(8)).'.bin';
        try {
            $this->encryptionService->decryptFile($fullPath, $tempDecrypted);
            $bytes = file_get_contents($tempDecrypted);
            if ($bytes === false) {
                throw new RuntimeException('Failed reading decrypted file bytes.');
            }

            return $bytes;
        } finally {
            if (file_exists($tempDecrypted)) {
                @unlink($tempDecrypted);
            }
        }
    }

    public function isEncrypted(string $relativePath, string $disk = 'local'): bool
    {
        if (! Storage::disk($disk)->exists($relativePath)) {
            return false;
        }

        return $this->encryptionService->isEncrypted(Storage::disk($disk)->path($relativePath));
    }
}
