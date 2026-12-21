<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['security.enforce_step_up' => false]);
});

it('grants super_admin full access to governance, operations dashboard, security status, and filtered users list', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'sa.boss@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);
    User::factory()->create([
        'name' => 'Target Barber',
        'role' => 'barber',
        'email' => 'target.barber@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);
    User::factory()->create([
        'name' => 'Regular Customer',
        'role' => 'customer',
        'email' => 'regular.customer@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);

    $this->actingAs($superAdmin, 'sanctum')
        ->getJson('/api/v1/super-admin/dashboard')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->actingAs($superAdmin, 'sanctum')
        ->getJson('/api/v1/admin/dashboard')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $this->actingAs($superAdmin, 'sanctum')
        ->getJson('/api/v1/admin/security/status')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $filtered = $this->actingAs($superAdmin, 'sanctum')
        ->getJson('/api/v1/super-admin/users?role=barber&search=Target&per_page=50')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $items = $filtered->json('data.data') ?? $filtered->json('data');
    expect(count($items))->toBe(1);
    expect($items[0]['email'])->toBe('target.barber@candycutz.test');
});

it('allows super_admin to create, update role, deactivate, activate, reset password, and delete another user', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'sa.owner@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);

    $createRes = $this->actingAs($superAdmin, 'sanctum')
        ->postJson('/api/v1/super-admin/users', [
            'name' => 'New Manager',
            'email' => 'new.manager@candycutz.test',
            'password' => 'TempPass123!',
            'phone' => '+2348011112222',
            'role' => 'barber',
        ]);

    $createRes->assertStatus(201)->assertJsonPath('success', true);
    $userId = (int) $createRes->json('data.id');

    $this->actingAs($superAdmin, 'sanctum')
        ->patchJson("/api/v1/super-admin/users/{$userId}", [
            'name' => 'Promoted Admin',
            'email' => 'new.manager@candycutz.test',
            'phone' => '+2348011112222',
            'role' => 'admin',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.role', 'admin');

    $this->actingAs($superAdmin, 'sanctum')
        ->patchJson("/api/v1/super-admin/users/{$userId}/deactivate")
        ->assertStatus(200)
        ->assertJsonPath('data.is_active', false);

    $this->actingAs($superAdmin, 'sanctum')
        ->patchJson("/api/v1/super-admin/users/{$userId}/activate")
        ->assertStatus(200)
        ->assertJsonPath('data.is_active', true);

    $this->actingAs($superAdmin, 'sanctum')
        ->postJson("/api/v1/super-admin/users/{$userId}/reset-password", [
            'password' => 'UpdatedPass456!',
            'password_confirmation' => 'UpdatedPass456!',
        ])
        ->assertStatus(200);

    $updatedUser = User::findOrFail($userId);
    expect(Hash::check('UpdatedPass456!', (string) $updatedUser->password))->toBeTrue();

    $this->actingAs($superAdmin, 'sanctum')
        ->deleteJson("/api/v1/super-admin/users/{$userId}")
        ->assertStatus(200);

    expect(User::find($userId))->toBeNull();
});

it('prevents super_admin from deleting their own active account', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'sa.self@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);

    $this->actingAs($superAdmin, 'sanctum')
        ->deleteJson("/api/v1/super-admin/users/{$superAdmin->id}")
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'SELF_DELETE_FORBIDDEN');

    expect(User::find($superAdmin->id))->not->toBeNull();
});

it('blocks regular admin from accessing super-admin endpoints', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email' => 'regular.admin@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/super-admin/dashboard')
        ->assertStatus(403);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/super-admin/users')
        ->assertStatus(403);
});

it('returns signed private-media avatar urls on super-admin users listing', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'sa.media@candycutz.test',
        'is_active' => true,
        'status' => 'active',
    ]);
    $userWithAvatar = User::factory()->create([
        'name' => 'Media User',
        'role' => 'customer',
        'email' => 'media.user@candycutz.test',
        'is_active' => true,
        'status' => 'active',
        'avatar' => 'user-media/999/avatar/sample.webp',
    ]);
    $userWithAvatar->update(['avatar' => "user-media/{$userWithAvatar->id}/avatar/sample.webp"]);

    $response = $this->actingAs($superAdmin, 'sanctum')
        ->getJson('/api/v1/super-admin/users?search=Media%20User&per_page=20')
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $items = $response->json('data.data') ?? $response->json('data');
    expect($items)->toHaveCount(1);
    expect($items[0]['avatar_url'])->toContain('/api/v1/private-media/');
    expect($items[0]['avatar'])->toContain('/api/v1/private-media/');
});
