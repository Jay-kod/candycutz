<?php

declare(strict_types=1);

use App\Domain\Shared\Services\ScheduledBackupEmailService;
use App\Mail\ScheduledBackupMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $backupDir = storage_path('app/backups');
    if (! File::isDirectory($backupDir)) {
        File::makeDirectory($backupDir, 0755, true);
    }
});

it('completes a full crash-recovery cycle: email compressed encrypted backup, upload downloaded file, and restore', function () {
    Mail::fake();

    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'superadmin_recovery@gmail.com',
    ]);

    $canaryEmail = 'crash_canary_'.uniqid().'@candycutz.com';
    User::factory()->create([
        'name' => 'Crash Recovery Canary',
        'email' => $canaryEmail,
    ]);

    $createdFilename = null;
    $uploadedFilename = null;

    try {
        // 1. Trigger email-now backup snapshot
        $emailRes = $this->actingAs($superAdmin)->postJson('/api/v1/admin/system/backups/email-now', [
            'cadence' => 'manual',
        ]);

        $emailRes->assertOk();
        $emailRes->assertJsonPath('success', true);
        $emailRes->assertJsonPath('data.recipient', 'superadmin_recovery@gmail.com');
        $emailRes->assertJsonPath('data.attached', true);
        $emailRes->assertJsonPath('data.status', 'sent_attached');

        $createdFilename = $emailRes->json('data.filename');
        expect($createdFilename)->toEndWith('.gz.enc');

        Mail::assertSent(ScheduledBackupMail::class, function (ScheduledBackupMail $mail) use ($createdFilename) {
            return $mail->hasTo('superadmin_recovery@gmail.com')
                && $mail->filename === $createdFilename
                && $mail->attachFile === true
                && count($mail->attachments()) === 1;
        });

        // 2. Simulate downloading the encrypted backup and re-uploading it after a crash
        $sourcePath = storage_path('app/backups/'.$createdFilename);
        $copyPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$createdFilename;
        File::copy($sourcePath, $copyPath);

        $uploadRes = $this->actingAs($superAdmin)->postJson('/api/v1/admin/system/backups/upload', [
            'backup_file' => new UploadedFile($copyPath, $createdFilename, 'application/octet-stream', null, true),
        ]);

        $uploadRes->assertOk();
        $uploadRes->assertJsonPath('success', true);
        $uploadRes->assertJsonPath('data.is_encrypted', true);
        $uploadRes->assertJsonPath('data.is_valid', true);
        $uploadedFilename = $uploadRes->json('data.filename');

        // 3. Simulate data loss (canary deleted) and restore from the uploaded archive
        User::where('email', $canaryEmail)->delete();
        expect(User::where('email', $canaryEmail)->exists())->toBeFalse();

        $restoreRes = $this->actingAs($superAdmin)->postJson('/api/v1/admin/system/backups/restore', [
            'filename' => $uploadedFilename,
            'confirm' => true,
        ]);

        $restoreRes->assertOk();
        $restoreRes->assertJsonPath('success', true);
        expect(User::where('email', $canaryEmail)->exists())->toBeTrue();
    } finally {
        if ($createdFilename) {
            @unlink(storage_path('app/backups/'.$createdFilename));
        }
        if ($uploadedFilename) {
            @unlink(storage_path('app/backups/'.$uploadedFilename));
        }
        if (isset($copyPath) && file_exists($copyPath)) {
            @unlink($copyPath);
        }
    }
});

it('rejects tampered or incompatible encrypted archive uploads', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $corruptPath = tempnam(sys_get_temp_dir(), 'cc_bad_enc_');
    file_put_contents($corruptPath, 'NOT_A_VALID_CANDYCUTZ_ARCHIVE');

    try {
        $res = $this->actingAs($superAdmin)->postJson('/api/v1/admin/system/backups/upload', [
            'backup_file' => new UploadedFile($corruptPath, 'broken.sql.gz.enc', 'application/octet-stream', null, true),
        ]);

        $res->assertStatus(422);
        $res->assertJsonPath('error.code', 'UPLOAD_INVALID_ENCRYPTED');
    } finally {
        if (file_exists($corruptPath)) {
            @unlink($corruptPath);
        }
    }
});

it('allows super admin to inspect and update weekly/monthly email backup schedule preferences', function () {
    $superAdmin = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'boss_backup@gmail.com',
    ]);

    $getRes = $this->actingAs($superAdmin)->getJson('/api/v1/admin/system/backups/email-schedule');
    $getRes->assertOk();
    $getRes->assertJsonPath('data.recipient', 'boss_backup@gmail.com');
    $getRes->assertJsonPath('data.weekly_enabled', true);
    $getRes->assertJsonPath('data.monthly_enabled', true);

    $putRes = $this->actingAs($superAdmin)->putJson('/api/v1/admin/system/backups/email-schedule', [
        'enabled' => true,
        'recipient' => 'custom_archive@gmail.com',
        'weekly_enabled' => true,
        'weekly_day' => 5,
        'monthly_enabled' => false,
        'monthly_day' => 15,
        'time' => '03:30',
        'max_attachment_mb' => 10,
        'retention_count' => 8,
    ]);

    $putRes->assertOk();
    $putRes->assertJsonPath('data.recipient', 'custom_archive@gmail.com');
    $putRes->assertJsonPath('data.weekly_day', 5);
    $putRes->assertJsonPath('data.monthly_enabled', false);
    $putRes->assertJsonPath('data.monthly_day', 15);
    $putRes->assertJsonPath('data.time', '03:30');
    $putRes->assertJsonPath('data.max_attachment_mb', 10);
    $putRes->assertJsonPath('data.retention_count', 8);
});

it('falls back to link-only notification when backup exceeds max attachment size threshold', function () {
    Mail::fake();

    User::factory()->create([
        'role' => 'super_admin',
        'email' => 'size_cap@gmail.com',
    ]);

    $service = app(ScheduledBackupEmailService::class);
    $result = null;

    try {
        $result = $service->generateAndEmail('manual', null, null, 1);

        expect($result['attached'])->toBeFalse();
        expect($result['status'])->toBe('sent_link_only');

        Mail::assertSent(ScheduledBackupMail::class, function (ScheduledBackupMail $mail) {
            return $mail->attachFile === false && $mail->attachments() === [];
        });
    } finally {
        if (! empty($result['filename'])) {
            @unlink(storage_path('app/backups/'.$result['filename']));
        }
    }
});

it('sends weekly and monthly backup emails at most once per schedule window', function () {
    Mail::fake();

    User::factory()->create([
        'role' => 'super_admin',
        'email' => 'cadence_guard@gmail.com',
    ]);

    $service = app(ScheduledBackupEmailService::class);
    $service->updateConfig([
        'enabled' => true,
        'weekly_enabled' => true,
        'weekly_day' => 0, // Sunday
        'monthly_enabled' => true,
        'monthly_day' => 1,
        'time' => '02:00',
    ]);

    // Sunday Jan 3, 2027 at 02:05 Africa/Lagos -> Weekly due, Monthly not due (day 3 != 1)
    $sunday = Carbon::create(2027, 1, 3, 2, 5, 0, 'Africa/Lagos');
    expect($service->isDueNow('weekly', $sunday))->toBeTrue();
    expect($service->isDueNow('monthly', $sunday))->toBeFalse();

    Carbon::setTestNow($sunday);
    try {
        $weeklyResult = null;
        try {
            $exit = Artisan::call('db:backup-email', ['--cadence' => 'weekly']);
            expect($exit)->toBe(0);
            expect($service->isDueNow('weekly', $sunday->copy()->addMinutes(5)))->toBeFalse();
            Mail::assertSentTimes(ScheduledBackupMail::class, 1);
            $weeklyResult = $service->getConfig()['last_delivery']['filename'] ?? null;
        } finally {
            if ($weeklyResult) {
                @unlink(storage_path('app/backups/'.$weeklyResult));
            }
        }

        // Feb 1, 2027 at 02:10 -> Monthly due once, skipped on repeat run
        $firstOfMonth = Carbon::create(2027, 2, 1, 2, 10, 0, 'Africa/Lagos');
        Carbon::setTestNow($firstOfMonth);
        expect($service->isDueNow('monthly', $firstOfMonth))->toBeTrue();

        $monthlyResult = null;
        try {
            $exitMonth = Artisan::call('db:backup-email', ['--cadence' => 'monthly']);
            expect($exitMonth)->toBe(0);
            expect($service->isDueNow('monthly', $firstOfMonth->copy()->addHour()))->toBeFalse();
            Mail::assertSentTimes(ScheduledBackupMail::class, 2);
            $monthlyResult = $service->getConfig()['last_delivery']['filename'] ?? null;
        } finally {
            if ($monthlyResult) {
                @unlink(storage_path('app/backups/'.$monthlyResult));
            }
        }
    } finally {
        Carbon::setTestNow();
    }
});
