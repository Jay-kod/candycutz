<?php

declare(strict_types=1);

namespace App\Support\Crypto;

final class BlindIndex
{
    public static function hash(?string $value, string $context = 'default'): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === '') {
            return null;
        }

        $key = hash_hkdf('sha256', self::rawAppKey(), 32, "candycutz-bidx:{$context}");

        return hash_hmac('sha256', $normalized, $key);
    }

    /**
     * Normalize Nigerian and E.164 phone numbers into candidate forms for blind-index lookup.
     *
     * @return list<string>
     */
    public static function phoneCandidates(?string $phone): array
    {
        if ($phone === null) {
            return [];
        }

        $clean = preg_replace('/[\s\-\(\)]+/', '', trim($phone)) ?? '';
        if ($clean === '') {
            return [];
        }

        $candidates = [$clean];
        if (str_starts_with($clean, '+234')) {
            $candidates[] = '0'.substr($clean, 4);
        } elseif (str_starts_with($clean, '0') && strlen($clean) === 11) {
            $candidates[] = '+234'.substr($clean, 1);
        }

        return array_values(array_unique(array_filter($candidates, static fn (string $v): bool => $v !== '')));
    }

    public static function canonicalPhone(?string $phone): ?string
    {
        $candidates = self::phoneCandidates($phone);
        if ($candidates === []) {
            return null;
        }

        foreach ($candidates as $candidate) {
            if (str_starts_with($candidate, '+')) {
                return $candidate;
            }
        }

        return $candidates[0];
    }

    /**
     * Return blind-index hashes for all candidate forms of a phone number.
     *
     * @return list<string>
     */
    public static function phoneHashes(?string $phone): array
    {
        $hashes = [];
        foreach (self::phoneCandidates($phone) as $candidate) {
            $hashed = self::hash($candidate, 'user_phone');
            if ($hashed !== null) {
                $hashes[] = $hashed;
            }
        }

        return array_values(array_unique($hashes));
    }

    private static function rawAppKey(): string
    {
        $raw = (string) config('app.key', '');
        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if (is_string($decoded) && $decoded !== '') {
                return $decoded;
            }
        }

        return $raw !== '' ? $raw : 'candycutz-fallback-dev-key';
    }
}
