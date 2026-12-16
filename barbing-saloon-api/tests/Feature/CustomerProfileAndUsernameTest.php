<?php

use App\Domain\Shared\Enums\UserRole;
use App\Http\Resources\TestimonialResource;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('updates customer profile and syncs real_name with name', function () {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'real_name' => 'Original Name',
        'role' => UserRole::customer,
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => 'New Full Name',
        'email' => $user->email,
        'phone' => '+2348012345678',
        'bio' => 'Fade with sharp beard trim',
    ]);

    $response->assertStatus(200);
    $response->assertJsonPath('success', true);
    $response->assertJsonPath('data.name', 'New Full Name');
    $response->assertJsonPath('data.real_name', 'New Full Name');

    $user->refresh();
    expect($user->name)->toBe('New Full Name');
    expect($user->real_name)->toBe('New Full Name');
    expect($user->bio)->toBe('Fade with sharp beard trim');
});

it('stores customer avatars privately and serves them only through a signed URL', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->customer()->create();
    $jpegBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
    $avatar = UploadedFile::fake()->createWithContent('customer.jpg', $jpegBytes);

    $response = $this->actingAs($user)->post('/api/v1/account/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => $avatar,
    ]);

    $response->assertOk();
    $storedPath = $user->fresh()->avatar;
    expect($storedPath)->toStartWith("user-media/{$user->id}/");
    Storage::disk('local')->assertExists($storedPath);
    Storage::disk('public')->assertMissing($storedPath);

    $signedUrl = $response->json('data.avatar');
    expect($signedUrl)->toContain('signature=');
    $this->get($signedUrl)->assertOk();
    $this->get($signedUrl.'&signature=invalid')->assertForbidden();
    $this->get('/storage/'.$storedPath)->assertForbidden();

    $testimonial = Testimonial::factory()->create([
        'customer_id' => $user->id,
        'client_avatar' => $storedPath,
    ]);
    expect((new TestimonialResource($testimonial))->resolve()['avatar_url'])->toContain('signature=');
});

it('dry-runs legacy account media migration without changing files or user paths', function () {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->customer()->create(['avatar' => '/storage/uploads/avatars/legacy.jpg']);
    Storage::disk('public')->put('uploads/avatars/legacy.jpg', 'legacy-avatar-bytes');

    $this->artisan('user-media:privatize')->assertSuccessful();

    expect($user->fresh()->avatar)->toBe('/storage/uploads/avatars/legacy.jpg');
    Storage::disk('public')->assertExists('uploads/avatars/legacy.jpg');
    Storage::disk('local')->assertMissing("user-media/{$user->id}/avatar/legacy.jpg");
});

it('moves legacy account media privately and updates linked testimonial references', function () {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->customer()->create(['avatar' => '/storage/uploads/avatars/legacy.jpg']);
    $testimonial = Testimonial::factory()->create([
        'customer_id' => $user->id,
        'client_avatar' => '/storage/uploads/avatars/legacy.jpg',
    ]);
    Storage::disk('public')->put('uploads/avatars/legacy.jpg', 'legacy-avatar-bytes');

    $this->artisan('user-media:privatize --apply')->assertSuccessful();

    $privatePath = "user-media/{$user->id}/avatar/legacy.jpg";
    expect($user->fresh()->avatar)->toBe($privatePath);
    expect($testimonial->fresh()->client_avatar)->toBe($privatePath);
    Storage::disk('local')->assertExists($privatePath);
    Storage::disk('public')->assertMissing('uploads/avatars/legacy.jpg');
});

it('returns 422 with field errors when email is already taken', function () {
    $existing = User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create(['email' => 'myemail@example.com']);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => 'John Doe',
        'email' => 'taken@example.com',
    ]);

    $response->assertStatus(422);
    $response->assertJsonPath('success', false);
    $response->assertJsonStructure([
        'success',
        'message',
        'errors' => ['email'],
    ]);
});

it('rejects customer username that does not start with @', function () {
    $user = User::factory()->create([
        'username' => null,
        'last_username_change_at' => null,
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => 'First User',
        'email' => $user->email,
        'username' => 'freshcut99',
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors.username.0', 'Username must start with @ (for example: @yourname).');

    expect($user->fresh()->username)->toBeNull();
});

it('allows customer to set @username for the first time and updates last_username_change_at', function () {
    $user = User::factory()->create([
        'username' => null,
        'last_username_change_at' => null,
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => 'First User',
        'email' => $user->email,
        'username' => '@freshcut99',
    ]);

    $response->assertStatus(200);
    $user->refresh();
    expect($user->username)->toBe('@freshcut99');
    expect($user->last_username_change_at)->not->toBeNull();
});

it('allows a newly registered customer to set their custom @username right away and log in with it', function () {
    $registerRes = $this->postJson('/api/v1/auth/register', [
        'name' => 'New Client',
        'email' => 'newclient_handle@example.com',
        'phone' => '08098765432',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ]);

    $registerRes->assertStatus(201);
    $token = $registerRes->json('data.token');

    $updateRes = $this->withToken($token)->postJson('/api/v1/customer/profile', [
        'name' => 'New Client',
        'email' => 'newclient_handle@example.com',
        'phone' => '08098765432',
        'username' => '@newclient_vip',
    ]);

    $updateRes->assertOk()
        ->assertJsonPath('data.username', '@newclient_vip');

    $loginRes = $this->postJson('/api/v1/auth/login', [
        'identity' => '@newclient_vip',
        'password' => 'Password123!',
    ]);

    $loginRes->assertOk()
        ->assertJsonPath('data.user.username', '@newclient_vip');
});

it('enforces 60-day cooldown on username changes', function () {
    $user = User::factory()->create([
        'username' => '@originaluser',
        'last_username_change_at' => Carbon::now()->subDays(15),
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'username' => '@newuserhandle',
    ]);

    $response->assertStatus(422);
    $response->assertJsonPath('success', false);
    $response->assertJsonPath('errors.username.0', 'Username can only be changed once every 60 days. 45 days remaining.');

    $user->refresh();
    expect($user->username)->toBe('@originaluser');
});

it('allows username change after 60 days have passed', function () {
    $user = User::factory()->create([
        'username' => '@oldhandle',
        'last_username_change_at' => Carbon::now()->subDays(61),
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'username' => '@updatedhandle',
    ]);

    $response->assertStatus(200);
    $user->refresh();
    expect($user->username)->toBe('@updatedhandle');
});

it('removes customer avatar when remove_avatar is true on profile update', function () {
    $user = User::factory()->customer()->create([
        'avatar' => "user-media/999/avatar/existing.webp",
    ]);

    $response = $this->actingAs($user)->postJson('/api/v1/customer/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'remove_avatar' => true,
    ]);

    $response->assertStatus(200);
    expect($user->fresh()->avatar)->toBeNull();
    expect($response->json('data.avatar'))->toBeNull();
    expect($response->json('data.avatar_url'))->toBeNull();
});

it('uploads and deletes avatar via dedicated avatar endpoints', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->customer()->create();
    $jpegBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
    $avatar = UploadedFile::fake()->createWithContent('new-avatar.jpg', $jpegBytes);

    $uploadRes = $this->actingAs($user)->post('/api/v1/customer/avatar', [
        'avatar' => $avatar,
    ]);

    $uploadRes->assertOk();
    $uploadRes->assertJsonPath('success', true);
    expect($user->fresh()->avatar)->toStartWith("user-media/{$user->id}/");
    expect($uploadRes->json('data.avatar'))->toContain('signature=');
    expect($uploadRes->json('data.avatar_url'))->toContain('signature=');

    $deleteRes = $this->actingAs($user)->deleteJson('/api/v1/customer/avatar');
    $deleteRes->assertOk();
    $deleteRes->assertJsonPath('success', true);
    expect($user->fresh()->avatar)->toBeNull();
    expect($deleteRes->json('data.avatar'))->toBeNull();
    expect($deleteRes->json('data.avatar_url'))->toBeNull();
});
