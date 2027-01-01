<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ScheduledBackupMail extends Mailable
{
    public function __construct(
        public readonly string $cadence,
        public readonly string $filename,
        public readonly string $sizeFormatted,
        public readonly int $sizeBytes,
        public readonly string $sha256,
        public readonly string $createdAtDisplay,
        public readonly string $driver,
        public readonly int $tablesCount,
        public readonly int $usersCount,
        public readonly bool $attachFile,
        public readonly ?string $filePath,
        public readonly int $maxAttachmentMb,
        public readonly string $restorePortalUrl,
    ) {}

    public function envelope(): Envelope
    {
        $cadenceLabel = match ($this->cadence) {
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            default => 'On-Demand',
        };

        return new Envelope(
            subject: "[CandyCutz {$cadenceLabel} Backup] {$this->createdAtDisplay}",
        );
    }

    public function content(): Content
    {
        $cadenceLabel = match ($this->cadence) {
            'weekly' => 'Weekly Scheduled Backup',
            'monthly' => 'Monthly Scheduled Backup',
            default => 'On-Demand Snapshot Backup',
        };

        return new Content(
            view: 'mail.scheduled-backup',
            with: [
                'cadenceLabel' => $cadenceLabel,
            ],
        );
    }

    /**
     * Attach the encrypted backup archive when within the safe attachment threshold.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->attachFile || ! $this->filePath || ! is_file($this->filePath)) {
            return [];
        }

        return [
            Attachment::fromPath($this->filePath)
                ->as($this->filename)
                ->withMime('application/octet-stream'),
        ];
    }
}
