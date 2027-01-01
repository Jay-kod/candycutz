<?php

namespace App\Domain\Content\Actions;

use App\Models\Setting;

class GetSettings
{
    /**
     * @return array<string, mixed>
     */
    public function execute(): array
    {
        $raw = Setting::query()
            ->get()
            ->mapWithKeys(fn (Setting $setting) => [
                $setting->key => Setting::isSecretKey($setting->key) && $setting->value
                    ? '••••••••'.substr((string) $setting->value, -4)
                    : $setting->value,
            ])
            ->all();

        return $this->hydrateCanonicalDefaults($raw);
    }

    /**
     * Pre-populate canonical shop configuration keys from existing legacy aliases
     * so operators always see and edit live storefront values instead of blank fields.
     *
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function hydrateCanonicalDefaults(array $settings): array
    {
        $pick = static function (array $candidates) use ($settings): string {
            foreach ($candidates as $key) {
                $val = $settings[$key] ?? null;
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }

            return '';
        };

        $fillIfBlank = static function (string $targetKey, string $fallback) use (&$settings): void {
            if ($fallback === '') {
                return;
            }
            $current = $settings[$targetKey] ?? null;
            if ($current === null || (is_string($current) && trim($current) === '')) {
                $settings[$targetKey] = $fallback;
            }
        };

        $resolvedName = $pick(['site_name', 'brand_name', 'saloon_name', 'shop_name', 'business_name'])
            ?: trim((string) config('app.name', 'CandyCutz'));
        $resolvedBrand = $pick(['brand_name', 'saloon_name', 'shop_name', 'site_name', 'business_name'])
            ?: $resolvedName;
        $resolvedTagline = $pick(['brand_tagline', 'tagline', 'hero_subtitle']);
        $resolvedDescription = $pick([
            'site_description',
            'meta_description',
            'about_teaser_text',
            'about_shop_text_1',
            'tagline',
        ]);

        $fillIfBlank('site_name', $resolvedName);
        $fillIfBlank('brand_name', $resolvedBrand);
        $fillIfBlank('brand_tagline', $resolvedTagline);
        $fillIfBlank('site_description', $resolvedDescription);
        $fillIfBlank('currency', strtoupper(trim((string) config('payments.currency', 'NGN')) ?: 'NGN'));
        $fillIfBlank('timezone', $pick(['timezone', 'shop_timezone']) ?: ((string) config('app.timezone', 'Africa/Lagos') ?: 'Africa/Lagos'));

        // Payment fallback aliases
        $fillIfBlank('manual_transfer_bank', $pick(['manual_transfer_bank', 'bank_name']));
        $fillIfBlank('manual_transfer_account_name', $pick(['manual_transfer_account_name', 'account_name']));
        $fillIfBlank('manual_transfer_account_number', $pick(['manual_transfer_account_number', 'account_number']));

        // Contact aliases
        $fillIfBlank('phone', $pick(['phone', 'contact_phone', 'shop_phone']));
        $fillIfBlank('email', $pick(['email', 'contact_email', 'shop_email']));
        $fillIfBlank('address', $pick(['address', 'contact_address', 'shop_address']));
        $fillIfBlank('map_link', $pick(['map_link', 'contact_map_link']));

        // Social handle aliases
        $fillIfBlank('instagram', $pick(['instagram', 'social_instagram']));
        $fillIfBlank('facebook', $pick(['facebook', 'social_facebook']));
        $fillIfBlank('whatsapp', $pick(['whatsapp', 'social_whatsapp']));
        $fillIfBlank('twitter', $pick(['twitter', 'social_twitter']));
        $fillIfBlank('tiktok', $pick(['tiktok', 'social_tiktok']));
        $fillIfBlank('youtube', $pick(['youtube', 'social_youtube']));

        // SEO metadata aliases
        $defaultMetaTitle = $resolvedTagline !== '' ? "{$resolvedBrand} | {$resolvedTagline}" : $resolvedBrand;
        $fillIfBlank('meta_title', $defaultMetaTitle);
        $fillIfBlank('meta_description', $resolvedDescription);

        return $settings;
    }
}
