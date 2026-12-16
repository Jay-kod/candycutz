<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WelcomeNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_records_welcome_notification_without_a_queue_worker(): void
    {
        Queue::fake();
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Welcome Test Customer',
            'email' => 'welcome_test@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'phone' => '08012345678',
            'terms_accepted' => true,
        ]);

        $response->assertStatus(201);

        $user = User::where('email', 'welcome_test@example.com')->firstOrFail();

        $this->assertDatabaseHas('notifications', [
            'recipient_id' => $user->id,
            'type' => 'account_created',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => null,
            'recipient_type' => 'all_admins',
            'type' => 'user_registered_admin',
        ]);

        $token = $response->json('data.token');
        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonFragment(['type' => 'account_created']);
    }

    public function test_welcome_notification_is_not_duplicated_when_queued_listener_also_runs(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate Check Customer',
            'email' => 'dup_check@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'phone' => '08012345679',
            'terms_accepted' => true,
        ])->assertStatus(201);

        $user = User::where('email', 'dup_check@example.com')->firstOrFail();

        expect(Notification::where('type', 'account_created')->where('recipient_id', $user->id)->count())->toBe(1);
        expect(Notification::where('type', 'user_registered_admin')->where('recipient_type', 'all_admins')->count())->toBe(1);
    }
}
