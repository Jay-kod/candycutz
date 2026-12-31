<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Actions\GetVerifications;
use App\Domain\Booking\Actions\GetVerificationStats;
use App\Domain\Booking\Actions\VerifyAppointment;
use App\Domain\Content\Actions\GetSettings;
use App\Domain\Content\Actions\UpdateSettings;
use App\Domain\Identity\Actions\CreateCustomer;
use App\Domain\Identity\Actions\CreateHoliday;
use App\Domain\Identity\Actions\CreateWorkingHour;
use App\Domain\Identity\Actions\DeleteCustomer;
use App\Domain\Identity\Actions\DeleteHoliday;
use App\Domain\Identity\Actions\DeleteWorkingHour;
use App\Domain\Identity\Actions\GetAuditLogs;
use App\Domain\Identity\Actions\GetCustomerProfile;
use App\Domain\Identity\Actions\GetCustomers;
use App\Domain\Identity\Actions\GetHolidays;
use App\Domain\Identity\Actions\GetWorkingHours;
use App\Domain\Identity\Actions\ResetCustomerPassword;
use App\Domain\Identity\Actions\UpdateBarberWorkingHours;
use App\Domain\Identity\Actions\UpdateCustomer;
use App\Domain\Identity\Actions\UpdateCustomerStatus;
use App\Domain\Identity\Actions\UpdateHoliday;
use App\Domain\Identity\Actions\UpdateWorkingHour;
use App\Domain\Media\Services\MediaUploadActivityRecorder;
use App\Domain\Notification\Mail\BrevoApiTransport;
use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Shared\Actions\SecureImageUpload;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\System\Actions\GetDashboardStats;
use App\Domain\System\Actions\GetReportHistory;
use App\Domain\System\Actions\GetReports;
use App\Domain\System\Actions\LogReportExport;
use App\Http\Requests\Api\V1\Admin\StoreHolidayRequest;
use App\Http\Requests\Api\V1\Admin\StoreWorkingHourRequest;
use App\Http\Requests\Api\V1\Admin\UpdateHolidayRequest;
use App\Http\Requests\Api\V1\Admin\UpdateSettingsRequest;
use App\Http\Requests\Api\V1\Admin\UpdateWorkingHourRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Holiday;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkingHour;
use App\Support\Errors\ErrorReporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mime\Message;

class AdminApiController
{
    public function dashboard(GetDashboardStats $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Admin dashboard loaded');
    }

    public function reports(Request $request, GetReports $action): JsonResponse
    {
        return ApiResponse::success($action->execute($request->query('range', '7d')), 'Reports loaded');
    }

    public function reportHistory(Request $request, GetReportHistory $action): JsonResponse
    {
        return ApiResponse::success(
            $action->execute($request->query('action'), $request->query('search')),
            'Report export history loaded'
        );
    }

    public function logReportExport(Request $request, LogReportExport $action): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|max:50',
            'report_id' => 'required|string|max:100',
            'range' => 'nullable|string|max:20',
            'range_label' => 'nullable|string|max:50',
            'title' => 'nullable|string|max:150',
            'metadata' => 'nullable|array',
            'checksum' => 'nullable|string|max:100',
        ]);

        return ApiResponse::success(
            $action->execute($request->user(), $validated, $request),
            'Report export event recorded',
            201
        );
    }

    public function settings(GetSettings $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Settings loaded');
    }

    public function updateSettings(UpdateSettingsRequest $request, UpdateSettings $action, GetSettings $getSettings): JsonResponse
    {
        $settings = $request->validated('settings', []);
        if (empty($settings)) {
            $input = $request->except(['hero_image', 'page_hero_image', 'page_hero_page', 'about_teaser_image', 'about_shop_image', 'splash_image', 'onboarding_image', 'login_image', 'logo', 'favicon']);
            if (! empty($input)) {
                $settings = $input;
            }
        }

        $uploader = new SecureImageUpload;
        $deferredSettings = [];
        $deferredFiles = [];

        $imageFieldMap = [
            'hero_image' => ['key' => 'hero_image', 'group' => 'hero'],
            'about_teaser_image' => ['key' => 'about_teaser_image', 'group' => 'about'],
            'about_shop_image' => ['key' => 'about_shop_image', 'group' => 'about'],
            'splash_image' => ['key' => 'splash_background_image', 'group' => 'mobile'],
            'onboarding_image' => ['key' => 'onboarding_background_image', 'group' => 'mobile'],
            'login_image' => ['key' => 'login_background_image', 'group' => 'mobile'],
            'logo' => ['key' => 'logo', 'group' => 'general'],
            'favicon' => ['key' => 'favicon', 'group' => 'general'],
        ];

        foreach ($imageFieldMap as $field => $meta) {
            if ($request->hasFile($field)) {
                $rawPath = $uploader->storeFast($request->file($field), 'uploads/settings');
                $settings[] = [
                    'key' => $meta['key'],
                    'value' => '/storage/'.$rawPath,
                    'group' => $meta['group'],
                ];
                $deferredSettings[$meta['key']] = $rawPath;
                $deferredFiles[$meta['key']] = $request->file($field);
            }
        }

        if ($request->hasFile('page_hero_image')) {
            $page = $request->validated('page_hero_page');
            $rawPath = $uploader->storeFast($request->file('page_hero_image'), 'uploads/settings');
            $settingKey = $page === 'home' ? 'hero_image' : "page_hero_{$page}_image";
            $settings[] = [
                'key' => $settingKey,
                'value' => '/storage/'.$rawPath,
                'group' => 'hero',
            ];
            $deferredSettings[$settingKey] = $rawPath;
            $deferredFiles[$settingKey] = $request->file('page_hero_image');
        }

        $action->execute(['settings' => $settings]);

        $recorder = app(MediaUploadActivityRecorder::class);
        foreach ($deferredSettings as $settingKey => $rawPath) {
            $recorder->recordUpload(
                actor: $request->user(),
                contextLabel: 'Website / Brand Image',
                targetLabel: $settingKey,
                file: $deferredFiles[$settingKey] ?? null,
                actionUrl: '/superadmin/websites',
            );

            $uploader->dispatchOptimization(
                rawPath: $rawPath,
                disk: 'public',
                modelClass: Setting::class,
                modelKey: 0,
                attribute: 'value',
                prefixStorage: true,
                actorUserId: $request->user()?->id,
                cacheEntity: 'settings',
                settingKey: $settingKey,
            );
        }

        if (is_array($settings)) {
            $googleSettingKeys = array_values(array_filter(
                array_keys($settings),
                fn ($key): bool => is_string($key) && str_starts_with($key, 'google_')
            ));
            if ($googleSettingKeys !== []) {
                AuditLogger::log(
                    'google_auth_settings_updated',
                    'GoogleAuthentication',
                    null,
                    [],
                    ['keys' => $googleSettingKeys]
                );
            }
        }

        return ApiResponse::success($getSettings->execute(), 'Settings updated');
    }

    public function workingHours(GetWorkingHours $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Working hours loaded');
    }

    public function storeWorkingHour(StoreWorkingHourRequest $request, CreateWorkingHour $action): JsonResponse
    {
        return ApiResponse::success($action->execute($request->validated()), 'Working hour created', 201);
    }

    public function updateWorkingHour(UpdateWorkingHourRequest $request, WorkingHour $workingHour, UpdateWorkingHour $action): JsonResponse
    {
        return ApiResponse::success($action->execute($workingHour, $request->validated()), 'Working hour updated');
    }

    public function deleteWorkingHour(WorkingHour $workingHour, DeleteWorkingHour $action): JsonResponse
    {
        $action->execute($workingHour);

        return ApiResponse::success(null, 'Working hour deleted');
    }

    public function holidays(GetHolidays $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Holidays loaded');
    }

    public function storeHoliday(StoreHolidayRequest $request, CreateHoliday $action): JsonResponse
    {
        return ApiResponse::success($action->execute($request->validated()), 'Holiday created', 201);
    }

    public function updateHoliday(UpdateHolidayRequest $request, Holiday $holiday, UpdateHoliday $action): JsonResponse
    {
        return ApiResponse::success($action->execute($holiday, $request->validated()), 'Holiday updated');
    }

    public function deleteHoliday(Holiday $holiday, DeleteHoliday $action): JsonResponse
    {
        $action->execute($holiday);

        return ApiResponse::success(null, 'Holiday deleted');
    }

    public function updateBarberWorkingHours(Request $request, int $barberId, UpdateBarberWorkingHours $action): JsonResponse
    {
        $hours = $request->input('hours', []);

        return ApiResponse::success($action->execute($barberId, $hours), 'Working hours updated');
    }

    public function customers(GetCustomers $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Customers loaded');
    }

    public function storeCustomer(Request $request, CreateCustomer $action): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        return ApiResponse::success($action->execute($validated), 'Customer created successfully', 201);
    }

    public function customerProfile(int $id, GetCustomerProfile $action): JsonResponse
    {
        return ApiResponse::success($action->execute($id), 'Customer profile loaded');
    }

    public function updateCustomer(Request $request, int $id, UpdateCustomer $action): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', 'unique:users,email,'.$id],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        return ApiResponse::success($action->execute($id, $validated), 'Customer updated successfully');
    }

    public function updateCustomerStatus(Request $request, int $id, UpdateCustomerStatus $action): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', 'in:active,suspended,deactivated'],
        ]);

        $result = $action->execute($id, $validated);
        AuditLogger::log('customer_status_updated', 'CustomerManagement', null, [], $validated, 'User', $id);

        return ApiResponse::success($result, 'Customer status updated successfully');
    }

    public function resetCustomerPassword(Request $request, int $id, ResetCustomerPassword $action): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $result = $action->execute($id, $validated['password']);
        AuditLogger::log('customer_password_reset', 'CustomerManagement', null, [], [], 'User', $id);

        return ApiResponse::success($result, 'Customer password reset successfully');
    }

    public function deleteCustomer(int $id, DeleteCustomer $action): JsonResponse
    {
        $action->execute($id);
        AuditLogger::log('customer_deleted', 'CustomerManagement', null, [], [], 'User', $id);

        return ApiResponse::success(null, 'Customer deleted successfully');
    }

    public function logs(GetAuditLogs $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Logs loaded');
    }

    public function verifications(Request $request, GetVerifications $action): JsonResponse
    {
        return ApiResponse::success($action->execute($request->only(['search', 'filter'])), 'Verifications loaded');
    }

    public function verificationStats(GetVerificationStats $action): JsonResponse
    {
        return ApiResponse::success($action->execute(), 'Verification stats loaded');
    }

    public function verifyAppointment(int $id, VerifyAppointment $action, Request $request): JsonResponse
    {
        return ApiResponse::success(new AppointmentResource($action->execute($id, $request->user())), 'Appointment verified');
    }

    public function analytics(Request $request, GetReports $action): JsonResponse
    {
        return ApiResponse::success($action->execute($request->query('range', '7d')), 'Analytics loaded');
    }

    public function testBrevoConnection(Request $request): JsonResponse
    {
        $throttleKey = 'admin-brevo-connection-test:'.($request->user() ? $request->user()->id : $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ApiResponse::error(
                "Brevo connection test rate limit reached. Please wait {$seconds} seconds before testing again.",
                ['retry_after' => $seconds],
                429,
                'TOO_MANY_REQUESTS'
            );
        }
        RateLimiter::hit($throttleKey, 60);

        BrevoMailConfigurator::hydrate(true, true);
        $brevoKey = trim((string) (config('mail.mailers.brevo.key') ?: config('services.brevo.key')));
        $smtpFallback = BrevoApiTransport::createSmtpFallback(
            (string) config('mail.mailers.smtp.host', ''),
            (int) config('mail.mailers.smtp.port', 587),
            (string) config('mail.mailers.smtp.username', ''),
            (string) config('mail.mailers.smtp.password', ''),
        );
        $smtpFallbackConfigured = $smtpFallback !== null;

        if ($brevoKey === '' && ! $smtpFallbackConfigured) {
            return ApiResponse::error(
                'No Brevo API key or SMTP relay credentials are configured. Save credentials before testing.',
                [],
                422,
                'BREVO_NOT_CONFIGURED'
            );
        }

        if ($brevoKey !== '') {
            $baseUrl = rtrim((string) config('services.brevo.base_url', 'https://api.brevo.com/v3'), '/');

            try {
                $accountResponse = Http::withHeaders([
                    'api-key' => $brevoKey,
                    'Accept' => 'application/json',
                ])
                    ->timeout(10)
                    ->get("{$baseUrl}/account");
            } catch (\Throwable $exception) {
                Log::warning('Brevo API connection test could not reach Brevo', [
                    'exception' => $exception->getMessage(),
                ]);

                return ApiResponse::error(
                    'Could not reach the Brevo API. Check the backend outbound connection and try again.',
                    ['smtp_fallback_configured' => $smtpFallbackConfigured],
                    422,
                    'BREVO_CONNECTION_FAILED'
                );
            }

            if (! $accountResponse->successful()) {
                $providerMessage = $accountResponse->json('message');
                $providerMessage = is_string($providerMessage) && trim($providerMessage) !== ''
                    ? trim($providerMessage)
                    : 'Brevo rejected the API key.';

                return ApiResponse::error(
                    'Brevo API connection failed: '.$providerMessage,
                    [
                        'provider_status' => $accountResponse->status(),
                        'smtp_fallback_configured' => $smtpFallbackConfigured,
                    ],
                    422,
                    'BREVO_CONNECTION_FAILED'
                );
            }

            $senderSummaries = [];
            try {
                $sendersResponse = Http::withHeaders([
                    'api-key' => $brevoKey,
                    'Accept' => 'application/json',
                ])
                    ->timeout(10)
                    ->get("{$baseUrl}/senders");

                if ($sendersResponse->successful()) {
                    $senders = $sendersResponse->json('senders', []);
                    if (is_array($senders)) {
                        foreach ($senders as $sender) {
                            if (! is_array($sender)) {
                                continue;
                            }
                            $senderSummaries[] = [
                                'name' => (string) ($sender['email'] ?? $sender['name'] ?? ''),
                                'status' => ! empty($sender['active']) ? 'verified' : 'inactive',
                            ];
                        }
                    }
                }
            } catch (\Throwable) {
                // Non-fatal if sender list lookup fails while account auth succeeds
            }

            $verifiedSenderEmails = array_values(array_map(
                static fn (array $sender): string => strtolower($sender['name']),
                array_filter(
                    $senderSummaries,
                    static fn (array $sender): bool => $sender['status'] === 'verified' && $sender['name'] !== ''
                )
            ));
            $configuredSender = strtolower(trim((string) config('mail.from.address', '')));
            $senderVerified = $configuredSender !== '' && in_array($configuredSender, $verifiedSenderEmails, true);

            return ApiResponse::success([
                'connected' => true,
                'provider' => 'brevo_api',
                'account_email' => (string) ($accountResponse->json('email') ?? ''),
                'configured_sender' => $configuredSender,
                'sender_verified' => $senderVerified,
                'smtp_fallback_configured' => $smtpFallbackConfigured,
                'domain_count' => count($senderSummaries),
                'verified_domain_count' => count($verifiedSenderEmails),
                'domains' => $senderSummaries,
            ], $configuredSender !== '' && ! $senderVerified
                ? "Brevo API connected, but From Sender Email ({$configuredSender}) is not verified in Brevo."
                : 'Brevo API connection successful. No email was sent.');
        }

        try {
            $smtpFallback->start();
            $smtpFallback->stop();
        } catch (\Throwable $exception) {
            return ApiResponse::error(
                'Brevo SMTP fallback connection failed: '.$exception->getMessage(),
                ['provider' => 'brevo_smtp', 'smtp_fallback_configured' => true],
                422,
                'BREVO_SMTP_CONNECTION_FAILED'
            );
        }

        return ApiResponse::success([
            'connected' => true,
            'provider' => 'brevo_smtp',
            'smtp_fallback_configured' => true,
            'domain_count' => 0,
            'verified_domain_count' => 0,
            'domains' => [],
        ], 'Brevo SMTP relay connection successful. No email was sent.');
    }

    public function testResendConnection(Request $request): JsonResponse
    {
        BrevoMailConfigurator::hydrate();
        $resendKey = trim((string) (config('mail.mailers.resend.key') ?: config('services.resend.key')));
        $brevoKey = trim((string) (config('mail.mailers.brevo.key') ?: config('services.brevo.key')));

        if ($brevoKey !== '' || ($resendKey === '' && BrevoMailConfigurator::hasSmtpFallbackConfigured())) {
            return $this->testBrevoConnection($request);
        }

        $throttleKey = 'admin-resend-connection-test:'.($request->user() ? $request->user()->id : $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ApiResponse::error(
                "Resend connection test rate limit reached. Please wait {$seconds} seconds before testing again.",
                ['retry_after' => $seconds],
                429,
                'TOO_MANY_REQUESTS'
            );
        }
        RateLimiter::hit($throttleKey, 60);

        if ($resendKey === '') {
            return ApiResponse::error(
                'No Brevo or Resend API key is configured. Save a key before testing the connection.',
                [],
                422,
                'MAIL_NOT_CONFIGURED'
            );
        }

        try {
            $response = Http::withToken($resendKey)
                ->acceptJson()
                ->timeout(10)
                ->get('https://api.resend.com/domains');
        } catch (\Throwable $exception) {
            Log::warning('Resend API connection test could not reach Resend', [
                'exception' => $exception->getMessage(),
            ]);

            return ApiResponse::error(
                'Could not reach the Resend API. Check the backend outbound connection and try again.',
                [],
                422,
                'RESEND_CONNECTION_FAILED'
            );
        }

        if (! $response->successful()) {
            $providerMessage = $response->json('message');
            $providerMessage = is_string($providerMessage) && trim($providerMessage) !== ''
                ? trim($providerMessage)
                : 'Resend rejected the API key or the key lacks permission to list domains.';

            return ApiResponse::error(
                'Resend API connection failed: '.$providerMessage,
                ['provider_status' => $response->status()],
                422,
                'RESEND_CONNECTION_FAILED'
            );
        }

        $domains = $response->json('data', []);
        $domains = is_array($domains) ? $domains : [];
        $domainSummaries = [];
        foreach ($domains as $domain) {
            if (! is_array($domain)) {
                continue;
            }

            $domainSummaries[] = [
                'name' => (string) ($domain['name'] ?? ''),
                'status' => (string) ($domain['status'] ?? 'unknown'),
            ];
        }

        $verifiedDomainCount = count(array_filter(
            $domainSummaries,
            static fn (array $domain): bool => strtolower($domain['status']) === 'verified'
        ));

        return ApiResponse::success([
            'connected' => true,
            'domain_count' => count($domainSummaries),
            'verified_domain_count' => $verifiedDomainCount,
            'domains' => $domainSummaries,
        ], 'Resend API connection successful. No email was sent.');
    }

    public function testEmail(Request $request): JsonResponse
    {
        $to = (string) $request->validate(['to' => ['required', 'email']])['to'];

        // Guard against rapid duplicate test dispatches (respect Resend rate limits)
        $throttleKey = 'admin-test-email:'.($request->user() ? $request->user()->id : $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ApiResponse::error(
                "Email test rate limit reached. Please wait {$seconds} seconds before testing again.",
                ['retry_after' => $seconds],
                429,
                'TOO_MANY_REQUESTS'
            );
        }
        RateLimiter::hit($throttleKey, 60);

        $admin = $request->user();
        $notification = null;
        if ($admin) {
            $notification = Notification::create([
                'recipient_id' => $admin->id,
                'recipient_type' => 'user',
                'type' => 'brevo_connection_test',
                'category' => 'account',
                'title' => 'Brevo Connection Test',
                'message' => "Test email dispatched to {$to}",
                'data' => ['test_recipient' => $to],
                'is_read' => true,
            ]);
        }

        $delivery = null;
        if ($notification) {
            $delivery = NotificationDelivery::create([
                'notification_id' => $notification->id,
                'channel' => 'email',
                'recipient_email' => $to,
                'status' => 'pending',
                'attempts' => 1,
                'last_attempt_at' => now(),
            ]);
        }

        BrevoMailConfigurator::hydrate(true, true);

        $activeMailer = (string) config('mail.default');
        $brevoKey = trim((string) (config('mail.mailers.brevo.key') ?: config('services.brevo.key')));
        $resendKey = trim((string) (config('mail.mailers.resend.key') ?: config('services.resend.key')));
        $hasSmtp = BrevoMailConfigurator::hasSmtpFallbackConfigured();
        $hasActiveTransport = ($activeMailer === 'brevo' && ($brevoKey !== '' || $hasSmtp))
            || ($activeMailer === 'smtp' && $hasSmtp)
            || ($activeMailer === 'resend' && $resendKey !== '');

        if (! $hasActiveTransport) {
            $failureReason = 'Email transport is not configured. Save your Brevo API key (or SMTP relay credentials) and verified sender address first.';
            if ($delivery) {
                $delivery->update([
                    'status' => 'failed',
                    'failure_code' => 'MAIL_NOT_CONFIGURED',
                    'failure_reason' => $failureReason,
                ]);
            }
            if ($notification) {
                $notification->update(['message' => "Test email dispatch failed: {$failureReason}"]);
            }

            Log::error('Admin test email rejected because no mail transport is configured', [
                'active_mailer' => $activeMailer,
            ]);

            return ApiResponse::error($failureReason, [], 503, 'MAIL_NOT_CONFIGURED');
        }

        $fromAddress = (string) (config('mail.from.address') ?: '');
        $fromName = (string) (config('mail.from.name') ?: 'CandyCutz Luxury Grooming');
        if (in_array(strtolower($fromName), ['candycutz', 'candycutz project', 'laravel'], true)) {
            $fromName = 'CandyCutz Luxury Grooming';
        }

        $providerName = $activeMailer === 'resend' ? 'Resend' : 'Brevo';
        $transportLabel = match (true) {
            $activeMailer === 'brevo' && $brevoKey !== '' && $hasSmtp => 'Brevo API / HTTPS (+ SMTP Fallback)',
            $activeMailer === 'brevo' && $brevoKey !== '' => 'Brevo API / HTTPS',
            $activeMailer === 'resend' => 'Resend API / HTTPS',
            default => 'Brevo SMTP Relay',
        };

        $viewData = [
            'recipient' => $to,
            'fromAddress' => $fromAddress,
            'fromName' => $fromName,
            'providerName' => $providerName,
            'transportLabel' => $transportLabel,
            'dispatchedAt' => now()->format('M d, Y • g:i A T'),
            'environment' => app()->environment(),
            'adminUrl' => rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:5173')), '/').'/admin/brevo',
        ];

        $providerMessageId = null;
        try {
            $sentMessage = Mail::send('mail.connection-test', $viewData, function ($message) use ($to, $fromAddress, $fromName, $providerName) {
                $message->to($to)
                    ->from($fromAddress, $fromName)
                    ->subject("CandyCutz — {$providerName} Connection Test");
            });

            $originalMessage = $sentMessage?->getSymfonySentMessage()?->getOriginalMessage();
            $providerMessageId = $originalMessage instanceof Message
                ? $originalMessage->getHeaders()->get('X-Brevo-Message-Id')?->getBodyAsString()
                : null;

            if ($delivery) {
                $delivery->update([
                    'status' => 'delivered',
                    'delivered_at' => now(),
                    'provider_reference' => $providerMessageId ?: strtolower($providerName).'-test-'.uniqid(),
                ]);
            }
        } catch (\Throwable $exception) {
            Log::error('Test email failed', [
                'provider' => $providerName,
                'recipient' => $to,
                'error' => $exception->getMessage(),
            ]);

            try {
                app(ErrorReporter::class)->report($exception);
            } catch (\Throwable) {
                // Safeguard against error reporter failures
            }

            if ($delivery) {
                $delivery->update([
                    'status' => 'failed',
                    'failure_code' => 'EMAIL_FAILED',
                    'failure_reason' => $exception->getMessage(),
                ]);
            }

            $rawMsg = $exception->getMessage();
            $userMessage = $rawMsg ?: "Unable to send test email. Please check your {$providerName} API key, SMTP settings, and verified sender email.";
            if ($notification) {
                $notification->update(['message' => "Test email dispatch failed: {$userMessage}"]);
            }

            return ApiResponse::error(
                $userMessage,
                ['error_details' => $rawMsg],
                422,
                'EMAIL_FAILED'
            );
        }

        return ApiResponse::success([
            'sent_to' => $to,
            'from_address' => $fromAddress,
            'message_id' => $providerMessageId,
            'delivery_id' => $delivery?->id,
        ], 'Test email sent successfully');
    }

    public function bankDetails(): JsonResponse
    {
        $bankName = Setting::getValue('bank_name')
            ?? Setting::getValue('manual_transfer_bank')
            ?? config('payments.gateways.manual_transfer.default_bank_name', 'Sterling Bank');

        $accountName = Setting::getValue('account_name')
            ?? Setting::getValue('manual_transfer_account_name')
            ?? config('payments.gateways.manual_transfer.default_account_name', 'NextGen PG');

        $accountNumber = Setting::getValue('account_number')
            ?? Setting::getValue('manual_transfer_account_number')
            ?? config('payments.gateways.manual_transfer.default_account_number', '5261935770');

        $instructions = Setting::getValue('payment_instructions')
            ?? 'Please include your Booking Reference in your transfer remarks to speed up instant confirmation.';

        $gatewayTitle = Setting::getValue('payment_gateway_title')
            ?? 'MTN FlyX Registration • CandyCutz';

        $expiryMinutes = (int) (Setting::getValue('payment_expiry_minutes') ?? 120);

        $noticeText = Setting::getValue('payment_notice_text')
            ?? 'Before transferring, make sure the account name shown by your bank matches the one provided below.';

        $rawChannels = Setting::getValue('payment_channels');
        $channels = $rawChannels ? json_decode($rawChannels, true) : ['bank_transfer', 'ussd', 'bank_account', 'nqr', 'card'];

        $ussdTemplate = Setting::getValue('ussd_code_template')
            ?? '*737*2*{amount}*{account_number}#';

        $autoConfirm = filter_var(Setting::getValue('payment_auto_confirm', '0'), FILTER_VALIDATE_BOOLEAN);

        return ApiResponse::success([
            'bank_name' => (string) $bankName,
            'account_name' => (string) $accountName,
            'account_number' => (string) $accountNumber,
            'instructions' => (string) $instructions,
            'payment_gateway_title' => (string) $gatewayTitle,
            'payment_expiry_minutes' => $expiryMinutes,
            'payment_notice_text' => (string) $noticeText,
            'payment_channels' => is_array($channels) ? $channels : ['bank_transfer', 'ussd', 'bank_account', 'nqr', 'card'],
            'ussd_code_template' => (string) $ussdTemplate,
            'auto_confirm' => (bool) $autoConfirm,
        ], 'Bank account details loaded');
    }

    public function updateBankDetails(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:50'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'payment_gateway_title' => ['nullable', 'string', 'max:150'],
            'payment_expiry_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'payment_notice_text' => ['nullable', 'string', 'max:500'],
            'payment_channels' => ['nullable', 'array'],
            'payment_channels.*' => ['string', 'in:bank_transfer,ussd,bank_account,nqr,card'],
            'ussd_code_template' => ['nullable', 'string', 'max:100'],
            'auto_confirm' => ['nullable', 'boolean'],
        ]);

        Setting::updateOrCreate(['key' => 'bank_name'], ['value' => $validated['bank_name'], 'group' => 'payment']);
        Setting::updateOrCreate(['key' => 'account_name'], ['value' => $validated['account_name'], 'group' => 'payment']);
        Setting::updateOrCreate(['key' => 'account_number'], ['value' => $validated['account_number'], 'group' => 'payment']);

        // Keep manual_transfer_* aliases in sync
        Setting::updateOrCreate(['key' => 'manual_transfer_bank'], ['value' => $validated['bank_name'], 'group' => 'payment']);
        Setting::updateOrCreate(['key' => 'manual_transfer_account_name'], ['value' => $validated['account_name'], 'group' => 'payment']);
        Setting::updateOrCreate(['key' => 'manual_transfer_account_number'], ['value' => $validated['account_number'], 'group' => 'payment']);

        if (array_key_exists('instructions', $validated)) {
            Setting::updateOrCreate(['key' => 'payment_instructions'], ['value' => $validated['instructions'] ?? '', 'group' => 'payment']);
        }

        if (array_key_exists('payment_gateway_title', $validated) && $validated['payment_gateway_title'] !== null) {
            Setting::updateOrCreate(['key' => 'payment_gateway_title'], ['value' => $validated['payment_gateway_title'], 'group' => 'payment']);
        }

        if (array_key_exists('payment_expiry_minutes', $validated) && $validated['payment_expiry_minutes'] !== null) {
            Setting::updateOrCreate(['key' => 'payment_expiry_minutes'], ['value' => (string) $validated['payment_expiry_minutes'], 'group' => 'payment']);
        }

        if (array_key_exists('payment_notice_text', $validated) && $validated['payment_notice_text'] !== null) {
            Setting::updateOrCreate(['key' => 'payment_notice_text'], ['value' => $validated['payment_notice_text'], 'group' => 'payment']);
        }

        if (array_key_exists('payment_channels', $validated) && is_array($validated['payment_channels'])) {
            Setting::updateOrCreate(['key' => 'payment_channels'], ['value' => json_encode($validated['payment_channels']), 'group' => 'payment']);
        }

        if (array_key_exists('ussd_code_template', $validated) && $validated['ussd_code_template'] !== null) {
            Setting::updateOrCreate(['key' => 'ussd_code_template'], ['value' => $validated['ussd_code_template'], 'group' => 'payment']);
        }

        if (array_key_exists('auto_confirm', $validated)) {
            Setting::updateOrCreate(['key' => 'payment_auto_confirm'], ['value' => $validated['auto_confirm'] ? '1' : '0', 'group' => 'payment']);
        }

        Cache::forget('appointment_resource:bank_settings');
        Cache::forget('paystack_gateway_credentials');

        return ApiResponse::success([
            'bank_name' => $validated['bank_name'],
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'],
            'instructions' => $validated['instructions'] ?? '',
            'payment_gateway_title' => $validated['payment_gateway_title'] ?? Setting::getValue('payment_gateway_title') ?? 'MTN FlyX Registration • CandyCutz',
            'payment_expiry_minutes' => (int) ($validated['payment_expiry_minutes'] ?? Setting::getValue('payment_expiry_minutes') ?? 120),
            'payment_notice_text' => $validated['payment_notice_text'] ?? Setting::getValue('payment_notice_text') ?? 'Before transferring, make sure the account name shown by your bank matches the one provided below.',
            'payment_channels' => $validated['payment_channels'] ?? ['bank_transfer', 'ussd', 'bank_account', 'nqr', 'card'],
            'ussd_code_template' => $validated['ussd_code_template'] ?? '*737*2*{amount}*{account_number}#',
            'auto_confirm' => array_key_exists('auto_confirm', $validated)
                ? (bool) $validated['auto_confirm']
                : filter_var(Setting::getValue('payment_auto_confirm', '0'), FILTER_VALIDATE_BOOLEAN),
        ], 'Bank account details saved to database successfully');
    }

    public function getPaystackSettings(): JsonResponse
    {
        $publicKey = Setting::getValue('paystack_public_key') ?? config('services.paystack.public_key', '');
        $secretKey = Setting::getValue('paystack_secret_key') ?? config('services.paystack.secret_key', '');

        $maskedSecret = '';
        if (! empty($secretKey)) {
            $len = strlen($secretKey);
            $maskedSecret = $len > 10 ? substr($secretKey, 0, 7).'...'.substr($secretKey, -4) : '********';
        }

        $appUrl = rtrim(config('app.url') ?? 'http://localhost:8000', '/');
        $webhookUrl = $appUrl.'/api/v1/payments/webhook';

        $defaultGateway = Setting::getValue('payment_default_gateway')
            ?: config('payments.default', 'paystack');

        return ApiResponse::success([
            'public_key' => $publicKey,
            'is_secret_set' => ! empty($secretKey),
            'masked_secret_key' => $maskedSecret,
            'webhook_url' => $webhookUrl,
            'is_live' => str_starts_with((string) $publicKey, 'pk_live_'),
            'default_gateway' => $defaultGateway,
            'pass_fee_to_customer' => filter_var(Setting::getValue('payment_pass_fee_to_customer', '1'), FILTER_VALIDATE_BOOLEAN),
        ], 'Paystack settings retrieved');
    }

    public function updatePaystackSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'public_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'default_gateway' => ['nullable', 'string', 'in:paystack,manual_transfer'],
            'pass_fee_to_customer' => ['nullable', 'boolean'],
        ]);

        if (array_key_exists('public_key', $validated) && $validated['public_key'] !== null) {
            Setting::updateOrCreate(
                ['key' => 'paystack_public_key'],
                ['value' => trim($validated['public_key']), 'group' => 'payment']
            );
        }

        if (! empty($validated['secret_key']) && ! str_starts_with(trim($validated['secret_key']), '••••')) {
            Setting::updateOrCreate(
                ['key' => 'paystack_secret_key'],
                ['value' => trim($validated['secret_key']), 'group' => 'secrets']
            );
        }

        if (! empty($validated['default_gateway'])) {
            Setting::updateOrCreate(
                ['key' => 'payment_default_gateway'],
                ['value' => trim($validated['default_gateway']), 'group' => 'payment']
            );
        }

        if (array_key_exists('pass_fee_to_customer', $validated) && $validated['pass_fee_to_customer'] !== null) {
            Setting::updateOrCreate(
                ['key' => 'payment_pass_fee_to_customer'],
                ['value' => $validated['pass_fee_to_customer'] ? '1' : '0', 'group' => 'payment']
            );
        }

        Cache::forget('paystack_gateway_credentials');

        AuditLogger::log('paystack_settings_updated', 'Payments', null, [], [
            'default_gateway' => $validated['default_gateway'] ?? null,
            'secret_rotated' => ! empty($validated['secret_key']),
            'pass_fee_to_customer' => $validated['pass_fee_to_customer'] ?? null,
        ]);

        return ApiResponse::success(null, 'Paystack settings updated successfully');
    }

    public function unlinkGoogleAccount(int $id): JsonResponse
    {
        $user = User::query()->find($id);
        if (! $user) {
            return ApiResponse::error('Customer account not found.', [], 404);
        }
        if (strtolower((string) $user->auth_provider) !== 'google') {
            return ApiResponse::error('This customer is not linked to Google.', [], 422);
        }

        $oldProvider = $user->auth_provider;
        $user->update([
            'auth_provider' => 'local',
            'provider_id' => null,
        ]);

        AuditLogger::log(
            'google_account_unlinked',
            'GoogleAuthentication',
            $user,
            ['auth_provider' => $oldProvider, 'provider_id' => 'present'],
            ['auth_provider' => 'local', 'provider_id' => null]
        );

        return ApiResponse::success([
            'id' => $user->id,
            'auth_provider' => 'local',
        ], 'Google account link removed. Reset the local password before password login.');
    }

    public function testGoogleAuthConnection(Request $request): JsonResponse
    {
        $enabled = filter_var(
            Setting::query()->where('key', 'google_auth_enabled')->value('value') ?? true,
            FILTER_VALIDATE_BOOLEAN
        );
        if (! $enabled) {
            return ApiResponse::error(
                'Google sign-in is disabled. Enable it before testing the connection.',
                ['enabled' => false],
                422
            );
        }

        $dbClientId = trim((string) (Setting::query()->where('key', 'google_client_id')->value('value') ?? ''));
        $envClientId = trim((string) config('services.google.client_id', ''));
        $clientId = trim((string) ($request->input('client_id') ?: $dbClientId ?: $envClientId));
        $storageSource = $dbClientId !== '' ? 'database' : ($envClientId !== '' ? 'environment' : 'unsaved');

        if ($clientId === '') {
            return ApiResponse::error(
                'Google Client ID is not configured. Save the Web Client ID before testing.',
                [],
                422
            );
        }

        if (! str_ends_with($clientId, '.apps.googleusercontent.com')) {
            return ApiResponse::error(
                'The saved value is not a valid Google OAuth Web Client ID.',
                [],
                422
            );
        }

        try {
            $response = Http::timeout(10)->get(
                'https://accounts.google.com/.well-known/openid-configuration'
            );

            if (! $response->successful()) {
                return ApiResponse::error(
                    'Google could not be reached for the connection test.',
                    ['http_status' => $response->status()],
                    502
                );
            }

            $discovery = $response->json();
            if (! is_array($discovery)
                || ($discovery['issuer'] ?? null) !== 'https://accounts.google.com'
                || empty($discovery['jwks_uri'])
                || empty($discovery['authorization_endpoint'])
                || empty($discovery['token_endpoint'])
            ) {
                return ApiResponse::error(
                    'Google returned an incomplete OAuth discovery configuration.',
                    [],
                    502
                );
            }

            return ApiResponse::success([
                'connected' => true,
                'client_id' => $clientId,
                'storage_source' => $storageSource,
                'issuer' => $discovery['issuer'],
                'authorization_endpoint' => $discovery['authorization_endpoint'],
                'token_endpoint' => $discovery['token_endpoint'],
                'message' => 'Google OAuth configuration and Google service reachability verified.',
            ], 'Google connection successful');
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'Failed to reach Google OAuth services: '.$e->getMessage(),
                [],
                500
            );
        }
    }

    public function testPaystackConnection(Request $request): JsonResponse
    {
        $secretKey = $request->input('secret_key');
        if (empty($secretKey)) {
            $secretKey = Setting::getValue('paystack_secret_key') ?? config('services.paystack.secret_key');
        }

        if (empty($secretKey)) {
            return ApiResponse::error('Paystack Secret Key is not configured. Please enter or save your secret key first.', [], 422);
        }

        try {
            $response = Http::withToken($secretKey)
                ->timeout(10)
                ->get('https://api.paystack.co/integration/payment_session_timeout');

            if ($response->successful()) {
                $data = $response->json();
                $isLive = str_starts_with($secretKey, 'sk_live_');

                // Try to get balance info if available
                $balanceInfo = null;
                try {
                    $balRes = Http::withToken($secretKey)->timeout(5)->get('https://api.paystack.co/balance');
                    if ($balRes->successful()) {
                        $balanceInfo = $balRes->json('data');
                    }
                } catch (\Throwable) {
                    // Non-critical if balance read fails
                }

                return ApiResponse::success([
                    'connected' => true,
                    'mode' => $isLive ? 'live' : 'test',
                    'message' => 'Paystack connection verified successfully in '.($isLive ? 'LIVE' : 'TEST').' mode.',
                    'details' => $data['data'] ?? null,
                    'balance' => $balanceInfo,
                ], 'Paystack connection successful');
            }

            $errorMessage = $response->json('message') ?? 'Invalid API key or unauthorized';

            return ApiResponse::error('Paystack connection failed: '.$errorMessage, [], 400);
        } catch (\Throwable $e) {
            return ApiResponse::error('Failed to reach Paystack API: '.$e->getMessage(), [], 500);
        }
    }
}
