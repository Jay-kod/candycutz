<?php

declare(strict_types=1);

namespace App\Support\Errors;

class AuthException extends AppException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public static function invalidCredentials(?string $message = null, array $details = []): self
    {
        return new self(ErrorCode::AUTH_INVALID_CREDENTIALS, $message, $details);
    }

    public static function tokenInvalid(?string $message = null): self
    {
        return new self(ErrorCode::AUTH_TOKEN_INVALID, $message);
    }

    public static function tokenExpired(?string $message = null): self
    {
        return new self(ErrorCode::AUTH_TOKEN_EXPIRED, $message);
    }

    public static function accountSuspended(?string $message = null): self
    {
        return new self(ErrorCode::AUTH_ACCOUNT_SUSPENDED, $message);
    }

    public static function forbiddenRole(?string $message = null): self
    {
        return new self(ErrorCode::AUTH_FORBIDDEN_ROLE, $message);
    }

    public static function forbiddenPolicy(?string $message = null): self
    {
        return new self(ErrorCode::AUTH_FORBIDDEN_POLICY, $message);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function forbiddenPortal(?string $message = null, array $details = []): self
    {
        return new self(ErrorCode::AUTH_PORTAL_FORBIDDEN, $message, $details);
    }

    public static function socialVerificationFailed(?string $message = null, array $context = []): self
    {
        return new self(ErrorCode::AUTH_SOCIAL_VERIFICATION_FAILED, $message, [], $context);
    }
}
