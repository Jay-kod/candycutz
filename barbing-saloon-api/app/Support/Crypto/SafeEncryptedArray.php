<?php

declare(strict_types=1);

namespace App\Support\Crypto;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<array<mixed>|null, array<mixed>|string|null>
 */
class SafeEncryptedArray implements CastsAttributes
{
    /**
     * @return array<mixed>|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decrypted = SafeEncryptedString::decryptValue($value);
        if ($decrypted === null || $decrypted === '') {
            return null;
        }

        $decoded = json_decode($decrypted, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $json = is_string($value) ? $value : json_encode($value);
        if ($json === false) {
            return null;
        }

        return SafeEncryptedString::encryptValue($json);
    }
}
