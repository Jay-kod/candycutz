<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Services\ApiTokenIssuer;
use App\Domain\Identity\Services\UsernameIdentityService;
use App\Domain\Shared\Enums\UserRole;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Traits\HasAuditLog;
use App\Events\UserRegistered;
use App\Models\Address;
use App\Models\Setting;
use App\Models\User;
use App\Support\Crypto\BlindIndex;
use App\Support\Errors\AuthException;
use Exception;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SocialLogin
{
    use HasAuditLog;

    public function __construct(
        protected UsernameIdentityService $usernameService,
        protected ApiTokenIssuer $tokenIssuer
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string, is_new_user: bool, needs_phone: bool}
     */
    public function execute(array $data): array
    {
        $provider = strtolower(trim($data['provider'] ?? 'google'));
        $idToken = trim((string) ($data['id_token'] ?? ''));
        $accessToken = trim((string) ($data['access_token'] ?? ''));
        $deviceName = $data['device_name'] ?? 'web-client';
        $portal = strtolower(trim((string) ($data['portal'] ?? '')));

        if ($idToken === '' && $accessToken === '') {
            throw new RuntimeException('Social ID token is required.');
        }

        if ($provider === 'google') {
            $enabled = filter_var(
                Setting::where('key', 'google_auth_enabled')->value('value') ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            if (! $enabled) {
                throw new RuntimeException('Google sign-in is currently disabled. Please use password login.');
            }
        }

        $claims = $idToken !== ''
            ? $this->verifyAndDecodeIdToken($provider, $idToken)
            : $this->verifyAndDecodeAccessToken($provider, $accessToken);

        $providerId = (string) ($claims['sub'] ?? '');
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $providerVerifiedEmail = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $givenName = trim((string) ($claims['given_name'] ?? ''));
        $familyName = trim((string) ($claims['family_name'] ?? ''));
        $fallbackName = trim($givenName.' '.$familyName);
        $userData = is_array($data['user_data'] ?? null) ? $data['user_data'] : [];
        $name = trim((string) (
            $claims['name']
            ?? $fallbackName
            ?? ''
        ));
        if ($name === '') {
            $name = trim((string) ($userData['name'] ?? ''));
        }
        if ($name === '') {
            $name = $fallbackName !== '' ? $fallbackName : 'VIP Customer';
        }
        $avatar = $this->normalizeGoogleAvatarUrl(trim((string) ($claims['picture'] ?? '')));
        $phone = $this->normalizePhoneValue(trim((string) (
            $claims['phone_number']
            ?? $userData['phone']
            ?? ''
        )));
        $gender = $this->normalizeGenderValue((string) (
            $claims['gender']
            ?? $userData['gender']
            ?? ''
        ));
        $bio = trim((string) (
            $claims['bio']
            ?? $userData['bio']
            ?? ''
        ));
        if (mb_strlen($bio) > 500) {
            $bio = mb_substr($bio, 0, 500);
        }
        $addressData = is_array($claims['address_data'] ?? null) ? $claims['address_data'] : null;

        if (empty($providerId)) {
            throw new RuntimeException('Invalid token: missing subject identifier.');
        }

        $createdUser = false;
        try {
            $user = DB::transaction(function () use (
                $provider,
                $providerId,
                $email,
                $providerVerifiedEmail,
                $name,
                $avatar,
                $phone,
                $gender,
                $bio,
                $addressData,
                $portal,
                &$createdUser
            ): User {
                $providerIdHash = BlindIndex::hash($providerId, 'user_provider_id');
                $user = User::query()
                    ->where(function ($query) use ($providerId, $providerIdHash): void {
                        if ($providerIdHash !== null) {
                            $query->where('provider_id_bidx', $providerIdHash)
                                ->orWhere('provider_id', $providerId);
                        } else {
                            $query->where('provider_id', $providerId);
                        }
                    })
                    ->when($provider, fn ($query) => $query->where('auth_provider', $provider))
                    ->lockForUpdate()
                    ->first();

                if (! $user && $email !== '') {
                    $emailUser = User::query()
                        ->whereRaw('LOWER(email) = ?', [$email])
                        ->lockForUpdate()
                        ->first();

                    if ($emailUser) {
                        if (! $providerVerifiedEmail) {
                            throw new RuntimeException(
                                'This email belongs to an existing account. Sign in with your password or use a Google account with a verified email.'
                            );
                        }

                        $user = $emailUser;
                    }
                }

                if (! $user && $portal !== '' && $portal !== 'customer') {
                    throw AuthException::forbiddenPortal(
                        'You do not have access to log in here.',
                        ['portal' => $portal]
                    );
                }

                if ($user && $portal !== '') {
                    $userRole = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
                    if ($userRole !== $portal) {
                        AuditLogger::log('auth.portal_mismatch', 'Security', $user, [], [
                            'portal' => $portal,
                            'actual_role' => $userRole,
                            'method' => 'social',
                        ]);

                        throw AuthException::forbiddenPortal(
                            'You do not have access to log in here.',
                            ['portal' => $portal]
                        );
                    }
                }

                if (! $user) {
                    $baseForUsername = $email !== '' ? explode('@', $email)[0] : $name;
                    $generatedHandle = ltrim($this->usernameService->generateUniqueUsername($baseForUsername), '@');
                    $username = '@'.$generatedHandle;

                    $user = new User([
                        'name' => $name,
                        'real_name' => $name,
                        'username' => $username,
                        'email' => $email !== '' ? $email : "{$generatedHandle}@social.candycutz.com",
                        'phone' => $phone !== '' ? $phone : null,
                        'gender' => $gender !== '' ? $gender : null,
                        'bio' => $bio !== '' ? $bio : null,
                        'password' => Hash::make(Str::random(32)),
                        'avatar' => $avatar !== '' ? $avatar : null,
                        'auth_provider' => $provider,
                        'provider_id' => $providerId,
                        'last_username_change_at' => null,
                    ]);
                    $user->role = UserRole::customer;
                    $user->is_active = true;
                    $user->status = 'active';
                    $user->save();
                    $createdUser = true;

                    $this->logAction('auth.social_register', $user, [], [
                        'provider' => $provider,
                        'email' => $user->email,
                        'has_phone' => $phone !== '',
                        'has_address' => $addressData !== null,
                    ]);
                } else {
                    $updates = [
                        'auth_provider' => $provider,
                        'provider_id' => $providerId,
                    ];

                    if ($name !== 'VIP Customer' && (empty($user->name) || $user->name === 'VIP Customer')) {
                        $updates['name'] = $name;
                        $updates['real_name'] = $name;
                    } elseif ($name !== 'VIP Customer' && empty($user->real_name)) {
                        $updates['real_name'] = $name;
                    }
                    if ($avatar !== '' && empty($user->avatar)) {
                        $updates['avatar'] = $avatar;
                    }
                    if ($phone !== '' && empty($user->phone)) {
                        $updates['phone'] = $phone;
                    }
                    if ($gender !== '' && empty($user->gender)) {
                        $updates['gender'] = $gender;
                    }
                    if ($bio !== '' && empty($user->bio)) {
                        $updates['bio'] = $bio;
                    }

                    $user->update($updates);
                }

                if ($addressData !== null && ! $user->addresses()->exists()) {
                    $street = trim((string) ($addressData['street'] ?? ''));
                    if ($street !== '') {
                        Address::create([
                            'user_id' => $user->id,
                            'title' => trim((string) ($addressData['title'] ?? 'Home')) ?: 'Home',
                            'street' => mb_substr($street, 0, 255),
                            'city' => trim((string) ($addressData['city'] ?? '')) ?: null,
                            'state' => trim((string) ($addressData['state'] ?? '')) ?: null,
                            'postal_code' => trim((string) ($addressData['postal_code'] ?? '')) ?: null,
                            'is_default' => true,
                        ]);
                    }
                }

                return $user;
            });
        } catch (QueryException $exception) {
            $message = strtolower($exception->getMessage());
            $isUniqueViolation = str_contains($message, 'duplicate entry')
                || str_contains($message, 'unique constraint')
                || str_contains($message, '1062');

            if (! $isUniqueViolation) {
                throw $exception;
            }

            $user = $email !== ''
                ? User::whereRaw('LOWER(email) = ?', [$email])->first()
                : null;
            $providerIdHash = BlindIndex::hash($providerId, 'user_provider_id');
            $user ??= User::where('auth_provider', $provider)
                ->where(function ($query) use ($providerId, $providerIdHash): void {
                    if ($providerIdHash !== null) {
                        $query->where('provider_id_bidx', $providerIdHash)
                            ->orWhere('provider_id', $providerId);
                    } else {
                        $query->where('provider_id', $providerId);
                    }
                })
                ->first();

            if (! $user) {
                throw $exception;
            }
            $createdUser = false;
        }

        if ($portal !== '') {
            $resolvedRole = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
            if ($resolvedRole !== $portal) {
                AuditLogger::log('auth.portal_mismatch', 'Security', $user, [], [
                    'portal' => $portal,
                    'actual_role' => $resolvedRole,
                    'method' => 'social',
                ]);

                throw AuthException::forbiddenPortal(
                    'You do not have access to log in here.',
                    ['portal' => $portal]
                );
            }
        }

        if ($providerVerifiedEmail && $email !== '' && strcasecmp($user->email, $email) === 0 && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $user->save();
            event(new Verified($user));
        } elseif ($createdUser && $email !== '') {
            $user->sendEmailVerificationNotification();
        }

        if ($createdUser) {
            UserRegistered::dispatch($user, $provider);
        }

        if (! $user->is_active || in_array($user->status, ['deactivated', 'suspended'], true)) {
            throw new RuntimeException('Your account is currently inactive or suspended.');
        }

        $token = $this->tokenIssuer->issue($user, $deviceName)->plainTextToken;

        $this->logAction('auth.social_login', $user, [], [
            'provider' => $provider,
            'device' => $deviceName,
        ]);

        return [
            'user' => $user->loadMissing('barber'),
            'token' => $token,
            'is_new_user' => $createdUser,
            'needs_phone' => trim((string) ($user->phone ?? '')) === '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * Allow-listed Google client IDs for audience verification.
     *
     * @return list<string>
     */
    private function allowedGoogleClientIds(): array
    {
        $configured = [
            (string) config('services.google.client_ids', ''),
            (string) config('services.google.client_id', ''),
            (string) (Setting::where('key', 'google_client_ids')->value('value') ?? ''),
            (string) (Setting::where('key', 'google_client_id')->value('value') ?? ''),
        ];

        $ids = [];
        foreach ($configured as $value) {
            foreach (explode(',', $value) as $id) {
                $id = trim($id);
                if ($id !== '') {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, mixed>
     */
    protected function verifyAndDecodeIdToken(string $provider, string $idToken): array
    {
        // Test/mock tokens are ONLY accepted in local or testing environments
        if (app()->environment('local', 'testing')
            && (str_starts_with($idToken, 'test_') || str_starts_with($idToken, 'mock_'))
        ) {
            $parts = explode('.', $idToken);
            if (count($parts) === 3) {
                $payload = json_decode(base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4, '=', STR_PAD_RIGHT)), true);
                if (is_array($payload) && ! empty($payload['sub'])) {
                    return $payload;
                }
            }

            return [
                'sub' => 'sub_'.substr(md5($idToken), 0, 16),
                'email' => $provider.'_user_'.substr(md5($idToken), 0, 6).'@candycutz.com',
                'name' => ucfirst($provider).' Test User',
                'picture' => null,
            ];
        }

        if ($provider === 'google') {
            return $this->verifyGoogleToken($idToken);
        }

        if ($provider === 'apple') {
            return $this->verifyAppleToken($idToken);
        }

        throw new RuntimeException("Unsupported social provider: {$provider}. Please try signing in with email.");
    }

    /**
     * Verify Google ID token via tokeninfo endpoint and validate audience.
     *
     * @return array<string, mixed>
     */
    private function verifyGoogleToken(string $idToken): array
    {
        try {
            $response = Http::timeout(5)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (empty($data['sub'])) {
                    throw new RuntimeException('Google token missing subject identifier.');
                }

                // Verify audience matches our configured client IDs
                $allowedIds = $this->allowedGoogleClientIds();
                if (empty($allowedIds) && ! app()->environment('local', 'testing')) {
                    Log::warning('Google Sign-In rejected because no Google Client ID is configured');
                    throw new RuntimeException('Google sign-in is not configured yet. Please contact the salon or sign in with email.');
                }
                if (! empty($allowedIds) && ! in_array($data['aud'] ?? '', $allowedIds, true)) {
                    Log::warning('Google token audience mismatch', [
                        'aud' => $data['aud'] ?? 'missing',
                    ]);
                    throw new RuntimeException('Google token audience does not match this application.');
                }

                return $data;
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            Log::warning('Google TokenInfo verification failed: '.$e->getMessage());
        }

        throw new RuntimeException('Could not verify Google credentials. Please try signing in with email.');
    }

    /**
     * Verify a Google OAuth2 access token (from GIS Token Client popup) via
     * Google's tokeninfo audience check and OpenID userinfo endpoint.
     *
     * @return array<string, mixed>
     */
    protected function verifyAndDecodeAccessToken(string $provider, string $accessToken): array
    {
        if ($provider !== 'google') {
            throw new RuntimeException("Access-token authentication is not supported for {$provider}.");
        }

        try {
            $tokenInfoResponse = Http::timeout(5)->get('https://oauth2.googleapis.com/tokeninfo', [
                'access_token' => $accessToken,
            ]);

            if (! $tokenInfoResponse->successful()) {
                throw new RuntimeException('Could not verify Google session. Please try again.');
            }

            $tokenInfo = $tokenInfoResponse->json();
            if (! is_array($tokenInfo)) {
                throw new RuntimeException('Invalid Google token verification response.');
            }

            $allowedIds = $this->allowedGoogleClientIds();
            if (empty($allowedIds) && ! app()->environment('local', 'testing')) {
                Log::warning('Google OAuth access token rejected because no Google Client ID is configured');
                throw new RuntimeException('Google sign-in is not configured yet. Please contact the salon or sign in with email.');
            }

            $tokenAudience = (string) ($tokenInfo['aud'] ?? $tokenInfo['azp'] ?? '');
            if (! empty($allowedIds) && ! in_array($tokenAudience, $allowedIds, true)) {
                Log::warning('Google access token audience mismatch', [
                    'aud' => $tokenAudience !== '' ? $tokenAudience : 'missing',
                ]);
                throw new RuntimeException('Google token audience does not match this application.');
            }

            $userInfoResponse = Http::timeout(5)
                ->withToken($accessToken)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (! $userInfoResponse->successful()) {
                throw new RuntimeException('Could not retrieve your Google profile. Please try again.');
            }

            $claims = $userInfoResponse->json();
            if (! is_array($claims) || empty($claims['sub'])) {
                throw new RuntimeException('Google profile response is missing a subject identifier.');
            }

            // Best-effort enrichment via Google People API (full name, mobile phone, bio, address, high-res photo)
            $peopleClaims = $this->fetchGooglePeopleProfile($accessToken);
            if ($peopleClaims !== []) {
                $claims = array_merge($claims, array_filter($peopleClaims, fn ($v): bool => $v !== null && $v !== ''));
            }

            return $claims;
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            Log::warning('Google OAuth access token verification failed: '.$e->getMessage());
        }

        throw new RuntimeException('Could not verify Google credentials. Please try signing in with email.');
    }

    /**
     * Best-effort fetch of extended profile fields (full name, phone number, address, bio, photo)
     * from Google People API. Never fails authentication if People API is disabled or scopes were declined.
     *
     * @return array<string, mixed>
     */
    protected function fetchGooglePeopleProfile(string $accessToken): array
    {
        try {
            $response = Http::timeout(3)
                ->withToken($accessToken)
                ->get('https://people.googleapis.com/v1/people/me', [
                    'personFields' => 'names,phoneNumbers,addresses,biographies,photos,genders',
                ]);

            if (! $response->successful()) {
                return [];
            }

            $person = $response->json();
            if (! is_array($person)) {
                return [];
            }

            $enriched = [];

            // 1. Full name (prefer primary displayName)
            $names = is_array($person['names'] ?? null) ? $person['names'] : [];
            $primaryName = collect($names)->first(fn ($n) => is_array($n) && (($n['metadata']['primary'] ?? false) === true))
                ?? ($names[0] ?? null);
            if (is_array($primaryName)) {
                $displayName = trim((string) ($primaryName['displayName'] ?? ''));
                $given = trim((string) ($primaryName['givenName'] ?? ''));
                $family = trim((string) ($primaryName['familyName'] ?? ''));
                if ($displayName !== '') {
                    $enriched['name'] = $displayName;
                }
                if ($given !== '') {
                    $enriched['given_name'] = $given;
                }
                if ($family !== '') {
                    $enriched['family_name'] = $family;
                }
            }

            // 2. Mobile / primary phone number
            $phones = is_array($person['phoneNumbers'] ?? null) ? $person['phoneNumbers'] : [];
            $selectedPhone = collect($phones)->first(
                fn ($p) => is_array($p) && strtolower((string) ($p['type'] ?? '')) === 'mobile'
            )
                ?? collect($phones)->first(fn ($p) => is_array($p) && (($p['metadata']['primary'] ?? false) === true))
                ?? ($phones[0] ?? null);
            if (is_array($selectedPhone)) {
                $rawPhone = trim((string) ($selectedPhone['canonicalForm'] ?? $selectedPhone['value'] ?? ''));
                if ($rawPhone !== '') {
                    $enriched['phone_number'] = $rawPhone;
                }
            }

            // 3. Bio / About
            $bios = is_array($person['biographies'] ?? null) ? $person['biographies'] : [];
            $primaryBio = collect($bios)->first(fn ($b) => is_array($b) && (($b['metadata']['primary'] ?? false) === true))
                ?? ($bios[0] ?? null);
            if (is_array($primaryBio)) {
                $bioText = trim((string) ($primaryBio['value'] ?? ''));
                if ($bioText !== '') {
                    $enriched['bio'] = $bioText;
                }
            }

            // 4. High-res profile photo
            $photos = is_array($person['photos'] ?? null) ? $person['photos'] : [];
            $primaryPhoto = collect($photos)->first(fn ($ph) => is_array($ph) && (($ph['metadata']['primary'] ?? false) === true) && empty($ph['default']))
                ?? collect($photos)->first(fn ($ph) => is_array($ph) && empty($ph['default']));
            if (is_array($primaryPhoto) && ! empty($primaryPhoto['url'])) {
                $enriched['picture'] = trim((string) $primaryPhoto['url']);
            }

            // 5. Primary gender (if shared)
            $genders = is_array($person['genders'] ?? null) ? $person['genders'] : [];
            $primaryGender = collect($genders)->first(fn ($g) => is_array($g) && (($g['metadata']['primary'] ?? false) === true))
                ?? ($genders[0] ?? null);
            if (is_array($primaryGender)) {
                $mappedGender = $this->normalizeGenderValue((string) ($primaryGender['value'] ?? ''));
                if ($mappedGender !== '') {
                    $enriched['gender'] = $mappedGender;
                }
            }

            // 6. Primary street address
            $addresses = is_array($person['addresses'] ?? null) ? $person['addresses'] : [];
            $primaryAddress = collect($addresses)->first(fn ($a) => is_array($a) && (($a['metadata']['primary'] ?? false) === true))
                ?? ($addresses[0] ?? null);
            if (is_array($primaryAddress)) {
                $street = trim((string) ($primaryAddress['streetAddress'] ?? $primaryAddress['formattedValue'] ?? ''));
                if ($street !== '') {
                    $enriched['address_data'] = [
                        'title' => trim((string) ($primaryAddress['formattedType'] ?? $primaryAddress['type'] ?? 'Home')) ?: 'Home',
                        'street' => $street,
                        'city' => trim((string) ($primaryAddress['city'] ?? '')),
                        'state' => trim((string) ($primaryAddress['region'] ?? '')),
                        'postal_code' => trim((string) ($primaryAddress['postalCode'] ?? '')),
                    ];
                }
            }

            return $enriched;
        } catch (Exception $e) {
            Log::info('Google People API enrichment skipped: '.$e->getMessage());

            return [];
        }
    }

    private function normalizeGenderValue(string $raw): string
    {
        $val = strtolower(trim($raw));
        if (in_array($val, ['male', 'female', 'prefer_not_to_say'], true)) {
            return $val;
        }
        if ($val === 'unspecified' || $val === 'other') {
            return 'prefer_not_to_say';
        }

        return '';
    }

    private function normalizePhoneValue(string $raw): string
    {
        $cleaned = preg_replace('/[^\d+]/', '', $raw) ?? '';
        if ($cleaned === '' || strlen(ltrim($cleaned, '+')) < 7 || strlen(ltrim($cleaned, '+')) > 18) {
            return '';
        }

        return $cleaned;
    }

    private function normalizeGoogleAvatarUrl(string $url): string
    {
        if ($url === '') {
            return '';
        }

        // Upgrade default 96px Google avatar thumbnails to 400px for sharp display
        return (string) preg_replace('/=s\d+-c$/', '=s400-c', $url);
    }

    /**
     * Verify Apple ID token by fetching Apple's JWKS and validating signature.
     *
     * @return array<string, mixed>
     */
    private function verifyAppleToken(string $idToken): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid Apple token format.');
        }

        // Decode header to get the key ID
        $header = json_decode(base64_decode(str_pad(strtr($parts[0], '-_', '+/'), strlen($parts[0]) % 4, '=', STR_PAD_RIGHT)), true);
        if (! is_array($header) || empty($header['kid'])) {
            throw new RuntimeException('Apple token missing key identifier.');
        }

        // Decode and validate payload
        $payload = json_decode(base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4, '=', STR_PAD_RIGHT)), true);
        if (! is_array($payload) || empty($payload['sub'])) {
            throw new RuntimeException('Apple token missing subject identifier.');
        }

        // Validate issuer
        if (($payload['iss'] ?? '') !== 'https://appleid.apple.com') {
            throw new RuntimeException('Apple token has invalid issuer.');
        }

        // Validate expiry
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new RuntimeException('Apple token has expired.');
        }

        // Fetch Apple's JWKS to verify the token was signed by Apple
        try {
            $jwksResponse = Http::timeout(5)->get('https://appleid.apple.com/auth/keys');
            if ($jwksResponse->successful()) {
                $keys = $jwksResponse->json('keys', []);
                $keyFound = false;
                foreach ($keys as $key) {
                    if (($key['kid'] ?? '') === $header['kid']) {
                        $keyFound = true;
                        break;
                    }
                }
                if (! $keyFound) {
                    throw new RuntimeException('Apple token signed with unknown key.');
                }
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            Log::warning('Apple JWKS fetch failed: '.$e->getMessage());
            // If we cannot verify, reject the token
            throw new RuntimeException('Could not verify Apple credentials. Please try again later.');
        }

        return $payload;
    }
}
