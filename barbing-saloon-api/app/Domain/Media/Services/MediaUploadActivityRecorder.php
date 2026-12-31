<?php

declare(strict_types=1);

namespace App\Domain\Media\Services;

use App\Domain\Notification\NotificationDispatcher;
use App\Domain\Shared\Services\AuditLogger;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class MediaUploadActivityRecorder
{
    public function recordUpload(
        ?User $actor,
        string $contextLabel,
        ?Model $target = null,
        ?string $targetLabel = null,
        ?UploadedFile $file = null,
        ?string $actionUrl = '/superadmin/audit-logs',
    ): void {
        $user = $actor ?? auth()->user();
        if (! $user instanceof User) {
            return;
        }

        $roleValue = $user->role instanceof \BackedEnum ? (string) $user->role->value : (string) ($user->role ?? 'customer');
        $roleLabel = match ($roleValue) {
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'barber' => 'Barber',
            default => 'Customer',
        };

        $actorName = trim((string) ($user->name ?: 'User'));
        $identifier = trim((string) ($user->username ?: $user->email ?: "User #{$user->id}"));
        $sizeBytes = $file?->getSize();
        $origKb = is_int($sizeBytes) && $sizeBytes > 0 ? max(1, (int) round($sizeBytes / 1024)) : null;
        $mimeType = $file?->getMimeType();

        AuditLogger::log(
            action: 'media.uploaded',
            module: 'Media',
            target: $target,
            newValue: array_filter([
                'context_label' => $contextLabel,
                'target_label' => $targetLabel,
                'original_kb' => $origKb,
                'mime_type' => $mimeType,
                'uploader_name' => $actorName,
                'uploader_role' => $roleValue,
                'uploader_role_label' => $roleLabel,
                'uploader_identifier' => $identifier,
            ], static fn ($value): bool => $value !== null && $value !== ''),
            actor: $user,
            actorRole: $roleValue,
            preserveTargetClass: $target instanceof User,
        );

        NotificationDispatcher::superAdminMediaUploaded(
            actor: $user,
            contextLabel: $contextLabel,
            targetLabel: $targetLabel,
            relatedEntityId: $target?->getKey() !== null ? (int) $target->getKey() : null,
            actionUrl: $actionUrl,
            extraData: array_filter([
                'original_kb' => $origKb,
                'mime_type' => $mimeType,
            ], static fn ($value): bool => $value !== null && $value !== ''),
        );
    }

    public function recordOptimization(
        ?int $actorUserId,
        string $entity,
        int|string $entityId,
        int $originalBytes,
        int $webpBytes,
    ): void {
        $origKb = max(1, (int) round($originalBytes / 1024));
        $webpKb = max(1, (int) round($webpBytes / 1024));
        $savedPercent = $originalBytes > 0
            ? max(0, (int) round((1 - ($webpBytes / $originalBytes)) * 100))
            : 0;

        $actor = $actorUserId !== null && $actorUserId > 0 ? User::find($actorUserId) : null;

        AuditLogger::log(
            action: 'media.optimized',
            module: 'Media',
            newValue: [
                'entity' => $entity,
                'entity_id' => $entityId,
                'original_kb' => $origKb,
                'optimized_kb' => $webpKb,
                'saved_percent' => $savedPercent,
            ],
            targetType: $entity,
            targetId: is_numeric($entityId) ? (int) $entityId : null,
            actor: $actor,
        );
    }
}
