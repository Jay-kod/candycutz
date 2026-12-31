<?php

declare(strict_types=1);

use App\Domain\Shared\Actions\SecureImageUpload;
use App\Jobs\OptimizeUploadedImageJob;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    Storage::fake('local');
});

it('logs upload & webp conversion in customer activity logs without notifying customer and alerts super_admin', function (): void {
    Queue::fake();

    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'name' => 'Root SuperAdmin',
        'is_active' => true,
    ]);
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create([
        'name' => 'Tunde Bakare',
        'email' => 'tunde@example.com',
    ]);

    $avatar = UploadedFile::fake()->image('avatar.png', 600, 600);

    $this->actingAs($customer)
        ->post('/api/v1/customer/avatar', ['avatar' => $avatar], ['Accept' => 'application/json'])
        ->assertOk();

    // Run queued converter job synchronously
    $pushedJob = Queue::pushed(OptimizeUploadedImageJob::class)->first();
    expect($pushedJob)->not->toBeNull();
    $pushedJob->handle(app(SecureImageUpload::class));

    // Uploader receives zero converter notifications
    expect(Notification::where('recipient_id', $customer->id)->where('type', 'media_optimized')->exists())->toBeFalse();
    expect(Notification::where('recipient_id', $admin->id)->where('type', 'superadmin_media_upload')->exists())->toBeFalse();

    // Super Admin receives the picture upload alert naming the uploader & role
    $saNotif = Notification::where('recipient_id', $superAdmin->id)
        ->where('type', 'superadmin_media_upload')
        ->first();
    expect($saNotif)->not->toBeNull();
    expect($saNotif->message)->toContain('Tunde Bakare');
    expect($saNotif->message)->toContain('Customer');

    // Customer dashboard activity log includes both upload and WebP optimization
    $dashboard = $this->actingAs($customer)
        ->getJson('/api/v1/customer/dashboard')
        ->assertOk();

    $actions = collect($dashboard->json('data.account_activities'))->pluck('action')->all();
    expect($actions)->toContain('media.uploaded', 'media.optimized');
});

it('alerts super_admin when an admin or barber uploads a picture and suppresses legacy media_optimized notifications', function (): void {
    Queue::fake();

    $superAdmin = User::factory()->create(['role' => 'super_admin', 'is_active' => true]);
    $admin = User::factory()->admin()->create(['name' => 'Store Admin']);
    $barberUser = User::factory()->barber()->create(['name' => 'Chief Barber']);
    $barberUser->barber()->create(['bio' => 'Master fades', 'specialties' => ['Fade']]);

    // Pre-existing legacy converter notification must stay hidden from user bell & unread count
    Notification::create([
        'recipient_id' => $barberUser->id,
        'recipient_type' => 'customer',
        'type' => 'media_optimized',
        'category' => 'system',
        'title' => 'Image Optimized to WebP',
        'message' => 'Legacy converter message',
        'is_read' => false,
    ]);

    expect(
        $this->actingAs($barberUser)->getJson('/api/v1/notifications/unread-count')->assertOk()->json('data.count')
    )->toBe(0);
    expect(
        $this->actingAs($barberUser)->getJson('/api/v1/notifications')->assertOk()->json('data')
    )->toHaveCount(0);

    // Barber cover upload
    $this->actingAs($barberUser)
        ->post('/api/v1/barber/account', [
            'cover_image' => UploadedFile::fake()->image('shop-cover.png', 1200, 600),
        ], ['Accept' => 'application/json'])
        ->assertOk();

    // Admin service photo upload
    $category = ServiceCategory::factory()->create();
    $this->actingAs($admin)
        ->post('/api/v1/services', [
            'category_id' => $category->id,
            'name' => 'Executive Cut',
            'price' => 3500,
            'duration_minutes' => 45,
            'image' => UploadedFile::fake()->image('cut.png', 800, 600),
        ], ['Accept' => 'application/json'])
        ->assertStatus(201);

    $alerts = Notification::where('recipient_id', $superAdmin->id)
        ->where('type', 'superadmin_media_upload')
        ->pluck('message')
        ->all();

    expect(collect($alerts)->some(fn (string $m): bool => str_contains($m, 'Chief Barber') && str_contains($m, 'Barber')))->toBeTrue();
    expect(collect($alerts)->some(fn (string $m): bool => str_contains($m, 'Store Admin') && str_contains($m, 'Admin')))->toBeTrue();

    // Barber account endpoint exposes upload in account_activities
    $barberAccount = $this->actingAs($barberUser)->getJson('/api/v1/barber/account')->assertOk();
    expect(collect($barberAccount->json('data.account_activities'))->pluck('action')->all())->toContain('media.uploaded');

    expect(AuditLog::where('action', 'media.uploaded')->count())->toBe(2);
});
