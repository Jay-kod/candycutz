<?php

declare(strict_types=1);

namespace App\Domain\Notification\Mail;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://api.brevo.com/v3',
        private readonly ?TransportInterface $smtpFallback = null,
        private readonly string $defaultFromAddress = '',
        private readonly string $defaultFromName = 'CandyCutz',
    ) {
        parent::__construct();
    }

    public static function createSmtpFallback(
        string $host,
        int $port,
        string $username,
        string $password
    ): ?EsmtpTransport {
        $trimmedHost = trim($host);
        $trimmedUsername = trim($username);

        if ($trimmedHost === '' || $trimmedHost === '127.0.0.1' || $port < 1 || $trimmedUsername === '' || $password === '') {
            return null;
        }

        // Port 465 uses implicit TLS; port 587 uses STARTTLS automatically in EsmtpTransport.
        $transport = new EsmtpTransport($trimmedHost, $port, $port === 465);
        $transport->setUsername($trimmedUsername);
        $transport->setPassword($password);

        return $transport;
    }

    protected function doSend(SentMessage $message): void
    {
        $originalMessage = $message->getOriginalMessage();
        if (! $originalMessage instanceof \Symfony\Component\Mime\Message) {
            throw new RuntimeException('Brevo API transport only supports Symfony Mime Message instances.');
        }

        $email = MessageConverter::toEmail($originalMessage);
        $trimmedKey = trim($this->apiKey);

        if ($trimmedKey !== '') {
            try {
                $this->sendViaApi($email, $trimmedKey, $message);

                return;
            } catch (\Throwable $apiException) {
                if ($this->smtpFallback === null) {
                    throw $apiException;
                }

                Log::warning('Brevo HTTP API send failed; falling back to SMTP relay', [
                    'error' => $apiException->getMessage(),
                ]);

                try {
                    $this->smtpFallback->send($message->getOriginalMessage(), $message->getEnvelope());

                    return;
                } catch (\Throwable $smtpException) {
                    throw new RuntimeException(
                        "Brevo API failed ({$apiException->getMessage()}) and SMTP fallback failed ({$smtpException->getMessage()}).",
                        0,
                        $smtpException
                    );
                }
            }
        }

        if ($this->smtpFallback !== null) {
            $this->smtpFallback->send($message->getOriginalMessage(), $message->getEnvelope());

            return;
        }

        throw new RuntimeException('Brevo API key or SMTP fallback credentials must be configured before sending email.');
    }

    private function sendViaApi(Email $email, string $apiKey, SentMessage $sentMessage): void
    {
        $fromAddresses = $email->getFrom();
        $senderAddress = $fromAddresses[0] ?? ($this->defaultFromAddress !== ''
            ? new Address($this->defaultFromAddress, $this->defaultFromName)
            : null);

        if (! $senderAddress) {
            throw new RuntimeException('Sender email address is required for Brevo delivery.');
        }

        $to = $this->formatAddresses($email->getTo());
        if ($to === []) {
            throw new RuntimeException('At least one recipient email address is required.');
        }

        $payload = [
            'sender' => array_filter([
                'email' => $senderAddress->getAddress(),
                'name' => $senderAddress->getName() ?: $this->defaultFromName,
            ], static fn ($value) => $value !== null && $value !== ''),
            'to' => $to,
            'subject' => (string) ($email->getSubject() ?? ''),
        ];

        $cc = $this->formatAddresses($email->getCc());
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = $this->formatAddresses($email->getBcc());
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyTo = $this->formatAddresses($email->getReplyTo());
        if ($replyTo !== []) {
            $payload['replyTo'] = $replyTo[0];
        }

        $htmlBody = $email->getHtmlBody();
        if (is_string($htmlBody) && $htmlBody !== '') {
            $payload['htmlContent'] = $htmlBody;
        }

        $textBody = $email->getTextBody();
        if (is_string($textBody) && $textBody !== '') {
            $payload['textContent'] = $textBody;
        }

        if (! isset($payload['htmlContent']) && ! isset($payload['textContent'])) {
            $payload['textContent'] = ' ';
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'name' => $attachment->getFilename() ?: 'attachment',
                'content' => base64_encode($attachment->getBody()),
            ];
        }
        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $endpoint = rtrim($this->baseUrl, '/').'/smtp/email';
        $response = Http::withHeaders([
            'api-key' => $apiKey,
            'Accept' => 'application/json',
        ])
            ->timeout(15)
            ->post($endpoint, $payload);

        if (! $response->successful()) {
            $providerMessage = $response->json('message') ?? $response->json('code') ?? $response->body();
            $providerMessage = is_string($providerMessage) && trim($providerMessage) !== ''
                ? trim($providerMessage)
                : "HTTP {$response->status()}";

            throw new RuntimeException("Brevo API error ({$response->status()}): {$providerMessage}");
        }

        $messageId = $response->json('messageId');
        $originalMessage = $sentMessage->getOriginalMessage();
        if (is_string($messageId) && $messageId !== '' && $originalMessage instanceof \Symfony\Component\Mime\Message) {
            $originalMessage->getHeaders()->addTextHeader('X-Brevo-Message-Id', $messageId);
        }
    }

    /**
     * @param  Address[]  $addresses
     * @return array<int, array<string, string>>
     */
    private function formatAddresses(array $addresses): array
    {
        return array_values(array_map(static function (Address $address): array {
            $entry = ['email' => $address->getAddress()];
            if ($address->getName() !== '') {
                $entry['name'] = $address->getName();
            }

            return $entry;
        }, $addresses));
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
