<?php

namespace Tests\Feature;

use App\Domain\Shared\Enums\UserRole;
use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_barber_profile(): void
    {
        $admin = User::factory()->create(['role' => UserRole::admin]);
        $barberUser = User::factory()->create(['name' => 'Original Name', 'email' => 'original@candycutz.com']);
        $barber = Barber::factory()->create([
            'user_id' => $barberUser->id,
            'bio' => 'Original bio',
            'years_experience' => 3,
        ]);

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/barbers/{$barber->id}", [
            'name' => 'Updated Barber Name',
            'bio' => 'Master precision specialist',
            'experience_years' => 7,
            'specialties' => 'Fade, Beard Trim, Hot Towel',
            'status' => 'active',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.name', 'Updated Barber Name');
        $response->assertJsonPath('data.bio', 'Master precision specialist');
        $response->assertJsonPath('data.experience_years', 7);

        $barber->refresh();
        $this->assertEquals('Master precision specialist', $barber->bio);
        $this->assertEquals(7, $barber->years_experience);
        $this->assertEquals('Updated Barber Name', $barber->user->name);
    }

    public function test_customer_cannot_update_barber_profile(): void
    {
        $customer = User::factory()->create(['role' => UserRole::customer]);
        $barber = Barber::factory()->create();

        $response = $this->actingAs($customer)->putJson("/api/v1/admin/barbers/{$barber->id}", [
            'name' => 'Malicious Update',
        ]);

        $response->assertStatus(403);
    }

    public function test_admin_updating_barber_password_invalidates_old_password_and_revokes_tokens(): void
    {
        $admin = User::factory()->create(['role' => UserRole::admin]);
        $barberUser = User::factory()->create([
            'role' => UserRole::barber,
            'email' => 'obo@barber.com',
            'password' => Hash::make('barber123'),
        ]);
        $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
        $oldToken = $barberUser->createToken('web:browser')->accessToken;

        $response = $this->actingAs($admin)->putJson("/api/v1/admin/barbers/{$barber->id}", [
            'password' => 'BarberLatest99!',
        ]);

        $response->assertOk();
        $this->assertFalse($barberUser->tokens()->whereKey($oldToken->id)->exists());

        $this->postJson('/api/v1/auth/login', [
            'identity' => 'obo@barber.com',
            'password' => 'barber123',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'identity' => 'obo@barber.com',
            'password' => 'Bove-noro-fago-nofa-61!',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'identity' => 'obo@barber.com',
            'password' => 'BarberLatest99!',
        ])->assertOk();
    }

    public function test_admin_can_create_barber_and_receives_201_resource_payload(): void
    {
        $admin = User::factory()->create(['role' => UserRole::admin]);

        $response = $this->actingAs($admin)->postJson('/api/v1/admin/barbers', [
            'name' => 'New Master Barber',
            'email' => 'newbarber@candycutz.com',
            'password' => 'StrongPass99!',
            'phone' => '+2348011223344',
            'experience_years' => 6,
            'specialties' => 'Skin Fade, Beard Trim',
            'bio' => 'Precision cuts and razor lineups.',
            'status' => 'active',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'New Master Barber')
            ->assertJsonPath('data.email', 'newbarber@candycutz.com')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonCount(7, 'data.working_hours');

        $this->postJson('/api/v1/auth/login', [
            'identity' => 'newbarber@candycutz.com',
            'password' => 'StrongPass99!',
            'portal' => 'barber',
        ])->assertOk();
    }

    public function test_creating_barber_with_duplicate_email_returns_409(): void
    {
        $admin = User::factory()->create(['role' => UserRole::admin]);
        User::factory()->create(['email' => 'dupbarber@candycutz.com', 'role' => UserRole::barber]);

        $this->actingAs($admin)->postJson('/api/v1/admin/barbers', [
            'name' => 'Duplicate Barber',
            'email' => 'dupbarber@candycutz.com',
            'password' => 'StrongPass99!',
        ])->assertStatus(409);
    }
}
