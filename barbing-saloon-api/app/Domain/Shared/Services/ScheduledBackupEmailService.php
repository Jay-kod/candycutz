<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Domain\Notification\Services\ResendMailConfigurator;
use App\Mail\ScheduledBackupMail;
use App\Models\Setting;
use App\Models\User;
use App\Support\Errors\ErrorReporter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use RuntimeException;
use Throwable;

/**
 * Manages scheduled Weekly & Monthly encrypted backup emails and crash-recovery metadata.
 */
class ScheduledBackupEmailService
{
    public const CACHE_KEY = 'backup_email_schedule_config';

    public const DEFAULT_WEEKLY_DAY = 0; // Sunday

    public const DEFAULT_MONTHLY_DAY = 1; // 1st of month

    public const DEFAULT_TIME = '02:00';

    public const DEFAULT_MAX_ATTACHMENT_MB = 12;

    public const DEFAULT_RETENTION_COUNT = 14;

    private const SETTING_KEYS = [
        'backup_email_enabled',
        'backup_email_recipient',
        'backup_email_weekly_enabled',
        'backup_email_weekly_day',
        'backup_email_monthly_enabled',
        'backup_email_monthly_day',
        'backup_email_time',
        'backup_email_max_attachment_mb',
        'backup_email_retention_count',
        'backup_email_last_sent_at',
        'backup_email_last_cadence',
        'backup_email_last_filename',
        'backup_email_last_status',
        'backup_email_last_error',
        'backup_email_last_recipient',
        'backup_email_last_sha256',
        'backup_email_last_attached',
        'backup_email_last_weekly_window',
        'backup_email_last_monthly_window',
    ];

    /**
     * Resolve the default Super Admin email address from the database.
     */
    public function resolveDefaultRecipient(): ?string
    {
        try {
            $superAdminEmail = User::query()
                ->where('role', 'super_admin')
                ->orderBy('id')
                ->value('email');

            if (is_string($superAdminEmail) && filter_var(trim($superAdminEmail), FILTER_VALIDATE_EMAIL)) {
                return trim($superAdminEmail);
            }
        } catch (Throwable) {
            // Fall through when DB is unavailable
        }

        $fromEmail = (string) config('mail.from.address', '');
        if ($fromEmail !== '' && ! str_contains($fromEmail, 'yourdomain.com') && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return $fromEmail;
        }

        return null;
    }

    /**
     * Load the persisted scheduled backup email configuration and telemetry.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $raw = Cache::remember(self::CACHE_KEY, 300, function (): array {
            return Setting::query()
                ->whereIn('key', self::SETTING_KEYS)
                ->pluck('value', 'key')
                ->toArray();
        });

        $defaultRecipient = $this->resolveDefaultRecipient();
        $savedRecipient = trim((string) ($raw['backup_email_recipient'] ?? ''));
        $recipient = filter_var($savedRecipient, FILTER_VALIDATE_EMAIL) ? $savedRecipient : ($defaultRecipient ?? '');

        $enabled = $this->parseBool($raw['backup_email_enabled'] ?? '1', true);
        $weeklyEnabled = $this->parseBool($raw['backup_email_weekly_enabled'] ?? '1', true);
        $monthlyEnabled = $this->parseBool($raw['backup_email_monthly_enabled'] ?? '1', true);
        $weeklyDay = $this->clampInt($raw['backup_email_weekly_day'] ?? self::DEFAULT_WEEKLY_DAY, 0, 6);
        $monthlyDay = $this->clampInt($raw['backup_email_monthly_day'] ?? self::DEFAULT_MONTHLY_DAY, 1, 28);
        $time = $this->sanitizeTime((string) ($raw['backup_email_time'] ?? self::DEFAULT_TIME));
        $maxAttachmentMb = $this->clampInt($raw['backup_email_max_attachment_mb'] ?? self::DEFAULT_MAX_ATTACHMENT_MB, 1, 18);
        $retentionCount = $this->clampInt($raw['backup_email_retention_count'] ?? self::DEFAULT_RETENTION_COUNT, 3, 60);

        $timezone = SalonClock::timezone();
        $now = SalonClock::now();

        return [
            'enabled' => $enabled,
            'recipient' => $recipient,
            'default_super_admin_email' => $defaultRecipient,
            'weekly_enabled' => $weeklyEnabled,
            'weekly_day' => $weeklyDay,
            'monthly_enabled' => $monthlyEnabled,
            'monthly_day' => $monthlyDay,
            'time' => $time,
            'max_attachment_mb' => $maxAttachmentMb,
            'retention_count' => $retentionCount,
            'timezone' => $timezone,
            'next_weekly_run' => $enabled && $weeklyEnabled ? $this->computeNextWeeklyRun($now, $weeklyDay, $time)->toIso8601String() : null,
            'next_monthly_run' => $enabled && $monthlyEnabled ? $this->computeNextMonthlyRun($now, $monthlyDay, $time)->toIso8601String() : null,
            'last_delivery' => [
                'sent_at' => $raw['backup_email_last_sent_at'] ?? null,
                'cadence' => $raw['backup_email_last_cadence'] ?? null,
                'filename' => $raw['backup_email_last_filename'] ?? null,
                'status' => $raw['backup_email_last_status'] ?? null,
                'error' => $raw['backup_email_last_error'] ?? null,
                'recipient' => $raw['backup_email_last_recipient'] ?? null,
                'sha256' => $raw['backup_email_last_sha256'] ?? null,
                'attached' => isset($raw['backup_email_last_attached']) ? $this->parseBool($raw['backup_email_last_attached'], true) : null,
            ],
        ];
    }

    /**
     * Persist updated schedule preferences and clear cached config.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateConfig(array $data): array
    {
        $mappings = [
            'enabled' => fn (mixed $v): string => $v ? '1' : '0',
            'recipient' => fn (mixed $v): string => trim((string) ($v ?? '')),
            'weekly_enabled' => fn (mixed $v): string => $v ? '1' : '0',
            'weekly_day' => fn (mixed $v): string => (string) $this->clampInt($v, 0, 6),
            'monthly_enabled' => fn (mixed $v): string => $v ? '1' : '0',
            'monthly_day' => fn (mixed $v): string => (string) $this->clampInt($v, 1, 28),
            'time' => fn (mixed $v): string => $this->sanitizeTime((string) $v),
            'max_attachment_mb' => fn (mixed $v): string => (string) $this->clampInt($v, 1, 18),
            'retention_count' => fn (mixed $v): string => (string) $this->clampInt($v, 3, 60),
        ];

        $persisted = [];
        foreach ($mappings as $inputKey => $formatter) {
            if (array_key_exists($inputKey, $data)) {
                $settingKey = 'backup_email_'.$inputKey;
                $value = $formatter($data[$inputKey]);
                Setting::updateOrCreate(
                    ['key' => $settingKey],
                    ['value' => $value, 'group' => 'backup']
                );
                $persisted[$settingKey] = $value;
            }
        }

        Cache::forget(self::CACHE_KEY);

        if ($persisted !== []) {
            AuditLogger::log('backup_email_schedule_updated', 'SystemBackupSchedule', null, [], $persisted);
        }

        return $this->getConfig();
    }

    /**
     * Determine whether a scheduled weekly or monthly backup email is due right now.
     */
    public function isDueNow(string $cadence, ?Carbon $now = null): bool
    {
        if (! in_array($cadence, ['weekly', 'monthly'], true)) {
            return false;
        }

        $config = $this->getConfig();
        if (! $config['enabled']) {
            return false;
        }

        $recipient = trim((string) ($config['recipient'] ?? ''));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $clock = ($now ? $now->copy() : SalonClock::now())->setTimezone($config['timezone']);
        [$hour, $minute] = array_map('intval', explode(':', $config['time']));
        $scheduledToday = $clock->copy()->setTime($hour, $minute, 0);

        if ($cadence === 'weekly') {
            if (! $config['weekly_enabled'] || $clock->dayOfWeek !== (int) $config['weekly_day']) {
                return false;
            }
            if ($clock->lt($scheduledToday)) {
                return false;
            }
            $windowKey = $this->windowStamp('weekly', $clock);

            return Setting::getValue('backup_email_last_weekly_window') !== $windowKey;
        }

        if (! $config['monthly_enabled'] || $clock->day !== (int) $config['monthly_day']) {
            return false;
        }
        if ($clock->lt($scheduledToday)) {
            return false;
        }
        $windowKey = $this->windowStamp('monthly', $clock);

        return Setting::getValue('backup_email_last_monthly_window') !== $windowKey;
    }

    /**
     * Create (or reuse) a compressed encrypted snapshot and email it to the Super Admin inbox.
     *
     * @return array<string, mixed>
     */
    public function generateAndEmail(
        string $cadence = 'manual',
        ?string $overrideRecipient = null,
        ?string $existingFilename = null,
        ?int $maxAttachmentBytesOverride = null
    ): array {
        $config = $this->getConfig();
        $recipient = trim((string) ($overrideRecipient ?: $config['recipient'] ?: ''));

        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('No valid Super Admin recipient email is configured for backup delivery.');
        }

        $cadence = in_array($cadence, ['weekly', 'monthly', 'manual'], true) ? $cadence : 'manual';
        $dir = storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $now = SalonClock::now();
        $driver = DB::connection()->getDriverName();
        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $filename = null;

        try {
            if ($existingFilename !== null && trim($existingFilename) !== '') {
                $filename = basename(trim($existingFilename));
                $filePath = $dir.DIRECTORY_SEPARATOR.$filename;
                if (! File::exists($filePath)) {
                    throw new RuntimeException("Backup archive not found: {$filename}");
                }
            } else {
                $prefix = $cadence === 'manual' ? 'candycutz_backup' : "candycutz_{$cadence}_backup";
                $filename = $prefix.'_'.$now->format('Y-m-d_His_u').'.'.$extension.'.gz.enc';
                $filePath = $dir.DIRECTORY_SEPARATOR.$filename;

                $exitCode = Artisan::call('db:backup', [
                    '--filename' => $filename,
                    '--directory' => $dir,
                    '--compress' => true,
                    '--encrypt' => true,
                ]);
                $output = trim(Artisan::output());

                if ($exitCode !== 0 || ! File::exists($filePath) || File::size($filePath) === 0) {
                    throw new RuntimeException($output !== '' ? $output : 'Compressed encrypted backup generation failed.');
                }
            }

            $sizeBytes = (int) File::size($filePath);
            $sizeFormatted = $this->formatBytes($sizeBytes);
            $sha256 = hash_file('sha256', $filePath) ?: '';
            [$tablesCount, $usersCount] = $this->collectIntegrityMetrics($driver);

            $maxAttachmentBytes = $maxAttachmentBytesOverride ?? ((int) $config['max_attachment_mb'] * 1024 * 1024);
            $attachFile = $sizeBytes > 0 && $sizeBytes <= $maxAttachmentBytes;

            $frontendUrl = rtrim((string) config('app.frontend_url', config('app.url', '')), '/');
            $restorePortalUrl = $frontendUrl !== '' ? "{$frontendUrl}/superadmin/backups" : '/superadmin/backups';
            $createdAtDisplay = $now->format('M d, Y H:i T');

            ResendMailConfigurator::hydrate(true);

            $mailable = new ScheduledBackupMail(
                cadence: $cadence,
                filename: $filename,
                sizeFormatted: $sizeFormatted,
                sizeBytes: $sizeBytes,
                sha256: $sha256,
                createdAtDisplay: $createdAtDisplay,
                driver: $driver,
                tablesCount: $tablesCount,
                usersCount: $usersCount,
                attachFile: $attachFile,
                filePath: $attachFile ? $filePath : null,
                maxAttachmentMb: (int) $config['max_attachment_mb'],
                restorePortalUrl: $restorePortalUrl,
            );

            $pendingMail = Mail::to($recipient);
            if (Mail::getFacadeRoot() instanceof MailFake) {
                $pendingMail->send($mailable);
            } else {
                $pendingMail->sendNow($mailable);
            }

            $deliveryStatus = $attachFile ? 'sent_attached' : 'sent_link_only';
            $this->recordDeliveryTelemetry([
                'backup_email_last_sent_at' => $now->toIso8601String(),
                'backup_email_last_cadence' => $cadence,
                'backup_email_last_filename' => $filename,
                'backup_email_last_status' => $deliveryStatus,
                'backup_email_last_error' => '',
                'backup_email_last_recipient' => $recipient,
                'backup_email_last_sha256' => $sha256,
                'backup_email_last_attached' => $attachFile ? '1' : '0',
            ]);

            if ($cadence === 'weekly') {
                Setting::updateOrCreate(
                    ['key' => 'backup_email_last_weekly_window'],
                    ['value' => $this->windowStamp('weekly', $now), 'group' => 'backup']
                );
            } elseif ($cadence === 'monthly') {
                Setting::updateOrCreate(
                    ['key' => 'backup_email_last_monthly_window'],
                    ['value' => $this->windowStamp('monthly', $now), 'group' => 'backup']
                );
            }

            if (in_array($cadence, ['weekly', 'monthly'], true) && $existingFilename === null) {
                $this->pruneOldScheduledBackups($dir, $cadence, (int) $config['retention_count']);
            }

            Cache::forget(self::CACHE_KEY);

            AuditLogger::log('backup_emailed', 'SystemBackup', null, [], [
                'cadence' => $cadence,
                'filename' => $filename,
                'recipient' => $recipient,
                'size_bytes' => $sizeBytes,
                'sha256' => $sha256,
                'attached' => $attachFile,
                'status' => $deliveryStatus,
            ]);

            return [
                'cadence' => $cadence,
                'filename' => $filename,
                'recipient' => $recipient,
                'size_bytes' => $sizeBytes,
                'size_formatted' => $sizeFormatted,
                'sha256' => $sha256,
                'attached' => $attachFile,
                'status' => $deliveryStatus,
                'sent_at' => $now->toIso8601String(),
                'tables_count' => $tablesCount,
                'users_count' => $usersCount,
            ];
        } catch (Throwable $e) {
            $this->recordDeliveryTelemetry([
                'backup_email_last_sent_at' => $now->toIso8601String(),
                'backup_email_last_cadence' => $cadence,
                'backup_email_last_filename' => (string) ($filename ?? ''),
                'backup_email_last_status' => 'failed',
                'backup_email_last_error' => mb_substr($e->getMessage(), 0, 500),
                'backup_email_last_recipient' => $recipient,
                'backup_email_last_attached' => '0',
            ]);
            Cache::forget(self::CACHE_KEY);

            Log::error('Scheduled backup email delivery failed.', [
                'cadence' => $cadence,
                'filename' => $filename,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);

            try {
                app(ErrorReporter::class)->report($e);
            } catch (Throwable) {
                // Keep original exception
            }

            AuditLogger::log('backup_email_failed', 'SystemBackup', null, [], [
                'cadence' => $cadence,
                'filename' => $filename,
                'recipient' => $recipient,
                'error' => mb_substr($e->getMessage(), 0, 300),
            ]);

            throw $e;
        }
    }

    private function windowStamp(string $cadence, Carbon $clock): string
    {
        return $cadence === 'weekly'
            ? $clock->format('o-\WW')
            : $clock->format('Y-m');
    }

    private function computeNextWeeklyRun(Carbon $now, int $targetDow, string $time): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $candidate = $now->copy()->setTime($hour, $minute, 0);
        $diff = ($targetDow - $candidate->dayOfWeek + 7) % 7;
        $candidate->addDays($diff);

        $alreadySentThisWeek = Setting::getValue('backup_email_last_weekly_window') === $this->windowStamp('weekly', $candidate);
        if ($candidate->lte($now) || $alreadySentThisWeek) {
            $candidate->addWeek();
        }

        return $candidate;
    }

    private function computeNextMonthlyRun(Carbon $now, int $targetDay, string $time): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $candidate = $now->copy()->day($targetDay)->setTime($hour, $minute, 0);

        $alreadySentThisMonth = Setting::getValue('backup_email_last_monthly_window') === $this->windowStamp('monthly', $candidate);
        if ($candidate->lte($now) || $alreadySentThisMonth) {
            $candidate->addMonthNoOverflow()->day($targetDay);
        }

        return $candidate;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function collectIntegrityMetrics(string $driver): array
    {
        try {
            $tables = $driver === 'sqlite'
                ? DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")
                : DB::select('SHOW TABLES');
            $usersCount = (int) DB::table('users')->count();

            return [count($tables), $usersCount];
        } catch (Throwable) {
            return [0, 0];
        }
    }

    /**
     * @param  array<string, string>  $pairs
     */
    private function recordDeliveryTelemetry(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            try {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'group' => 'backup']
                );
            } catch (Throwable) {
                // Non-fatal telemetry write failure
            }
        }
    }

    private function pruneOldScheduledBackups(string $dir, string $cadence, int $keep): void
    {
        $pattern = $dir.DIRECTORY_SEPARATOR."candycutz_{$cadence}_backup_*";
        $matches = glob($pattern) ?: [];
        if (count($matches) <= $keep) {
            return;
        }

        usort($matches, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        foreach (array_slice($matches, $keep) as $staleFile) {
            if (is_file($staleFile)) {
                @unlink($staleFile);
            }
        }
    }

    private function sanitizeTime(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $trimmed)) {
            return $trimmed;
        }

        return self::DEFAULT_TIME;
    }

    private function clampInt(mixed $value, int $min, int $max): int
    {
        return max($min, min($max, (int) $value));
    }

    private function parseBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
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
