<?php

declare(strict_types=1);

namespace App\Domain\Shared\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    private const REDACTED_KEY_PATTERN = '/(password|secret|token|api[_-]?key|authorization|account_number|otp|pin|signature)/i';

    /**
     * Safely records an administrative or security audit event with sensitive-field
     * redaction and tamper-evident HMAC hash chaining.
     *
     * @param  array<string, mixed>  $oldValue
     * @param  array<string, mixed>  $newValue
     */
    public static function log(
        string $action,
        string $module,
        ?Model $target = null,
        array $oldValue = [],
        array $newValue = [],
        ?string $targetType = null,
        ?int $targetId = null,
        ?User $actor = null,
        ?string $actorRole = null,
        bool $preserveTargetClass = false
    ): ?AuditLog {
        try {
            $user = $actor ?? auth()->user();

            $userRole = $actorRole;
            if ($userRole === null && $user) {
                $userRole = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
            }

            $redactedOld = ! empty($oldValue) ? self::redactArray($oldValue) : null;
            $redactedNew = ! empty($newValue) ? self::redactArray($newValue) : null;

            $resolvedTargetType = $target
                ? ($preserveTargetClass ? $target::class : class_basename($target))
                : $targetType;
            $resolvedTargetId = $target ? $target->getKey() : $targetId;
            $resolvedRole = $userRole ?? 'system';
            $ipAddress = request()->ip() ?? '127.0.0.1';
            $userAgent = request()->userAgent() ?? 'CLI/System';

            $writeEntry = function () use (
                $user,
                $resolvedRole,
                $action,
                $module,
                $resolvedTargetType,
                $resolvedTargetId,
                $redactedOld,
                $redactedNew,
                $ipAddress,
                $userAgent
            ): AuditLog {
                $prevHash = AuditLog::query()
                    ->whereNotNull('entry_hash')
                    ->orderByDesc('id')
                    ->value('entry_hash') ?: 'GENESIS';
                $entryHash = self::computeHash(
                    prevHash: (string) $prevHash,
                    userId: $user?->id,
                    userRole: $resolvedRole,
                    action: $action,
                    module: $module,
                    targetType: $resolvedTargetType,
                    targetId: $resolvedTargetId !== null ? (int) $resolvedTargetId : null,
                    newValue: $redactedNew
                );

                return AuditLog::create([
                    'user_id' => $user?->id,
                    'user_role' => $resolvedRole,
                    'action' => $action,
                    'module' => $module,
                    'target_type' => $resolvedTargetType,
                    'target_id' => $resolvedTargetId,
                    'old_value' => $redactedOld,
                    'new_value' => $redactedNew,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'prev_hash' => $prevHash,
                    'entry_hash' => $entryHash,
                ]);
            };

            try {
                return Cache::lock('audit_log:chain_write', 5)->block(2, $writeEntry);
            } catch (LockTimeoutException|\Throwable) {
                return $writeEntry();
            }
        } catch (\Throwable $e) {
            Log::warning("Could not write audit log for [{$action}]: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Verify HMAC hash chain integrity for recent signed audit entries.
     *
     * @return array{verified: bool, checked_entries: int, broken_id: ?int}
     */
    public static function verifyChain(int $limit = 200): array
    {
        $entries = AuditLog::query()
            ->whereNotNull('entry_hash')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        if ($entries->isEmpty()) {
            return [
                'verified' => true,
                'checked_entries' => 0,
                'broken_id' => null,
            ];
        }

        $previousHash = null;
        foreach ($entries as $entry) {
            if ($previousHash !== null && $entry->prev_hash !== $previousHash) {
                return [
                    'verified' => false,
                    'checked_entries' => $entries->count(),
                    'broken_id' => $entry->id,
                ];
            }

            $expected = self::computeHash(
                prevHash: (string) ($entry->prev_hash ?: 'GENESIS'),
                userId: $entry->user_id !== null ? (int) $entry->user_id : null,
                userRole: (string) ($entry->user_role ?? 'system'),
                action: (string) $entry->action,
                module: (string) $entry->module,
                targetType: $entry->target_type,
                targetId: $entry->target_id !== null ? (int) $entry->target_id : null,
                newValue: is_array($entry->new_value) ? $entry->new_value : null,
            );

            if (! hash_equals($expected, (string) $entry->entry_hash)) {
                return [
                    'verified' => false,
                    'checked_entries' => $entries->count(),
                    'broken_id' => $entry->id,
                ];
            }

            $previousHash = (string) $entry->entry_hash;
        }

        return [
            'verified' => true,
            'checked_entries' => $entries->count(),
            'broken_id' => null,
        ];
    }

    /**
     * Safely re-chain audit log rows ONLY when every existing signed entry passes
     * self-HMAC verification and any link breaks match the legacy GENESIS-reset
     * pattern immediately after an unsigned row. Refuses to modify data if any
     * entry's content hash mismatches.
     *
     * @return array{repaired: bool, reason?: string, tampered_id?: int, updated_rows?: int, total_rows?: int}
     */
    public static function rechainUnbrokenSegments(): array
    {
        $entries = AuditLog::query()->orderBy('id')->get();
        if ($entries->isEmpty()) {
            return [
                'repaired' => true,
                'updated_rows' => 0,
                'total_rows' => 0,
            ];
        }

        // Phase 1: strict read-only tamper verification
        $lastSignedHash = null;
        $previousRowHadHash = false;

        foreach ($entries as $entry) {
            if ($entry->entry_hash === null) {
                $previousRowHadHash = false;

                continue;
            }

            $expectedSelf = self::computeHash(
                prevHash: (string) ($entry->prev_hash ?: 'GENESIS'),
                userId: $entry->user_id !== null ? (int) $entry->user_id : null,
                userRole: (string) ($entry->user_role ?? 'system'),
                action: (string) $entry->action,
                module: (string) $entry->module,
                targetType: $entry->target_type,
                targetId: $entry->target_id !== null ? (int) $entry->target_id : null,
                newValue: is_array($entry->new_value) ? $entry->new_value : null,
            );

            if (! hash_equals($expectedSelf, (string) $entry->entry_hash)) {
                return [
                    'repaired' => false,
                    'reason' => 'content_hash_mismatch',
                    'tampered_id' => (int) $entry->id,
                ];
            }

            if ($lastSignedHash !== null && $entry->prev_hash !== $lastSignedHash) {
                $isLegacyGenesisReset = $entry->prev_hash === 'GENESIS' && ! $previousRowHadHash;
                if (! $isLegacyGenesisReset) {
                    return [
                        'repaired' => false,
                        'reason' => 'unexpected_link_break',
                        'tampered_id' => (int) $entry->id,
                    ];
                }
            }

            $lastSignedHash = (string) $entry->entry_hash;
            $previousRowHadHash = true;
        }

        // Phase 2: atomic re-chain only after Phase 1 found zero tampering
        $updated = 0;
        DB::transaction(function () use ($entries, &$updated): void {
            $runningPrev = 'GENESIS';

            foreach ($entries as $entry) {
                $newHash = self::computeHash(
                    prevHash: $runningPrev,
                    userId: $entry->user_id !== null ? (int) $entry->user_id : null,
                    userRole: (string) ($entry->user_role ?? 'system'),
                    action: (string) $entry->action,
                    module: (string) $entry->module,
                    targetType: $entry->target_type,
                    targetId: $entry->target_id !== null ? (int) $entry->target_id : null,
                    newValue: is_array($entry->new_value) ? $entry->new_value : null,
                );

                if ($entry->prev_hash !== $runningPrev || $entry->entry_hash !== $newHash) {
                    DB::table('audit_logs')
                        ->where('id', $entry->id)
                        ->update([
                            'prev_hash' => $runningPrev,
                            'entry_hash' => $newHash,
                        ]);
                    $updated++;
                }

                $runningPrev = $newHash;
            }
        });

        return [
            'repaired' => true,
            'updated_rows' => $updated,
            'total_rows' => $entries->count(),
        ];
    }

    /**
     * One-time upgrade to canonical key-sorted JSON HMAC hashing across all audit_logs rows.
     *
     * @return array{repaired: bool, updated_rows: int, total_rows: int}
     */
    public static function canonicalizeChain(): array
    {
        $entries = AuditLog::query()->orderBy('id')->get();
        if ($entries->isEmpty()) {
            return [
                'repaired' => true,
                'updated_rows' => 0,
                'total_rows' => 0,
            ];
        }

        $updated = 0;
        DB::transaction(function () use ($entries, &$updated): void {
            $runningPrev = 'GENESIS';

            foreach ($entries as $entry) {
                $newHash = self::computeHash(
                    prevHash: $runningPrev,
                    userId: $entry->user_id !== null ? (int) $entry->user_id : null,
                    userRole: (string) ($entry->user_role ?? 'system'),
                    action: (string) $entry->action,
                    module: (string) $entry->module,
                    targetType: $entry->target_type,
                    targetId: $entry->target_id !== null ? (int) $entry->target_id : null,
                    newValue: is_array($entry->new_value) ? $entry->new_value : null,
                );

                if ($entry->prev_hash !== $runningPrev || $entry->entry_hash !== $newHash) {
                    DB::table('audit_logs')
                        ->where('id', $entry->id)
                        ->update([
                            'prev_hash' => $runningPrev,
                            'entry_hash' => $newHash,
                        ]);
                    $updated++;
                }

                $runningPrev = $newHash;
            }
        });

        return [
            'repaired' => true,
            'updated_rows' => $updated,
            'total_rows' => $entries->count(),
        ];
    }

    /**
     * Recursively sort associative array keys so HMAC hashing is independent
     * of database JSON column key reordering (e.g., MySQL JSON storage).
     */
    public static function canonicalizeValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map([self::class, 'canonicalizeValue'], $value);
        }

        $normalized = [];
        foreach ($value as $k => $v) {
            $normalized[$k] = self::canonicalizeValue($v);
        }
        ksort($normalized, SORT_STRING);

        return $normalized;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function redactArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $keyStr = (string) $key;
            if (preg_match(self::REDACTED_KEY_PATTERN, $keyStr) === 1) {
                $sanitized[$key] = is_string($value) && strlen($value) > 4
                    ? '••••'.substr($value, -4)
                    : '[REDACTED]';

                continue;
            }

            $sanitized[$key] = is_array($value) ? self::redactArray($value) : $value;
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>|null  $newValue
     */
    public static function computeHash(
        string $prevHash,
        ?int $userId,
        string $userRole,
        string $action,
        string $module,
        ?string $targetType,
        ?int $targetId,
        ?array $newValue,
    ): string {
        $payload = json_encode([
            'prev' => $prevHash,
            'uid' => $userId,
            'role' => $userRole,
            'act' => $action,
            'mod' => $module,
            'tt' => $targetType,
            'tid' => $targetId,
            'new' => $newValue !== null ? self::canonicalizeValue($newValue) : null,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $key = (string) config('app.key', 'candycutz-audit-key');

        return hash_hmac('sha256', (string) $payload, $key);
    }
}
