<?php

declare(strict_types=1);

namespace App\Support\Crypto;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * @implements CastsAttributes<string|null, string|null>
 */
class SafeEncryptedString implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::decryptValue($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::encryptValue($value);
    }

    public static function decryptValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return $value === '' ? '' : null;
        }

        $raw = (string) $value;
        if (! self::looksEncrypted($raw)) {
            return $raw;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return $raw;
        }
    }

    public static function encryptValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return $value === '' ? '' : null;
        }

        $raw = (string) $value;
        if (self::looksEncrypted($raw)) {
            try {
                Crypt::decryptString($raw);

                return $raw;
            } catch (DecryptException) {
                // Not encrypted with our active/previous keys; re-encrypt below.
            }
        }

        return Crypt::encryptString($raw);
    }

    public static function looksEncrypted(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if (! is_string($decoded) || $decoded === '') {
            return false;
        }

        $json = json_decode($decoded, true);

        return is_array($json) && isset($json['iv'], $json['value'], $json['mac']);
    }
}
