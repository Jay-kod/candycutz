<?php

declare(strict_types=1);

use App\Domain\Notification\Mail\BrevoApiTransport;
use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;

it('dispatches email through Brevo HTTP API when a Brevo API key is configured', function () {
    Http::fake([
        'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<brevo-123@relay>'], 201),
    ]);

    BrevoMailConfigurator::apply([
        'brevo_api_key' => 'xkeysib-test-key-123456',
        'mail_from' => 'concierge@candycutz.com',
        'mail_from_name' => 'CandyCutz',
    ], true);

    Mail::raw('Your appointment is confirmed.', function ($message) {
        $message->to('client@example.com')->subject('Booking Confirmed');
    });

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.brevo.com/v3/smtp/email'
            && $request->hasHeader('api-key', 'xkeysib-test-key-123456')
            && $request['sender']['email'] === 'concierge@candycutz.com'
            && $request['to'][0]['email'] === 'client@example.com'
            && $request['subject'] === 'Booking Confirmed';
    });
});

it('falls back to SMTP transport when Brevo HTTP API request fails', function () {
    Http::fake([
        'https://api.brevo.com/v3/smtp/email' => Http::response(['message' => 'Temporary failure'], 503),
    ]);

    $fallbackCalls = 0;
    $fakeFallback = new class($fallbackCalls) implements TransportInterface
    {
        public function __construct(public int &$calls) {}

        public function send(\Symfony\Component\Mime\RawMessage $message, ?Envelope $envelope = null): ?\Symfony\Component\Mailer\SentMessage
        {
            $this->calls++;

            return null;
        }

        public function __toString(): string
        {
            return 'smtp-fallback-spy';
        }
    };

    $transport = new BrevoApiTransport(
        apiKey: 'xkeysib-test-key-123456',
        baseUrl: 'https://api.brevo.com/v3',
        smtpFallback: $fakeFallback,
        defaultFromAddress: 'concierge@candycutz.com',
        defaultFromName: 'CandyCutz',
    );

    $email = (new Email)
        ->from('concierge@candycutz.com')
        ->to('client@example.com')
        ->subject('Fallback Test')
        ->text('Testing SMTP fallback');

    $transport->send($email);

    expect($fallbackCalls)->toBe(1);
});

it('tests Brevo API connection via POST /api/v1/admin/brevo/test-connection', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Setting::create(['group' => 'notifications', 'key' => 'brevo_api_key', 'value' => 'xkeysib-live-test-key']);

    Http::fake([
        'https://api.brevo.com/v3/account' => Http::response([
            'email' => 'owner@candycutz.com',
            'plan' => [['type' => 'free']],
        ], 200),
        'https://api.brevo.com/v3/senders' => Http::response([
            'senders' => [
                ['email' => 'concierge@candycutz.com', 'active' => true],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($admin)
        ->postJson('/api/v1/admin/brevo/test-connection');

    $response->assertOk()
        ->assertJsonPath('data.connected', true)
        ->assertJsonPath('data.provider', 'brevo_api')
        ->assertJsonPath('data.account_email', 'owner@candycutz.com')
        ->assertJsonPath('data.verified_domain_count', 1);
});

it('renders VerifyEmail notification as luxury HTML without escaped markup', function () {
    $user = User::factory()->make([
        'id' => 99,
        'name' => 'Dominic Kefas',
        'email' => 'dominic@example.com',
    ]);

    $notification = new \Illuminate\Auth\Notifications\VerifyEmail;
    $mailMessage = $notification->toMail($user);

    expect($mailMessage->view)->toBe('mail.verify-email');
    $html = view($mailMessage->view, $mailMessage->viewData)->render();

    expect($html)
        ->toContain('Dominic Kefas')
        ->toContain('Verify Email Address')
        ->not->toContain('&lt;div');
});
