<?php

namespace App\Providers;

use App\Domain\Gate\Services\DatabaseGateTracker;
use App\Domain\Notification\Mail\BrevoApiTransport;
use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Payment\Gateways\ManualTransferGateway;
use App\Domain\Payment\Gateways\PaystackGateway;
use App\Domain\Payment\Gateways\StripeGateway;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BlogPost;
use App\Models\Facility;
use App\Models\Gallery;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceCategoryRequest;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Policies\AddressPolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\BarberPolicy;
use App\Policies\BlogPostPolicy;
use App\Policies\FacilityPolicy;
use App\Policies\GalleryPolicy;
use App\Policies\RefundRequestPolicy;
use App\Policies\ServiceCategoryPolicy;
use App\Policies\ServiceCategoryRequestPolicy;
use App\Policies\ServicePolicy;
use App\Policies\SettingPolicy;
use App\Policies\TestimonialPolicy;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DatabaseGateTracker::class);

        $this->app->bind(PaymentGateway::class, function ($app) {
            return match (config('payments.default')) {
                'paystack' => $app->make(PaystackGateway::class),
                'manual_transfer' => $app->make(ManualTransferGateway::class),
                'stripe' => $app->make(StripeGateway::class),
                default => $app->make(PaystackGateway::class),
            };
        });
    }

    public function boot(): void
    {
        // Domain Event -> Listener bindings are automatically discovered from app/Listeners by Laravel 12.
        // Boot Database Gate query tracking listener
        $this->app->make(DatabaseGateTracker::class)->bootListener();

        // Configure calibrated API Gate rate limiters
        RateLimiter::for('api', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(120)->by((string) $request->user()->id)
                : Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('health-check', function (Request $request) {
            return Limit::perMinute(300)->by((string) $request->ip());
        });

        RateLimiter::for('auth-sensitive', function (Request $request) {
            $identity = (string) ($request->input('identity') ?? $request->input('email') ?? $request->input('username') ?? $request->ip());

            return [
                Limit::perMinute(10)
                    ->by($identity.'|'.$request->ip())
                    ->response(function (Request $request, array $headers) {
                        return ApiResponse::error('Too many requests. Please wait a moment before trying again.', [], 429, 'RATE_LIMIT_EXCEEDED')
                            ->withHeaders($headers);
                    }),
                Limit::perMinute(30)
                    ->by('auth-ip:'.$request->ip())
                    ->response(function (Request $request, array $headers) {
                        return ApiResponse::error('Too many authentication attempts from this IP address. Please wait a moment before trying again.', [], 429, 'RATE_LIMIT_EXCEEDED')
                            ->withHeaders($headers);
                    }),
            ];
        });

        Gate::define('manage-users', static fn (User $user): bool => ($user->role->value ?? $user->role) === 'super_admin');
        Gate::define('manage-barber-accounts', static fn (User $user): bool => in_array($user->role->value ?? $user->role, ['admin', 'super_admin'], true));
        Gate::define('manage-customers', static fn (User $user): bool => in_array($user->role->value ?? $user->role, ['admin', 'super_admin'], true));
        Gate::define('manage-settings', static fn (User $user): bool => in_array($user->role->value ?? $user->role, ['admin', 'super_admin'], true));

        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Barber::class, BarberPolicy::class);
        Gate::policy(BlogPost::class, BlogPostPolicy::class);
        Gate::policy(Facility::class, FacilityPolicy::class);
        Gate::policy(Gallery::class, GalleryPolicy::class);
        Gate::policy(RefundRequest::class, RefundRequestPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(ServiceCategory::class, ServiceCategoryPolicy::class);
        Gate::policy(ServiceCategoryRequest::class, ServiceCategoryRequestPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(Testimonial::class, TestimonialPolicy::class);

        if (app()->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Model::preventLazyLoading(false);

        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            $cacheKey = "email_verification_otp:{$notifiable->id}";
            $cachedData = Cache::get($cacheKey);
            $otp = is_array($cachedData) ? ($cachedData['code'] ?? null) : $cachedData;

            if (! $otp || ! is_string($otp) || strlen($otp) !== 6) {
                $otp = sprintf('%06d', random_int(100000, 999999));
                Cache::put($cacheKey, [
                    'code' => $otp,
                    'email' => $notifiable->email,
                ], now()->addMinutes(15));
            }

            $name = $notifiable->name ?? 'Valued Client';

            return (new MailMessage)
                ->subject('CandyCutz — Verify Your Email Address ('.$otp.')')
                ->view('mail.verify-email', [
                    'userName' => $name,
                    'otp' => $otp,
                    'verificationUrl' => $url,
                ]);
        });

        Mail::extend('brevo', function (array $config = []) {
            $apiKey = trim((string) ($config['key'] ?? config('services.brevo.key') ?? ''));
            $baseUrl = (string) ($config['base_url'] ?? config('services.brevo.base_url', 'https://api.brevo.com/v3'));
            $smtpFallback = BrevoApiTransport::createSmtpFallback(
                (string) config('mail.mailers.smtp.host', ''),
                (int) config('mail.mailers.smtp.port', 587),
                (string) config('mail.mailers.smtp.username', ''),
                (string) config('mail.mailers.smtp.password', ''),
            );

            return new BrevoApiTransport(
                apiKey: $apiKey,
                baseUrl: $baseUrl,
                smtpFallback: $smtpFallback,
                defaultFromAddress: (string) config('mail.from.address', ''),
                defaultFromName: (string) config('mail.from.name', 'CandyCutz'),
            );
        });

        BrevoMailConfigurator::hydrate();
    }
}
