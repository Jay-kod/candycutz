<?php

declare(strict_types=1);

namespace App\Domain\Content\Actions;

use App\Domain\Content\Services\SettingsService;
use App\Events\SettingsChanged;
use App\Models\Branch;
use App\Models\Setting;
use App\Support\InputSanitizer;
use Illuminate\Support\Facades\Cache;

class UpdateSettings
{
    /**
     * @param  array{settings: array<mixed>}  $data
     */
    public function execute(array $data): void
    {
        $settings = $data['settings'] ?? [];
        $previousCoords = Setting::whereIn('key', [
            'latitude',
            'longitude',
            'contact_map_iframe',
            'map_iframe',
            'contact_map_link',
            'map_link',
        ])->pluck('value', 'key');
        $savedFlat = [];

        foreach ($settings as $key => $setting) {
            if (is_array($setting) && isset($setting['key'])) {
                $settingKey = (string) $setting['key'];
                $newValue = $setting['value'] ?? null;

                if (Setting::isSecretKey($settingKey) && is_string($newValue) && str_starts_with($newValue, '••••••••')) {
                    continue;
                }

                $this->persistSetting($settingKey, $newValue, $setting['group'] ?? null);
                $savedFlat[$settingKey] = $newValue;
            } elseif (is_string($key)) {
                if (Setting::isSecretKey($key) && is_string($setting) && str_starts_with($setting, '••••••••')) {
                    continue;
                }

                $newValue = is_scalar($setting) ? (string) $setting : (is_null($setting) ? null : json_encode($setting));
                $this->persistSetting($key, $newValue);
                $savedFlat[$key] = $newValue;
            }
        }

        $this->syncHomeHeroHeight($savedFlat);
        $this->syncGoogleAuthSettings($savedFlat);
        $this->syncBrandAndGeneralAliases($savedFlat);
        $this->syncShopLocationAndBranch($savedFlat, $previousCoords->all());

        app(SettingsService::class)->clearCache();
        Cache::forget('catalogue.shop_location');
        Cache::forget('mail:runtime_config');
        Cache::forget('mail:resend_runtime_config');
        Cache::forget('policies.refund');
    }

    /**
     * Normalize Google OAuth client IDs and keep google_client_ids synchronized
     * when google_client_id is updated from either the Google Auth or Integrations page.
     *
     * @param  array<string, mixed>  $savedFlat
     */
    private function syncGoogleAuthSettings(array $savedFlat): void
    {
        $hasClientId = array_key_exists('google_client_id', $savedFlat);
        $hasClientIds = array_key_exists('google_client_ids', $savedFlat);

        if (! $hasClientId && ! $hasClientIds) {
            return;
        }

        $primaryId = $hasClientId
            ? trim((string) ($savedFlat['google_client_id'] ?? ''))
            : trim((string) (Setting::where('key', 'google_client_id')->value('value') ?? ''));

        if ($hasClientId) {
            $this->persistSetting('google_client_id', $primaryId, 'social');
        }

        $rawList = $hasClientIds
            ? (string) ($savedFlat['google_client_ids'] ?? '')
            : (string) (Setting::where('key', 'google_client_ids')->value('value') ?? '');

        $ids = array_values(array_filter(array_map('trim', explode(',', $rawList)), fn (string $id): bool => $id !== ''));

        if ($primaryId !== '' && ! in_array($primaryId, $ids, true)) {
            array_unshift($ids, $primaryId);
        }

        if ($hasClientId && ! $hasClientIds && $primaryId === '') {
            $ids = [];
        }

        $normalizedList = implode(',', array_values(array_unique($ids)));
        $this->persistSetting('google_client_ids', $normalizedList, 'social');
    }

    /**
     * Keep hero_height and page_hero_home_height synchronized if a client updates only one key.
     *
     * @param  array<string, mixed>  $savedFlat
     */
    private function syncHomeHeroHeight(array $savedFlat): void
    {
        $hasHeroHeight = array_key_exists('hero_height', $savedFlat);
        $hasPageHomeHeight = array_key_exists('page_hero_home_height', $savedFlat);

        if ($hasHeroHeight && ! $hasPageHomeHeight) {
            $this->persistSetting('page_hero_home_height', $savedFlat['hero_height'], 'hero');
        } elseif ($hasPageHomeHeight && ! $hasHeroHeight) {
            $this->persistSetting('hero_height', $savedFlat['page_hero_home_height'], 'hero');
        }
    }

    /**
     * Keep legacy storefront identity and channel keys synchronized with canonical Admin/SuperAdmin settings.
     *
     * @param  array<string, mixed>  $savedFlat
     */
    private function syncBrandAndGeneralAliases(array $savedFlat): void
    {
        $brandCandidate = trim((string) ($savedFlat['brand_name'] ?? $savedFlat['site_name'] ?? ''));
        if ($brandCandidate !== '') {
            foreach (['saloon_name', 'shop_name'] as $alias) {
                if (! array_key_exists($alias, $savedFlat)) {
                    $this->persistSetting($alias, $brandCandidate, 'general');
                }
            }
        }

        if (array_key_exists('brand_tagline', $savedFlat) && ! array_key_exists('tagline', $savedFlat)) {
            $tagline = trim((string) ($savedFlat['brand_tagline'] ?? ''));
            if ($tagline !== '') {
                $this->persistSetting('tagline', $tagline, 'general');
            }
        }

        if (array_key_exists('timezone', $savedFlat) && ! array_key_exists('shop_timezone', $savedFlat)) {
            $tz = trim((string) ($savedFlat['timezone'] ?? ''));
            if ($tz !== '') {
                $this->persistSetting('shop_timezone', $tz, 'general');
            }
        }

        foreach (['instagram', 'facebook', 'whatsapp', 'twitter', 'tiktok', 'youtube'] as $channel) {
            $socialKey = "social_{$channel}";
            if (array_key_exists($channel, $savedFlat) && ! array_key_exists($socialKey, $savedFlat)) {
                $this->persistSetting($socialKey, trim((string) ($savedFlat[$channel] ?? '')), 'social');
            }
        }
    }

    private function persistSetting(string $key, mixed $newValue, ?string $group = null): void
    {
        $oldSetting = Setting::where('key', $key)->first();
        $oldValue = $oldSetting?->value;

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $newValue,
                'group' => $group ?? Setting::resolveGroupForKey($key),
            ]
        );

        SettingsChanged::dispatch($key, $oldValue, $newValue, auth()->user());
    }

    /**
     * Derive coordinates from Google Maps links when omitted or unchanged against an updated embed,
     * and keep active branch location metadata locked with CMS contact settings.
     *
     * @param  array<string, mixed>  $savedFlat
     * @param  array<string, mixed>  $previousCoords
     */
    private function syncShopLocationAndBranch(array $savedFlat, array $previousCoords = []): void
    {
        $hasExplicitCoords = isset($savedFlat['latitude'], $savedFlat['longitude'])
            && is_numeric($savedFlat['latitude'])
            && is_numeric($savedFlat['longitude']);

        $lat = $hasExplicitCoords ? round((float) $savedFlat['latitude'], 6) : null;
        $lng = $hasExplicitCoords ? round((float) $savedFlat['longitude'], 6) : null;

        $prevLat = isset($previousCoords['latitude']) && is_numeric($previousCoords['latitude'])
            ? round((float) $previousCoords['latitude'], 6)
            : null;
        $prevLng = isset($previousCoords['longitude']) && is_numeric($previousCoords['longitude'])
            ? round((float) $previousCoords['longitude'], 6)
            : null;
        $prevIframe = trim((string) ($previousCoords['contact_map_iframe'] ?? $previousCoords['map_iframe'] ?? ''));
        $prevLink = trim((string) ($previousCoords['contact_map_link'] ?? $previousCoords['map_link'] ?? ''));

        $submittedIframe = trim((string) ($savedFlat['contact_map_iframe'] ?? $savedFlat['map_iframe'] ?? $prevIframe));
        $submittedLink = trim((string) ($savedFlat['contact_map_link'] ?? $savedFlat['map_link'] ?? $prevLink));
        $coordsUnchangedFromStored = $hasExplicitCoords && $prevLat !== null && $prevLng !== null && $lat === $prevLat && $lng === $prevLng;
        $mapInputsChanged = ($submittedIframe !== '' && $submittedIframe !== $prevIframe)
            || ($submittedLink !== '' && $submittedLink !== $prevLink);

        $authoritativePin = InputSanitizer::resolveAuthoritativeMapPin($submittedIframe, $submittedLink);
        $iframeViewportLoc = InputSanitizer::extractGoogleMapsLocation($submittedIframe);
        $storedMatchesViewportOnly = $lat !== null && $lng !== null
            && $iframeViewportLoc !== null
            && ! $iframeViewportLoc['precise']
            && abs($lat - $iframeViewportLoc['lat']) < 0.00001
            && abs($lng - $iframeViewportLoc['lng']) < 0.00001;

        $authoritativeIsPrecise = (bool) ($authoritativePin['precise'] ?? false);
        if (
            ! $hasExplicitCoords
            || ($authoritativeIsPrecise && $coordsUnchangedFromStored && $mapInputsChanged)
            || ($authoritativeIsPrecise && $storedMatchesViewportOnly)
        ) {
            if ($authoritativePin !== null) {
                $lat = $authoritativePin['lat'];
                $lng = $authoritativePin['lng'];
                $this->persistSetting('latitude', (string) $lat, 'contact');
                $this->persistSetting('longitude', (string) $lng, 'contact');
            }
        }

        $address = $savedFlat['contact_address'] ?? $savedFlat['address'] ?? null;
        $phone = $savedFlat['contact_phone'] ?? $savedFlat['phone'] ?? null;

        $branchUpdates = [];
        if ($lat !== null && $lng !== null && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
            $branchUpdates['latitude'] = $lat;
            $branchUpdates['longitude'] = $lng;
        }
        if (is_string($address) && trim($address) !== '') {
            $trimmedAddress = trim($address);
            $branchUpdates['address'] = $trimmedAddress;
            if (array_key_exists('contact_address', $savedFlat)) {
                $this->persistSetting('address', $trimmedAddress, 'contact');
            }
        }
        if (is_string($phone) && trim($phone) !== '') {
            $branchUpdates['phone'] = trim($phone);
        }

        if ($branchUpdates !== []) {
            $branch = Branch::where('is_active', true)->first() ?? Branch::first();
            $branch?->update($branchUpdates);
        }
    }
}
