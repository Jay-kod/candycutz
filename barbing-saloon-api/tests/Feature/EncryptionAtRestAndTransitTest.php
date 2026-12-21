<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\RecordConsent;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Traits\HasAuditLog;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\Crypto\EncryptedFileVault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('encrypts PII and secrets at rest in raw DB while preserving blind-index login and transparent Eloquent reads', function () {
    $customer = User::factory()->customer()->create([
        'name' => 'Cipher Guest',
        'real_name' => 'Cipher Legal Name',
        'email' => 'cipher@example.com',
        'phone' => '+2348099887766',
        'provider_id' => 'google-sub-998877',
        'password' => Hash::make('SecretPass123!'),
    ]);

    $barberUser = User::factory()->barber()->create();
    $barber = Barber::factory()->create([
        'user_id' => $barberUser->id,
        'bank_name' => 'Zenith Bank',
        'account_name' => 'Vault Barber Account',
        'account_number' => '1098765432',
    ]);

    $address = Address::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'street' => '10 Admiralty Way',
        'city' => 'Lagos',
        'landmark' => 'Behind Silver Gate',
    ]);

    Setting::updateOrCreate(
        ['key' => 'paystack_secret_key'],
        ['value' => 'sk_test_super_secret_123456', 'group' => 'secrets']
    );

    $rawUser = DB::table('users')->where('id', $customer->id)->first();
    expect($rawUser->phone)->not->toBe('+2348099887766');
    expect($rawUser->real_name)->not->toBe('Cipher Legal Name');
    expect($rawUser->provider_id)->not->toBe('google-sub-998877');
    expect($rawUser->phone_bidx)->not->toBeNull();
    expect($rawUser->provider_id_bidx)->not->toBeNull();

    $rawBarber = DB::table('barbers')->where('id', $barber->id)->first();
    expect($rawBarber->account_number)->not->toBe('1098765432');
    expect($rawBarber->account_name)->not->toBe('Vault Barber Account');

    $rawAddress = DB::table('addresses')->where('id', $address->id)->first();
    expect($rawAddress->landmark)->not->toBe('Behind Silver Gate');

    $rawSetting = DB::table('settings')->where('key', 'paystack_secret_key')->first();
    expect($rawSetting->value)->not->toBe('sk_test_super_secret_123456');
    expect($rawSetting->group)->toBe('secrets');

    expect($customer->fresh()->phone)->toBe('+2348099887766');
    expect($customer->fresh()->real_name)->toBe('Cipher Legal Name');
    expect($barber->fresh()->account_number)->toBe('1098765432');
    expect($address->fresh()->landmark)->toBe('Behind Silver Gate');
    expect(Setting::getValue('paystack_secret_key'))->toBe('sk_test_super_secret_123456');

    $this->postJson('/api/v1/auth/login', [
        'identity' => '08099887766',
        'password' => 'SecretPass123!',
    ])->assertOk()->assertJsonPath('data.user.email', 'cipher@example.com');
});

test('strips secret keys from public settings, masks them for admin, and ignores masked overwrites', function () {
    $admin = User::factory()->admin()->create();

    Setting::updateOrCreate(['key' => 'paystack_secret_key'], ['value' => 'sk_live_abc123456789xyz', 'group' => 'secrets']);
    Setting::updateOrCreate(['key' => 'brevo_api_key'], ['value' => 'xkeysib-my-real-brevo-secret-9999', 'group' => 'secrets']);
    Setting::updateOrCreate(['key' => 'shop_name'], ['value' => 'CandyCutz Test Salon', 'group' => 'general']);

    $publicRes = $this->getJson('/api/v1/settings')->assertOk();
    $publicData = $publicRes->json('data');
    expect($publicData)->not->toHaveKey('paystack_secret_key');
    expect($publicData)->not->toHaveKey('brevo_api_key');
    expect($publicData['shop_name'] ?? null)->toBe('CandyCutz Test Salon');

    $adminRes = $this->actingAs($admin)->getJson('/api/v1/admin/settings')->assertOk();
    $adminData = $adminRes->json('data');
    expect($adminData['paystack_secret_key'])->not->toContain('sk_live_abc123456789xyz');
    expect($adminData['paystack_secret_key'])->toContain('••••');
    expect($adminData['brevo_api_key'])->not->toContain('xkeysib-my-real-brevo-secret');

    $this->actingAs($admin)->postJson('/api/v1/admin/settings', [
        'paystack_secret_key' => $adminData['paystack_secret_key'],
        'shop_name' => 'Updated Salon Name',
    ])->assertOk();

    expect(Setting::getValue('paystack_secret_key'))->toBe('sk_live_abc123456789xyz');
    expect(Setting::getValue('shop_name'))->toBe('Updated Salon Name');
});

test('encrypts private uploaded receipts and refund evidence on disk and emits security headers', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    $barberUser = User::factory()->barber()->create();
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['price' => 10000]);

    $appointment = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::confirmed->value,
        'payment_status' => AppointmentPaymentStatus::unpaid->value,
        'deposit_paid' => false,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    Payment::factory()->create([
        'appointment_id' => $appointment->id,
        'customer_id' => $customer->id,
        'provider' => 'manual_transfer',
        'payment_method' => 'manual_transfer',
        'amount' => 10000,
        'amount_minor' => 1000000,
        'status' => PaymentStatus::awaiting_transfer->value,
        'paid_at' => null,
    ]);

    $fakeImage = UploadedFile::fake()->image('receipt.png', 100, 100);
    $uploadRes = $this->actingAs($customer)->post("/api/v1/payments/appointments/{$appointment->id}/receipt", [
        'receipt' => $fakeImage,
    ]);
    $uploadRes->assertSuccessful();

    $freshPayment = $appointment->fresh('payment')->payment;
    $receiptPath = (string) ($freshPayment?->receipt_image ?: $freshPayment?->receipt_url);
    expect($receiptPath)->not->toBe('');
    expect(app(EncryptedFileVault::class)->isEncrypted($receiptPath, 'local'))->toBeTrue();
    expect(strlen(app(EncryptedFileVault::class)->readDecryptedBytes($receiptPath, 'local')))->toBeGreaterThan(0);

    $streamRes = $this->actingAs($customer)->get("/api/v1/payments/appointments/{$appointment->id}/receipt");
    $streamRes->assertOk();
    expect($streamRes->headers->get('X-Frame-Options'))->toBe('DENY');
    expect($streamRes->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($streamRes->headers->get('Cache-Control'))->toContain('no-store');
});

test('hash-chains audit logs and detects database tampering', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);
    AuditLogger::log('security.first_event', 'Security', $admin, [], ['step' => 1]);
    AuditLogger::log('security.second_event', 'Security', $admin, [], ['step' => 2]);

    $checkClean = AuditLogger::verifyChain();
    expect($checkClean['verified'])->toBeTrue();
    expect($checkClean['checked_entries'])->toBeGreaterThanOrEqual(2);

    $first = AuditLog::query()->orderBy('id')->firstOrFail();
    DB::table('audit_logs')->where('id', $first->id)->update(['action' => 'tampered.action']);

    $checkTampered = AuditLogger::verifyChain();
    expect($checkTampered['verified'])->toBeFalse();
    expect($checkTampered['broken_id'])->toBe($first->id);
});

test('keeps audit chain valid when unsigned rows, RecordConsent, and HasAuditLog interleave', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();

    $this->actingAs($admin);
    AuditLogger::log('security.first_event', 'Security', $admin, [], ['step' => 1]);

    // Simulate a direct unsigned row insert
    AuditLog::create([
        'user_id' => $admin->id,
        'user_role' => 'admin',
        'action' => 'legacy.unsigned_event',
        'module' => 'Legacy',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
    ]);

    app(RecordConsent::class)->execute(
        $customer,
        'terms',
        '2026-01-01',
        'register',
        ['source' => 'test']
    );

    $helper = new class
    {
        use HasAuditLog;
    };
    $helper->logAction('trait.event', $customer, [], ['ok' => true]);

    AuditLogger::log('security.final_event', 'Security', $admin, [], ['step' => 2]);

    $check = AuditLogger::verifyChain();
    expect($check['verified'])->toBeTrue();
    expect($check['broken_id'])->toBeNull();
});

test('rechainUnbrokenSegments repairs legacy GENESIS resets but refuses tampered entries', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $first = AuditLogger::log('security.entry_one', 'Security', $admin, [], ['step' => 1]);
    expect($first)->not->toBeNull();

    // Insert unsigned legacy row
    $unsigned = AuditLog::create([
        'user_id' => $admin->id,
        'user_role' => 'admin',
        'action' => 'legacy.unsigned',
        'module' => 'Legacy',
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
    ]);

    // Simulate the old bug where the next signed row reset prev_hash to GENESIS
    $genesisHash = AuditLogger::computeHash(
        prevHash: 'GENESIS',
        userId: $admin->id,
        userRole: 'admin',
        action: 'security.entry_after_unsigned',
        module: 'Security',
        targetType: 'User',
        targetId: $admin->id,
        newValue: ['step' => 2],
    );
    $resetRow = AuditLog::create([
        'user_id' => $admin->id,
        'user_role' => 'admin',
        'action' => 'security.entry_after_unsigned',
        'module' => 'Security',
        'target_type' => 'User',
        'target_id' => $admin->id,
        'new_value' => ['step' => 2],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'prev_hash' => 'GENESIS',
        'entry_hash' => $genesisHash,
    ]);

    expect(AuditLogger::verifyChain()['verified'])->toBeFalse();
    expect(AuditLogger::verifyChain()['broken_id'])->toBe($resetRow->id);

    $repair = AuditLogger::rechainUnbrokenSegments();
    expect($repair['repaired'])->toBeTrue();
    expect(AuditLogger::verifyChain()['verified'])->toBeTrue();
    expect($unsigned->fresh()->entry_hash)->not->toBeNull();

    // Now tamper with a signed row's action and confirm repair refuses
    DB::table('audit_logs')->where('id', $resetRow->id)->update(['action' => 'tampered.action']);

    $refused = AuditLogger::rechainUnbrokenSegments();
    expect($refused['repaired'])->toBeFalse();
    expect($refused['reason'])->toBe('content_hash_mismatch');
    expect($refused['tampered_id'])->toBe($resetRow->id);
    expect(AuditLogger::verifyChain()['verified'])->toBeFalse();
});

test('keeps audit chain valid when JSON object keys are reordered by MySQL JSON storage', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $entry = AuditLogger::log('walk_in.payment_recorded', 'payments', null, [], [
        'appointment_id' => 29,
        'walk_in_sequence' => 1,
        'channel' => 'cash',
        'amount_minor' => 200000,
    ]);
    expect($entry)->not->toBeNull();

    // Simulate MySQL JSON column reordering keys by length ascending then lexicographically
    $reorderedJson = json_encode([
        'channel' => 'cash',
        'amount_minor' => 200000,
        'appointment_id' => 29,
        'walk_in_sequence' => 1,
    ]);
    DB::table('audit_logs')->where('id', $entry->id)->update(['new_value' => $reorderedJson]);

    $checkClean = AuditLogger::verifyChain();
    expect($checkClean['verified'])->toBeTrue();
    expect($checkClean['broken_id'])->toBeNull();

    // Actually changing a value must still break verification
    $mutatedJson = json_encode([
        'channel' => 'cash',
        'amount_minor' => 1000,
        'appointment_id' => 29,
        'walk_in_sequence' => 1,
    ]);
    DB::table('audit_logs')->where('id', $entry->id)->update(['new_value' => $mutatedJson]);

    $checkTampered = AuditLogger::verifyChain();
    expect($checkTampered['verified'])->toBeFalse();
    expect($checkTampered['broken_id'])->toBe($entry->id);
});
