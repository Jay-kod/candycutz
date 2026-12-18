<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

function makePortalUser(string $role, string $email): User
{
    $user = User::factory()->create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' User',
        'email' => $email,
        'password' => Hash::make('SecretPass123!'),
        'role' => $role,
        'is_active' => true,
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    if ($role === 'barber') {
        Barber::factory()->create(['user_id' => $user->id]);
    }

    return $user;
}

function makeMockGoogleJwt(string $sub, string $email, string $name = 'Social User'): string
{
    $encode = static fn (array $data): string => rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');
    $header = $encode(['alg' => 'none', 'typ' => 'JWT']);
    $payload = $encode([
        'sub' => $sub,
        'email' => $email,
        'email_verified' => true,
        'name' => $name,
    ]);

    return "test_{$header}.{$payload}.sig";
}

it('rejects every cross-portal password login combination with 403 AUTH_PORTAL_FORBIDDEN and issues no tokens', function (string $actualRole, string $wrongPortal) {
    $email = "{$actualRole}.{$wrongPortal}@candycutz.test";
    makePortalUser($actualRole, $email);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => 'SecretPass123!',
        'portal' => $wrongPortal,
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'You do not have access to log in here.')
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN');

    expect(PersonalAccessToken::count())->toBe(0);
    $audit = AuditLog::where('action', 'auth.portal_mismatch')->latest('id')->first();
    expect($audit)->not->toBeNull();
    expect($audit?->new_value)->toMatchArray([
        'portal' => $wrongPortal,
        'actual_role' => $actualRole,
        'method' => 'password',
    ]);
})->with([
    'customer on barber login' => ['customer', 'barber'],
    'customer on admin login' => ['customer', 'admin'],
    'customer on super_admin login' => ['customer', 'super_admin'],
    'barber on customer login' => ['barber', 'customer'],
    'barber on admin login' => ['barber', 'admin'],
    'barber on super_admin login' => ['barber', 'super_admin'],
    'admin on customer login' => ['admin', 'customer'],
    'admin on barber login' => ['admin', 'barber'],
    'admin on super_admin login' => ['admin', 'super_admin'],
    'super_admin on customer login' => ['super_admin', 'customer'],
    'super_admin on barber login' => ['super_admin', 'barber'],
    'super_admin on admin login' => ['super_admin', 'admin'],
]);

it('allows each role to log in when portal matches its exact role', function (string $role) {
    $email = "{$role}.match@candycutz.test";
    makePortalUser($role, $email);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => 'SecretPass123!',
        'portal' => $role,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true);

    expect($response->json('data.token'))->not->toBeEmpty();
    expect(PersonalAccessToken::count())->toBe(1);
})->with(['customer', 'barber', 'admin', 'super_admin']);

it('blocks admin from triggering 2fa challenge or logging in on customer or barber portals', function (string $wrongPortal) {
    Setting::updateOrCreate(
        ['key' => 'admin_login_2fa_enabled'],
        ['value' => '1', 'group' => 'security']
    );

    makePortalUser('admin', 'admin.2fa@candycutz.test');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin.2fa@candycutz.test',
        'password' => 'SecretPass123!',
        'portal' => $wrongPortal,
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN')
        ->assertJsonPath('message', 'You do not have access to log in here.');

    expect($response->json('data.requires_2fa'))->toBeNull();
    expect(PersonalAccessToken::count())->toBe(0);
})->with(['customer', 'barber']);

it('does not leak account role when password is wrong on another portal', function () {
    makePortalUser('admin', 'admin.enum@candycutz.test');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'admin.enum@candycutz.test',
        'password' => 'WrongPassword999',
        'portal' => 'customer',
    ]);

    $response->assertStatus(401)
        ->assertJsonPath('error.code', 'AUTH_INVALID_CREDENTIALS');
});

it('rejects cross-portal verify-2fa submissions with 403 AUTH_PORTAL_FORBIDDEN', function () {
    $admin = makePortalUser('admin', 'admin.verify2fa@candycutz.test');
    $challengeToken = Str::random(64);

    Cache::put('login_2fa_challenge:'.hash('sha256', $challengeToken), [
        'user_id' => $admin->id,
        'code_hash' => hash('sha256', '123456'),
        'client_type' => 'web',
        'token_name' => 'web:browser',
        'portal' => 'admin',
        'attempts' => 0,
    ], now()->addMinutes(10));

    $response = $this->postJson('/api/v1/auth/verify-2fa', [
        'challenge_token' => $challengeToken,
        'code' => '123456',
        'portal' => 'customer',
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN')
        ->assertJsonPath('message', 'You do not have access to log in here.');

    expect(PersonalAccessToken::count())->toBe(0);
});

it('rejects cross-portal Google social login without modifying user or issuing tokens', function (string $existingRole, string $wrongPortal) {
    $email = "{$existingRole}.google@candycutz.test";
    $user = makePortalUser($existingRole, $email)->refresh();
    $originalProvider = $user->auth_provider;
    $token = makeMockGoogleJwt("google_sub_{$existingRole}_{$wrongPortal}", $email);

    $response = $this->postJson('/api/v1/auth/social-login', [
        'provider' => 'google',
        'id_token' => $token,
        'portal' => $wrongPortal,
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN')
        ->assertJsonPath('message', 'You do not have access to log in here.');

    $user->refresh();
    expect($user->auth_provider)->toBe($originalProvider);
    expect($user->provider_id)->toBeNull();
    expect(PersonalAccessToken::count())->toBe(0);
})->with([
    'admin on customer Google login' => ['admin', 'customer'],
    'super_admin on customer Google login' => ['super_admin', 'customer'],
    'barber on customer Google login' => ['barber', 'customer'],
    'customer on barber Google login' => ['customer', 'barber'],
    'admin on barber Google login' => ['admin', 'barber'],
]);

it('does not auto-register an unknown Google user from non-customer portals and allows matching portals', function () {
    $unknownToken = makeMockGoogleJwt('sub_unknown_barber', 'unknown.google@candycutz.test');

    $barberReject = $this->postJson('/api/v1/auth/social-login', [
        'provider' => 'google',
        'id_token' => $unknownToken,
        'portal' => 'barber',
    ]);

    $barberReject->assertStatus(403)
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN');
    expect(User::where('email', 'unknown.google@candycutz.test')->exists())->toBeFalse();

    $existingBarber = makePortalUser('barber', 'known.barber@candycutz.test');
    $barberToken = makeMockGoogleJwt('sub_known_barber', $existingBarber->email, 'Known Barber');
    $this->postJson('/api/v1/auth/social-login', [
        'provider' => 'google',
        'id_token' => $barberToken,
        'portal' => 'barber',
    ])->assertStatus(200);

    $customerToken = makeMockGoogleJwt('sub_new_customer', 'new.google.customer@candycutz.test', 'New Google Customer');
    $this->postJson('/api/v1/auth/social-login', [
        'provider' => 'google',
        'id_token' => $customerToken,
        'portal' => 'customer',
    ])->assertStatus(200)
        ->assertJsonPath('data.is_new_user', true);
});

it('rejects demo-login when portal does not match requested demo role', function () {
    makePortalUser('admin', 'webadmin@candycutz.com');
    makePortalUser('customer', 'kefas@customer.com');

    $this->postJson('/api/v1/auth/demo-login', [
        'role' => 'admin',
        'portal' => 'customer',
    ])->assertStatus(403)
        ->assertJsonPath('error.code', 'AUTH_PORTAL_FORBIDDEN')
        ->assertJsonPath('message', 'You do not have access to log in here.');

    expect(PersonalAccessToken::count())->toBe(0);
});
