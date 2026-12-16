<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Database\Seeders\WebUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows all demo accounts to login via /api/v1/auth/login', function () {
    app(UserSeeder::class)->run();
    app(WebUserSeeder::class)->run();

    $accounts = [
        ['email' => 'kefas@customer.com', 'password' => 'customer123', 'role' => 'customer'],
        ['email' => 'customer@candycutz.com', 'password' => 'customer123', 'role' => 'customer'],
        ['email' => 'jay@candycutz.com', 'password' => 'customer123', 'role' => 'customer'],
        ['email' => 'mark@barber.com', 'password' => 'barber123', 'role' => 'barber'],
        ['email' => 'obo@barber.com', 'password' => 'barber123', 'role' => 'barber'],
        ['email' => 'marcus@candycutz.com', 'password' => 'barber123', 'role' => 'barber'],
        ['email' => 'obo@candycutz.com', 'password' => 'barber123', 'role' => 'barber'],
        ['email' => 'webadmin@candycutz.com', 'password' => 'admin123', 'role' => 'admin'],
        ['email' => 'admin@candycutz.com', 'password' => 'admin123', 'role' => 'admin'],
        ['email' => 'websuperadmin@candycutz.com', 'password' => 'superadmin123', 'role' => 'super_admin'],
        ['email' => 'superadmin@candycutz.com', 'password' => 'superadmin123', 'role' => 'super_admin'],
    ];

    foreach ($accounts as $acc) {
        $res = $this->postJson('/api/v1/auth/login', [
            'email' => $acc['email'],
            'password' => $acc['password'],
        ]);

        if ($res->status() !== 200) {
            dump("FAILED for {$acc['email']}:", $res->json());
        }

        $res->assertStatus(200);
        $role = $res->json('data.user.role');
        if (is_array($role)) {
            $role = $role['value'] ?? $role['name'] ?? null;
        }
        expect($role)->toBe($acc['role']);
    }
});

it('preserves the legacy global demo-login setting for existing clients', function () {
    $publicRes = $this->getJson('/api/v1/settings');
    $publicRes->assertStatus(200);
    expect($publicRes->json('data.demo_login_enabled'))->toBe('true');

    $admin = \App\Models\User::factory()->create(['role' => 'admin']);
    $customer = \App\Models\User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/admin/settings', [
            'settings' => ['demo_login_enabled' => 'false'],
        ])
        ->assertStatus(403);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/admin/settings', [
            'settings' => ['demo_login_enabled' => 'false'],
        ])
        ->assertStatus(200);

    $updatedPublic = $this->getJson('/api/v1/settings');
    $updatedPublic->assertStatus(200);
    expect($updatedPublic->json('data.demo_login_enabled'))->toBe('false');

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/admin/settings', [
            'settings' => ['demo_login_enabled' => 'true'],
        ])
        ->assertStatus(200);

    expect($this->getJson('/api/v1/settings')->json('data.demo_login_enabled'))->toBe('true');
});

it('exposes independent customer and barber demo-login settings to the public and admins', function () {
    $publicRes = $this->getJson('/api/v1/settings');
    $publicRes->assertStatus(200)
        ->assertJsonPath('data.demo_login_customer_enabled', 'true')
        ->assertJsonPath('data.demo_login_barber_enabled', 'true');

    $admin = \App\Models\User::factory()->create(['role' => 'admin']);
    $customer = \App\Models\User::factory()->create(['role' => 'customer']);

    $payload = [
        'settings' => [
            'demo_login_customer_enabled' => 'false',
            'demo_login_barber_enabled' => 'true',
        ],
    ];

    $this->actingAs($customer, 'sanctum')
        ->postJson('/api/v1/admin/settings', $payload)
        ->assertStatus(403);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/admin/settings', $payload)
        ->assertStatus(200);

    $this->getJson('/api/v1/settings')
        ->assertStatus(200)
        ->assertJsonPath('data.demo_login_customer_enabled', 'false')
        ->assertJsonPath('data.demo_login_barber_enabled', 'true');

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/admin/settings')
        ->assertStatus(200)
        ->assertJsonPath('data.demo_login_customer_enabled', 'false')
        ->assertJsonPath('data.demo_login_barber_enabled', 'true');
});

it('uses the legacy global setting as the default until each role is configured', function () {
    \App\Models\Setting::updateOrCreate(
        ['key' => 'demo_login_enabled'],
        ['value' => 'false', 'group' => 'general']
    );

    $this->getJson('/api/v1/settings')
        ->assertStatus(200)
        ->assertJsonPath('data.demo_login_customer_enabled', 'false')
        ->assertJsonPath('data.demo_login_barber_enabled', 'false')
        ->assertJsonPath('data.demo_login_admin_enabled', 'false')
        ->assertJsonPath('data.demo_login_super_admin_enabled', 'false');
});

it('exposes independent admin and super_admin demo-login settings to the public and admins', function () {
    $admin = \App\Models\User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/admin/settings', [
            'settings' => [
                'demo_login_admin_enabled' => 'false',
                'demo_login_super_admin_enabled' => 'true',
            ],
        ])
        ->assertStatus(200);

    $this->getJson('/api/v1/settings')
        ->assertStatus(200)
        ->assertJsonPath('data.demo_login_admin_enabled', 'false')
        ->assertJsonPath('data.demo_login_super_admin_enabled', 'true');
});
