<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Shared\Services\CatalogueCache;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    /**
     * Groups safe for unauthenticated public consumption.
     * 'notifications' is excluded because it contains brevo_api_key, mail_password, etc.
     */
    private const PUBLIC_GROUPS = [
        'general',
        'hero',
        'about',
        'features',
        'contact',
        'payment',
        'booking',
        'social',
        'seo',
        'theme',
        'mobile',
        'legal',
        'content',
        'animation',
    ];

    /**
     * Return ALL settings (admin-only).
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return Cache::remember('settings.all', 3600, function () {
            $settings = Setting::all();

            $flat = $settings
                ->keyBy('key')
                ->map(function (Setting $item): mixed {
                    $val = $item->value;
                    if (Setting::isSecretKey($item->key) && is_string($val) && $val !== '') {
                        return '••••••••'.substr($val, -4);
                    }

                    return $val;
                })
                ->all();

            $grouped = $settings
                ->groupBy('group')
                ->map(fn ($group) => $group->keyBy('key')->map(function (Setting $item): mixed {
                    $val = $item->value;
                    if (Setting::isSecretKey($item->key) && is_string($val) && $val !== '') {
                        return '••••••••'.substr($val, -4);
                    }

                    return $val;
                }))
                ->all();

            $merged = array_merge($flat, $grouped);

            $merged['terms_version'] = $flat['terms_version'] ?? (string) config('consent.terms_version');
            $merged['privacy_version'] = $flat['privacy_version'] ?? (string) config('consent.privacy_version');
            $merged['cookie_policy_version'] = $flat['cookie_policy_version'] ?? (string) config('consent.cookie_policy_version');

            $googleEnabled = filter_var(
                $merged['google_auth_enabled'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['google_auth_enabled'] = $googleEnabled ? 'true' : 'false';
            $googleExtendedProfile = filter_var(
                $merged['google_request_extended_profile'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['google_request_extended_profile'] = $googleExtendedProfile ? 'true' : 'false';
            $envGoogleClientId = trim((string) config('services.google.client_id', ''));
            if (trim((string) ($merged['google_client_id'] ?? '')) === '' && $envGoogleClientId !== '') {
                $merged['google_client_id'] = $envGoogleClientId;
                if (! isset($merged['social']) || ! is_array($merged['social'])) {
                    $merged['social'] = [];
                }
                $merged['social']['google_client_id'] = $envGoogleClientId;
            }
            if (! $googleEnabled) {
                unset($merged['google_client_id'], $merged['google_client_ids']);
                if (isset($merged['social']) && is_array($merged['social'])) {
                    unset(
                        $merged['social']['google_client_id'],
                        $merged['social']['google_client_ids']
                    );
                }
            }

            $demoLoginEnabled = filter_var(
                $merged['demo_login_enabled'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['demo_login_enabled'] = $demoLoginEnabled ? 'true' : 'false';
            foreach (['customer', 'barber', 'admin', 'super_admin'] as $role) {
                $key = "demo_login_{$role}_enabled";
                $roleEnabled = filter_var($flat[$key] ?? $demoLoginEnabled, FILTER_VALIDATE_BOOLEAN);
                $merged[$key] = $roleEnabled ? 'true' : 'false';
            }

            /** @var AnimationSettingsService $animationService */
            $animationService = app(AnimationSettingsService::class);
            $merged['animation_resolved'] = $animationService->getResolvedSettings();

            return $merged;
        });
    }

    /**
     * Return settings for a specific group with dedicated cache key.
     *
     * @return array<string, mixed>
     */
    public function groupSettings(string $group): array
    {
        return Cache::remember("settings.group.{$group}", 3600, function () use ($group) {
            $settings = Setting::where('group', $group)->get();

            return $settings->keyBy('key')->map(fn ($item) => $item->value)->all();
        });
    }

    /**
     * Return only public-safe settings (no secrets).
     *
     * @return array<string, mixed>
     */
    public function publicSettings(): array
    {
        return Cache::remember('settings.public', 3600, function () {
            $grouped = [];
            $flat = [];

            foreach (self::PUBLIC_GROUPS as $group) {
                $groupData = $this->groupSettings($group);
                if (! empty($groupData)) {
                    foreach (Setting::SECRET_KEYS as $secretKey) {
                        unset($groupData[$secretKey]);
                    }
                    $grouped[$group] = $groupData;
                    $flat = array_merge($flat, $groupData);
                }
            }

            foreach (Setting::SECRET_KEYS as $secretKey) {
                unset($flat[$secretKey]);
            }

            $merged = array_merge($flat, $grouped);

            $merged['terms_version'] = $flat['terms_version'] ?? (string) config('consent.terms_version');
            $merged['privacy_version'] = $flat['privacy_version'] ?? (string) config('consent.privacy_version');
            $merged['cookie_policy_version'] = $flat['cookie_policy_version'] ?? (string) config('consent.cookie_policy_version');

            $googleEnabled = filter_var(
                $flat['google_auth_enabled'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['google_auth_enabled'] = $googleEnabled ? 'true' : 'false';
            $googleExtendedProfile = filter_var(
                $flat['google_request_extended_profile'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['google_request_extended_profile'] = $googleExtendedProfile ? 'true' : 'false';
            if ($googleEnabled) {
                $resolvedGoogleClientId = trim((string) ($flat['google_client_id'] ?? ''));
                if ($resolvedGoogleClientId === '') {
                    $resolvedGoogleClientId = trim((string) config('services.google.client_id', ''));
                }
                if ($resolvedGoogleClientId !== '') {
                    $merged['google_client_id'] = $resolvedGoogleClientId;
                    if (! isset($merged['social']) || ! is_array($merged['social'])) {
                        $merged['social'] = [];
                    }
                    $merged['social']['google_client_id'] = $resolvedGoogleClientId;
                }
            } else {
                unset($merged['google_client_id'], $merged['google_client_ids']);
                if (isset($merged['social']) && is_array($merged['social'])) {
                    unset(
                        $merged['social']['google_client_id'],
                        $merged['social']['google_client_ids']
                    );
                }
            }

            $demoLoginEnabled = filter_var(
                $flat['demo_login_enabled'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            );
            $merged['demo_login_enabled'] = $demoLoginEnabled ? 'true' : 'false';
            foreach (['customer', 'barber', 'admin', 'super_admin'] as $role) {
                $key = "demo_login_{$role}_enabled";
                $roleEnabled = filter_var($flat[$key] ?? $demoLoginEnabled, FILTER_VALIDATE_BOOLEAN);
                $merged[$key] = $roleEnabled ? 'true' : 'false';
            }

            /** @var AnimationSettingsService $animationService */
            $animationService = app(AnimationSettingsService::class);
            $merged['animation_resolved'] = $animationService->getResolvedSettings();

            return $merged;
        });
    }

    /**
     * Clear all cached settings across all layers and groups.
     */
    public function clearCache(): void
    {
        Cache::forget('settings.all');
        Cache::forget('settings.public');
        Cache::forget('system_settings');
        Cache::forget('policies.no_show');
        Cache::forget('policies.refund');
        Cache::forget('catalogue.shop_location');

        foreach (self::PUBLIC_GROUPS as $group) {
            Cache::forget("settings.group.{$group}");
        }

        CatalogueCache::bust('settings');
    }
}
