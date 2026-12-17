<?php

declare(strict_types=1);

namespace App\Domain\Notification\Services;

use App\Domain\Notification\Mail\BrevoApiTransport;
use App\Models\Setting;
use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class BrevoApiClient
{
    public function send(string $recipient, string $subject, string $htmlContent): void
    {
        $settings = Setting::query()
            ->whereIn('key', [
                'brevo_api_key',
                'mail_host',
                'mail_port',
                'mail_username',
                'mail_password',
                'mail_from',
                'mail_from_name',
            ])
            ->get()
            ->pluck('value', 'key');

        $apiKey = trim((string) ($settings['brevo_api_key'] ?? config('services.brevo.key') ?? ''));
        $host = trim((string) ($settings['mail_host'] ?? config('mail.mailers.smtp.host') ?? 'smtp-relay.brevo.com'));
        $port = (int) ($settings['mail_port'] ?? config('mail.mailers.smtp.port') ?? 587);
        $username = trim((string) ($settings['mail_username'] ?? config('mail.mailers.smtp.username') ?? ''));
        $password = (string) ($settings['mail_password'] ?? config('mail.mailers.smtp.password') ?? '');
        $senderEmail = trim((string) ($settings['mail_from'] ?? config('mail.from.address') ?? ''));
        $senderName = trim((string) ($settings['mail_from_name'] ?? config('mail.from.name') ?? 'CandyCutz')) ?: 'CandyCutz';

        $smtpFallback = BrevoApiTransport::createSmtpFallback($host, $port, $username, $password);

        if ($senderEmail === '' || ($apiKey === '' && $smtpFallback === null)) {
            throw new RuntimeException('Brevo API key (or SMTP host, port, login, and password) and sender email must be configured.');
        }

        $transport = new BrevoApiTransport(
            apiKey: $apiKey,
            baseUrl: (string) config('services.brevo.base_url', 'https://api.brevo.com/v3'),
            smtpFallback: $smtpFallback,
            defaultFromAddress: $senderEmail,
            defaultFromName: $senderName,
        );

        $email = (new Email)
            ->from(new Address($senderEmail, $senderName))
            ->to($recipient)
            ->subject($subject)
            ->html($htmlContent);

        (new Mailer($transport))->send($email);
    }
}
