<?php

declare(strict_types=1);

namespace App\Domain\Notification\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Hydrates runtime Brevo HTTP API, SMTP fallback, and legacy mail settings from persisted database config.
 */
class BrevoMailConfigurator
{
    /**
     * Apply saved Brevo API key, SMTP fallback settings, and sender defaults to Laravel's mail manager.
     */
    public static function hydrate(bool $forceBrevoMailer = false, bool $allowInTests = false): void
    {
        if (app()->runningUnitTests() && ! $allowInTests) {
            return;
        }

        try {
            $loadSettings = static function (): array {
                return Setting::query()
                    ->whereIn('key', [
                        'brevo_api_key',
                        'resend_api_key',
                        'mail_host',
                        'mail_port',
                        'mail_username',
                        'mail_password',
                        'mail_from',
                        'mail_from_name',
                    ])
                    ->get()
                    ->pluck('value', 'key')
                    ->all();
            };

            /** @var array<string, mixed> $settings */
            $settings = $allowInTests
                ? $loadSettings()
                : Cache::remember('mail:runtime_config', 300, $loadSettings);

            self::apply($settings, $forceBrevoMailer);
        } catch (\Throwable) {
            // Keep resilient if database connection or settings table is unavailable
        }
    }

    /**
     * Apply an explicit mail settings array (also usable inside feature tests).
     *
     * @param  array<string, mixed>  $settings
     */
    public static function apply(array $settings, bool $forceBrevoMailer = false): void
    {
        $brevoKey = trim((string) ($settings['brevo_api_key'] ?? config('services.brevo.key') ?? ''));
        if ($brevoKey !== '') {
            config([
                'services.brevo.key' => $brevoKey,
                'mail.mailers.brevo.key' => $brevoKey,
            ]);
        }

        $resendKey = trim((string) ($settings['resend_api_key'] ?? config('services.resend.key') ?? ''));
        if ($resendKey !== '') {
            config([
                'services.resend.key' => $resendKey,
                'mail.mailers.resend.key' => $resendKey,
            ]);
        }

        $smtpHost = trim((string) ($settings['mail_host'] ?? config('mail.mailers.smtp.host') ?? ''));
        $smtpPort = (int) ($settings['mail_port'] ?? config('mail.mailers.smtp.port') ?? 587);
        $smtpUsername = trim((string) ($settings['mail_username'] ?? config('mail.mailers.smtp.username') ?? ''));
        $smtpPassword = (string) ($settings['mail_password'] ?? config('mail.mailers.smtp.password') ?? '');

        $hasSmtpFallback = $smtpHost !== ''
            && $smtpHost !== '127.0.0.1'
            && $smtpPort > 0
            && $smtpUsername !== ''
            && $smtpPassword !== '';

        if ($smtpHost !== '' && $smtpHost !== '127.0.0.1') {
            config([
                'mail.mailers.smtp.host' => $smtpHost,
                'mail.mailers.smtp.port' => $smtpPort > 0 ? $smtpPort : 587,
                'mail.mailers.smtp.scheme' => $smtpPort === 465 ? 'smtps' : null,
            ]);
        }
        if ($smtpUsername !== '') {
            config(['mail.mailers.smtp.username' => $smtpUsername]);
        }
        if ($smtpPassword !== '') {
            config(['mail.mailers.smtp.password' => $smtpPassword]);
        }

        if (! empty($settings['mail_from'])) {
            config(['mail.from.address' => (string) $settings['mail_from']]);
        }

        if (! empty($settings['mail_from_name'])) {
            config(['mail.from.name' => (string) $settings['mail_from_name']]);
        }

        $defaultMailer = (string) config('mail.default');
        if ($brevoKey !== '' || $hasSmtpFallback) {
            if ($forceBrevoMailer || in_array($defaultMailer, ['log', 'smtp', 'brevo', 'resend', ''], true)) {
                config(['mail.default' => 'brevo']);
            }
        } elseif ($resendKey !== '') {
            if ($forceBrevoMailer || in_array($defaultMailer, ['log', 'smtp', ''], true)) {
                config(['mail.default' => 'resend']);
            }
        }

        if (app()->bound('mail.manager')) {
            Mail::purge('brevo');
            Mail::purge('smtp');
            Mail::purge('resend');
        }
    }

    public static function hasSmtpFallbackConfigured(): bool
    {
        $host = trim((string) config('mail.mailers.smtp.host'));
        $port = (int) config('mail.mailers.smtp.port');
        $username = trim((string) config('mail.mailers.smtp.username'));
        $password = (string) config('mail.mailers.smtp.password');

        return $host !== ''
            && $host !== '127.0.0.1'
            && $port > 0
            && $username !== ''
            && $password !== '';
    }
}
