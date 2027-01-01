<?php

declare(strict_types=1);

use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\ErrorEvent;
use App\Models\ErrorGroup;
use App\Models\Notification;
use App\Models\User;
use App\Support\Errors\AuthException;
use App\Support\Errors\BookingException;
use App\Support\Errors\ErrorCode;
use App\Support\Errors\RateLimitForensicsService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function () {
    ErrorEvent::truncate();
    ErrorGroup::truncate();
    app(RateLimitForensicsService::class)->clearSpool();

    Route::middleware('api')->group(function () {
        Route::get('/api/v1/_test/auth-expired', function () {
            throw AuthException::tokenExpired('Your token has expired.');
        });

        Route::get('/api/v1/_test/slot-taken', function () {
            throw BookingException::slotTaken('That slot is gone.', ['slot_id' => 123]);
        });

        Route::get('/api/v1/_test/validation-error', function () {
            throw ValidationException::withMessages([
                'email' => ['The email field is required.'],
            ]);
        });

        Route::get('/api/v1/_test/not-found', function () {
            throw new NotFoundHttpException('Item does not exist.');
        });

        Route::get('/api/v1/_test/unhandled-500', function () {
            throw new RuntimeException('Secret database connection string in error');
        });

        Route::get('/api/v1/_test/schema-drift', function () {
            $previous = new PDOException('Unknown column approval_status', 0);
            $previous->errorInfo = ['42S22', 1054, 'Unknown column approval_status'];

            throw new QueryException(
                'mysql',
                'select * from services where approval_status = ?',
                ['approved'],
                $previous
            );
        });

        Route::post('/api/v1/_test/sensitive-input', function (Request $request) {
            throw new RuntimeException('Failed while processing payment or login');
        });
    });
});

it('renders typed AuthException with standard envelope, request_id, and records error group and event', function () {
    $response = $this->withHeader('X-Request-Id', 'req_test123456789012345678')
        ->getJson('/api/v1/_test/auth-expired');

    $response->assertStatus(401);
    $response->assertHeader('X-Request-Id', 'req_test123456789012345678');

    $response->assertJson([
        'success' => false,
        'message' => 'Your token has expired.',
        'error' => [
            'code' => ErrorCode::AUTH_TOKEN_EXPIRED->value,
            'message' => 'Your token has expired.',
            'category' => 'auth',
            'action' => 'logout',
            'retryable' => false,
            'request_id' => 'req_test123456789012345678',
            'docs' => '/docs/errors#AUTH_TOKEN_EXPIRED',
        ],
        'request_id' => 'req_test123456789012345678',
        'code' => 401,
    ]);

    expect(ErrorGroup::count())->toBe(1);
    expect(ErrorEvent::count())->toBe(1);

    $group = ErrorGroup::first();
    expect($group->error_code)->toBe(ErrorCode::AUTH_TOKEN_EXPIRED->value);
    expect($group->category)->toBe('auth');
    expect($group->occurrences)->toBe(1);

    $event = ErrorEvent::first();
    expect($event->request_id)->toBe('req_test123456789012345678');
    expect($event->http_status)->toBe(401);
});

it('renders BookingException with context and action fix_input', function () {
    $response = $this->getJson('/api/v1/_test/slot-taken');

    $response->assertStatus(409);
    $response->assertJsonPath('error.code', ErrorCode::BOOKING_SLOT_TAKEN->value);
    $response->assertJsonPath('error.action', 'fix_input');
    $response->assertJsonPath('error.category', 'booking');
    $response->assertJsonPath('error.details.context.slot_id', 123);

    expect(ErrorGroup::where('error_code', ErrorCode::BOOKING_SLOT_TAKEN->value)->count())->toBe(1);
    expect(ErrorEvent::count())->toBe(1);
});

it('renders ValidationException with field errors in details', function () {
    $response = $this->getJson('/api/v1/_test/validation-error');

    $response->assertStatus(422);
    $response->assertJsonPath('error.code', ErrorCode::VALIDATION_FAILED->value);
    $response->assertJsonPath('error.action', 'fix_input');
    $response->assertJsonPath('error.details.field_errors.email.0', 'The email field is required.');
});

it('masks unhandled 500 error messages in production mode while storing trace in event', function () {
    $originalEnv = app()->environment();

    // Force production environment
    app()->detectEnvironment(fn () => 'production');

    $response = $this->getJson('/api/v1/_test/unhandled-500');

    $response->assertStatus(500);
    $response->assertJsonPath('error.code', ErrorCode::SERVER_ERROR->value);
    $response->assertJsonPath('error.action', 'contact_support');

    // Message must NOT leak internal secret string
    expect($response->json('message'))->not->toContain('Secret database connection string');
    expect($response->json('error.message'))->not->toContain('Secret database connection string');

    // But stored ErrorEvent must preserve it for operators
    $event = ErrorEvent::where('exception_class', RuntimeException::class)->first();
    expect($event)->not->toBeNull();
    expect($event->message)->toContain('Secret database connection string');
    expect($event->trace)->not->toBeEmpty();

    // Restore environment
    app()->detectEnvironment(fn () => $originalEnv);
});

it('masks unhandled 500 messages outside production', function () {
    $response = $this->getJson('/api/v1/_test/unhandled-500');

    $response->assertStatus(500);
    $response->assertJsonPath('error.code', ErrorCode::SERVER_ERROR->value);
    expect($response->getContent())->not->toContain('Secret database connection string');
});

it('does not expose SQL details for schema errors', function () {
    $response = $this->getJson('/api/v1/_test/schema-drift');

    $response->assertStatus(500);
    $response->assertJsonPath('error.code', ErrorCode::SCHEMA_DRIFT->value);
    expect($response->getContent())
        ->not->toContain('approval_status')
        ->not->toContain('SELECT')
        ->not->toContain('SQLSTATE');
});

it('redacts sensitive credentials such as password, token, and receipts from stored error events', function () {
    $fakeFile = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

    $response = $this->postJson('/api/v1/_test/sensitive-input', [
        'email' => 'client@candycutz.com',
        'password' => 'hunter2',
        'token' => 'super_secret_jwt_token_value',
        'card' => '4111111111111111',
        'receipt' => $fakeFile,
        'safe_note' => 'Please cut it fresh',
    ]);

    $response->assertStatus(500);

    $event = ErrorEvent::first();
    expect($event)->not->toBeNull();

    $input = $event->context['request_input'] ?? [];

    // Sensitive keys must be redacted
    expect($input['password'] ?? null)->toBe('[REDACTED]');
    expect($input['token'] ?? null)->toBe('[REDACTED]');
    expect($input['card'] ?? null)->toBe('[REDACTED]');
    expect($input['receipt'] ?? null)->toBe('[REDACTED]');
    expect($input['safe_note'] ?? null)->toBe('Please cut it fresh');

    // Ensure raw secret string never appears in entire context JSON
    $rawContext = json_encode($event->context);
    expect($rawContext)->not->toContain('hunter2');
    expect($rawContext)->not->toContain('super_secret_jwt_token_value');
    expect($rawContext)->not->toContain('4111111111111111');
});

it('replays fallback error log entries into error_groups and error_events tables', function () {
    $logDir = storage_path('logs');
    $date = Carbon::now()->format('Y-m-d');
    $testLogFile = "{$logDir}/error-fallback-{$date}.log";

    $dummyEntry = [
        'timestamp' => Carbon::now()->toIso8601String(),
        'fallback_reason' => 'Database connection offline during report',
        'error_code' => ErrorCode::DB_UNAVAILABLE->value,
        'exception_class' => 'Illuminate\\Database\\QueryException',
        'message' => 'SQLSTATE[HY000] [2002] Connection refused',
        'file' => 'vendor/laravel/framework/src/Illuminate/Database/Connection.php',
        'line' => 700,
        'request_id' => 'req_fallback_test_9999',
        'route_uri' => 'api/v1/appointments',
    ];

    File::put($testLogFile, json_encode($dummyEntry)."\n");

    expect(File::exists($testLogFile))->toBeTrue();

    // Run replay command
    $this->artisan('errors:replay')->assertSuccessful();

    // Verify imported
    expect(ErrorGroup::where('error_code', ErrorCode::DB_UNAVAILABLE->value)->exists())->toBeTrue();
    $event = ErrorEvent::where('request_id', 'req_fallback_test_9999')->first();
    expect($event)->not->toBeNull();
    expect($event->message)->toContain('Connection refused');

    // File must be cleaned up
    expect(File::exists($testLogFile))->toBeFalse();
});

it('captures 429 rate-limit forensics (who/what/why), notifies super admins on burst, and clears cooldown via remediation', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
    $customer = User::factory()->create([
        'role' => 'customer',
        'name' => 'Burst User',
        'email' => 'burst@candycutz.com',
        'is_active' => true,
    ]);

    Route::middleware(['api', 'throttle:2,1'])->get('/api/v1/_test/throttled-endpoint', function () {
        return response()->json(['ok' => true]);
    });

    RateLimiter::clear(sha1('|127.0.0.1'));

    // First 2 succeed; next 3 hit 429 cleanly with zero SQL overhead (spooled locally)
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertOk();
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertOk();
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertStatus(429);
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertStatus(429);
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertStatus(429);

    // Super Admin System Errors endpoint automatically drains the spool & materializes forensics
    $listRes = $this->actingAs($superAdmin)->getJson('/api/v1/admin/system/errors?group_type=rate_limit')->assertOk();
    expect($listRes->json('data.0.triage.remediation_action'))->toBe('clear_rate_limit');
    expect($listRes->json('meta.rate_limit_spikes.0.user_email'))->toBe('burst@candycutz.com');
    expect($listRes->json('meta.rate_limit_spikes.0.hits_window'))->toBe(3);

    $group = ErrorGroup::query()->where('error_code', ErrorCode::RATE_LIMITED->value)->first();
    expect($group)->not->toBeNull();
    expect($group->occurrences)->toBe(3);
    expect($group->sample_message)->toContain('Burst User');

    $event = ErrorEvent::query()->where('group_id', $group->id)->latest('id')->first();
    expect($event)->not->toBeNull();
    expect($event->http_status)->toBe(429);
    expect($event->user_id)->toBe($customer->id);
    expect($event->context['rate_limit']['user_email'] ?? null)->toBe('burst@candycutz.com');
    expect($event->context['rate_limit']['probable_cause'] ?? null)->toBe('polling_or_refresh_loop');
    expect($event->context['rate_limit']['why_it_happened'] ?? '')->toContain('Rapid GET requests');

    // Burst >= 3 dispatches throttled Super Admin notification
    $alertCount = Notification::query()
        ->where('recipient_id', $superAdmin->id)
        ->where('type', 'superadmin_rate_limit_spike')
        ->count();
    expect($alertCount)->toBe(1);

    $detailRes = $this->actingAs($superAdmin)->getJson("/api/v1/admin/system/errors/{$group->id}")->assertOk();
    expect($detailRes->json('data.events.0.user.email'))->toBe('burst@candycutz.com');

    // Remediating clears cooldown & marks group resolved
    $remediateRes = $this->actingAs($superAdmin)
        ->postJson("/api/v1/admin/system/errors/{$group->id}/remediate")
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.resolved', true)
        ->assertJsonPath('data.action', 'clear_rate_limit');

    expect($remediateRes->json('data.group.status'))->toBe('resolved');

    // Subsequent call succeeds because cooldown was actually cleared
    $this->actingAs($customer)->getJson('/api/v1/_test/throttled-endpoint')->assertOk();
});

it('executes contextual remediation for payment/cache/schema incidents and refuses false closure on code bugs', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);

    $breaker = app(CircuitBreakerService::class);
    for ($i = 0; $i < 5; $i++) {
        $breaker->recordFailure('paystack', 'Timeout');
    }
    expect($breaker->getStatus('paystack')['state'])->toBe('open');

    $paymentGroup = ErrorGroup::query()->create([
        'fingerprint' => sha1('payment-incident-test'),
        'error_code' => ErrorCode::PAYMENT_PROVIDER_ERROR->value,
        'category' => 'payment',
        'severity' => 'error',
        'exception_class' => 'RuntimeException',
        'sample_message' => 'Paystack gateway timeout',
        'source' => 'api',
        'status' => 'open',
        'occurrences' => 2,
        'first_seen_at' => now()->subMinutes(10),
        'last_seen_at' => now(),
    ]);

    $cacheGroup = ErrorGroup::query()->create([
        'fingerprint' => sha1('chunk-cache-incident-test'),
        'error_code' => 'JS_RUNTIME_ERROR',
        'category' => 'client',
        'severity' => 'error',
        'exception_class' => 'Error',
        'sample_message' => 'Couldn\'t resolve component "default" at "/admin/dashboard"',
        'source' => 'client_web',
        'status' => 'open',
        'occurrences' => 2,
        'first_seen_at' => now()->subMinutes(10),
        'last_seen_at' => now(),
    ]);

    $codeBugGroup = ErrorGroup::query()->create([
        'fingerprint' => sha1('code-bug-incident-test'),
        'error_code' => ErrorCode::SERVER_ERROR->value,
        'category' => 'infra',
        'severity' => 'error',
        'exception_class' => 'Error',
        'sample_message' => 'Undefined constant UserRole::SUPER_ADMIN',
        'source' => 'api',
        'status' => 'open',
        'occurrences' => 1,
        'first_seen_at' => now()->subMinutes(10),
        'last_seen_at' => now(),
    ]);

    // Payment incident resets Paystack breaker & resolves
    $this->actingAs($superAdmin)
        ->postJson("/api/v1/admin/system/errors/{$paymentGroup->id}/remediate")
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.resolved', true)
        ->assertJsonPath('data.action', 'fix_payment');
    expect($breaker->getStatus('paystack')['state'])->toBe('closed');
    expect($paymentGroup->fresh()->status)->toBe('resolved');

    // Stale chunk / cache incident flushes cache & verifies
    $this->actingAs($superAdmin)
        ->postJson("/api/v1/admin/system/errors/{$cacheGroup->id}/remediate")
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.resolved', true)
        ->assertJsonPath('data.action', 'fix_cache');

    // Pure code bug honestly refuses auto-fix and stays open
    $this->actingAs($superAdmin)
        ->postJson("/api/v1/admin/system/errors/{$codeBugGroup->id}/remediate")
        ->assertOk()
        ->assertJsonPath('data.ok', false)
        ->assertJsonPath('data.resolved', false);
    expect($codeBugGroup->fresh()->status)->toBe('open');

    // Group-type tab filter isolates system bugs vs user events
    $systemRes = $this->actingAs($superAdmin)->getJson('/api/v1/admin/system/errors?group_type=system')->assertOk();
    expect(collect($systemRes->json('data'))->pluck('id'))->toContain($codeBugGroup->id);
});
