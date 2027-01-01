<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Crypto\SafeEncryptedString;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    public const SECRET_KEYS = [
        'paystack_secret_key',
        'stripe_secret_key',
        'brevo_api_key',
        'resend_api_key',
        'mail_password',
        'google_client_secret',
        'webhook_signing_secret',
        'railway_api_token',
    ];

    public const PAGE_HERO_PAGES = [
        'home',
        'about',
        'services',
        'gallery',
        'contact',
        'privacy',
        'terms',
        'legal',
        'security',
        'cookies',
        'account_deletion',
    ];

    public const MIN_HERO_HEIGHT = 25;

    public const MAX_HERO_HEIGHT = 120;

    public const DEFAULT_HOME_HERO_HEIGHT = 110;

    public const DEFAULT_PAGE_HERO_HEIGHT = 100;

    protected $fillable = ['key', 'value', 'group'];

    /**
     * Validation rules for configurable page header/hero viewport heights.
     *
     * @return array<string, list<string>>
     */
    public static function pageHeroHeightRules(): array
    {
        $bounds = [
            'sometimes',
            'nullable',
            'integer',
            'min:'.self::MIN_HERO_HEIGHT,
            'max:'.self::MAX_HERO_HEIGHT,
        ];

        $rules = [
            'settings.hero_height' => $bounds,
        ];

        foreach (self::PAGE_HERO_PAGES as $page) {
            $rules["settings.page_hero_{$page}_height"] = $bounds;
        }

        return $rules;
    }

    protected $attributes = [
        'group' => 'general',
    ];

    public static function isSecretKey(string $key): bool
    {
        return in_array($key, self::SECRET_KEYS, true);
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = self::query()->where('key', $key)->first();

        return $setting !== null && $setting->value !== null ? $setting->value : $default;
    }

    /**
     * Encrypt secret settings at rest and decrypt transparently on model read.
     *
     * @return Attribute<mixed, mixed>
     */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: function (mixed $raw, array $attributes): mixed {
                $key = (string) ($attributes['key'] ?? $this->key ?? '');
                if ($key !== '' && self::isSecretKey($key)) {
                    return SafeEncryptedString::decryptValue($raw);
                }

                return $raw;
            },
            set: function (mixed $newValue, array $attributes): ?string {
                $key = (string) ($attributes['key'] ?? $this->key ?? '');
                if ($newValue === null) {
                    return null;
                }

                $stringVal = (string) $newValue;
                if ($key !== '' && self::isSecretKey($key)) {
                    return SafeEncryptedString::encryptValue($stringVal);
                }

                return $stringVal;
            }
        );
    }

    protected static function booted(): void
    {
        static::creating(function (self $setting) {
            if (self::isSecretKey((string) ($setting->key ?? ''))) {
                $setting->group = 'secrets';
            } elseif (empty($setting->group)) {
                $setting->group = self::resolveGroupForKey($setting->key ?? '');
            }
        });

        static::saving(function (self $setting) {
            if (self::isSecretKey((string) ($setting->key ?? ''))) {
                $setting->group = 'secrets';
            }
        });

        static::saved(function (self $setting) {
            if (! empty($setting->group)) {
                Cache::forget("settings.group.{$setting->group}");
            }
            Cache::forget('settings.public');
            Cache::forget('settings.all');
            Cache::forget('paystack_gateway_credentials');
            Cache::forget('salon_clock:shop_timezone');
            Cache::forget('mail:resend_runtime_config');
            Cache::forget('appointment_resource:bank_settings');
            Cache::forget('policies.no_show');
            Cache::forget('policies.refund');
            Cache::forget('catalogue.shop_location');
            Cache::forget('backup_email_schedule_config');
            Cache::forget("setting.{$setting->key}");
        });

        static::deleted(function (self $setting) {
            if (! empty($setting->group)) {
                Cache::forget("settings.group.{$setting->group}");
            }
            Cache::forget('settings.public');
            Cache::forget('settings.all');
            Cache::forget('paystack_gateway_credentials');
            Cache::forget('salon_clock:shop_timezone');
            Cache::forget('mail:resend_runtime_config');
            Cache::forget('appointment_resource:bank_settings');
            Cache::forget('policies.no_show');
            Cache::forget('policies.refund');
            Cache::forget('catalogue.shop_location');
            Cache::forget('backup_email_schedule_config');
            Cache::forget("setting.{$setting->key}");
        });
    }

    public static function resolveGroupForKey(string $key): string
    {
        if (self::isSecretKey($key)) {
            return 'secrets';
        }

        if (str_starts_with($key, 'page_hero_')) {
            return 'hero';
        }

        if (str_starts_with($key, 'hero_') || str_starts_with($key, 'cta_')) {
            return 'hero';
        }

        if (str_starts_with($key, 'about_')) {
            return 'about';
        }

        if (str_starts_with($key, 'features_')) {
            return 'features';
        }

        if (str_starts_with($key, 'contact_') || in_array($key, ['phone', 'email', 'address', 'city', 'state', 'latitude', 'longitude', 'map_link'], true)) {
            return 'contact';
        }

        if (str_starts_with($key, 'bank_') || str_starts_with($key, 'manual_transfer_') || str_starts_with($key, 'paystack_') || str_starts_with($key, 'payment_') || in_array($key, ['bank_name', 'account_name', 'account_number'], true)) {
            return 'payment';
        }

        if (str_starts_with($key, 'booking_') || str_starts_with($key, 'no_show_') || str_starts_with($key, 'grace_') || str_starts_with($key, 'refund_') || in_array($key, ['deposit_amount', 'min_notice_hours', 'max_days_ahead', 'slot_interval_minutes', 'cancellation_cutoff_hours'], true)) {
            return 'booking';
        }

        if (str_starts_with($key, 'social_') || in_array($key, ['instagram', 'facebook', 'whatsapp', 'twitter'], true)) {
            return 'social';
        }

        if (in_array($key, ['google_auth_enabled', 'google_client_id', 'google_client_ids', 'google_request_extended_profile', 'apple_client_id'], true)) {
            return 'social';
        }

        if (str_starts_with($key, 'meta_') || str_starts_with($key, 'seo_')) {
            return 'seo';
        }

        if ($key === 'brevo_api_key' || $key === 'resend_api_key' || str_starts_with($key, 'mail_')) {
            return 'notifications';
        }

        if (str_starts_with($key, 'theme_') || in_array($key, ['primary_color', 'accent_color'], true)) {
            return 'theme';
        }

        if (str_starts_with($key, 'splash_') || str_starts_with($key, 'onboarding_') || str_starts_with($key, 'login_') || str_starts_with($key, 'app_') || str_starts_with($key, 'mobile_')) {
            return 'mobile';
        }

        if (
            str_starts_with($key, 'terms_')
            || str_starts_with($key, 'privacy_')
            || str_starts_with($key, 'account_deletion_')
            || str_starts_with($key, 'legal_')
            || str_starts_with($key, 'security_')
            || str_starts_with($key, 'cookie_')
        ) {
            return 'legal';
        }

        if (str_starts_with($key, 'services_') || str_starts_with($key, 'gallery_') || str_starts_with($key, 'testimonials_')) {
            return 'content';
        }

        if (str_starts_with($key, 'animation_')) {
            return 'animation';
        }

        if (str_starts_with($key, 'backup_')) {
            return 'backup';
        }

        return 'general';
    }
}
