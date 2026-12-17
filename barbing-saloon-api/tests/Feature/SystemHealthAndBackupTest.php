<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $backupDir = storage_path('app/backups');
    if (! File::isDirectory($backupDir)) {
        File::makeDirectory($backupDir, 0755, true);
    }
});

it('allows admin to fetch system overview and health details', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->getJson('/api/v1/admin/system/overview');
    $response->assertOk();
    $response->assertJsonPath('success', true);
    $response->assertJsonStructure([
        'data' => [
            'status',
            'summary' => [
                'database_connected',
                'open_groups_count',
                'events_24h_count',
                'backups_count',
            ],
            'server_time',
        ],
    ]);

    $detailResponse = $this->actingAs($admin)->getJson('/api/v1/admin/system/health/detail');
    $detailResponse->assertOk();
    $detailResponse->assertJsonPath('success', true);
    $detailResponse->assertJsonStructure([
        'data' => [
            'status',
            'checks' => [
                'database' => [
                    'status',
                    'connection',
                    'driver',
                    'database_name',
                    'tables_count',
                ],
                'cache',
                'storage',
                'environment',
            ],
        ],
    ]);
    $detailResponse->assertJsonPath('data.checks.database.database_name', ':memory:');
});

it('allows admin to run live interactive self diagnostic test', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->postJson('/api/v1/admin/system/health/test', [
        'type' => 'all',
    ]);

    $response->assertOk();
    $response->assertJsonPath('success', true);
    $response->assertJsonPath('data.all_passed', true);
    expect($response->json('data.results.database.passed'))->toBeTrue();
    expect($response->json('data.results.database.connection'))->toBe('sqlite');
    expect($response->json('data.results.database.database_name'))->toBe(':memory:');
    expect($response->json('data.results.cache.passed'))->toBeTrue();
    expect($response->json('data.results.storage.passed'))->toBeTrue();
});

it('allows admin to create, list, and delete backups', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    // 1. Create a backup
    $createResponse = $this->actingAs($admin)->postJson('/api/v1/admin/system/backups');

    $createResponse->assertOk();
    $createResponse->assertJsonPath('success', true);
    $createdFile = $createResponse->json('data.filename');
    expect($createdFile)->toMatch('/^candycutz_backup_\d{4}-\d{2}-\d{2}_\d{6}_\d{6}\.sqlite\.enc$/');
    $backupPath = storage_path('app/backups/'.$createdFile);
    expect(File::exists($backupPath))->toBeTrue();
    expect(File::size($backupPath))->toBeGreaterThan(0);

    $tempPlainPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cc_verify_'.uniqid().'.sqlite';
    app(\App\Domain\Shared\Services\BackupEncryptionService::class)->decryptFile($backupPath, $tempPlainPath);
    $snapshot = new PDO('sqlite:'.$tempPlainPath);
    expect($snapshot->query('PRAGMA integrity_check')->fetchColumn())->toBe('ok');
    unset($snapshot);
    @unlink($tempPlainPath);

    // 2. List backups
    $listResponse = $this->actingAs($admin)->getJson('/api/v1/admin/system/backups');
    $listResponse->assertOk();
    $filenames = collect($listResponse->json('data.backups'))->pluck('filename')->all();
    expect($filenames)->toContain($createdFile);

    // 3. Download backup
    $downloadResponse = $this->actingAs($admin)->get("/api/v1/admin/system/backups/{$createdFile}/download");
    $downloadResponse->assertOk();

    // 4. Delete backup
    $deleteResponse = $this->actingAs($admin)->deleteJson("/api/v1/admin/system/backups/{$createdFile}");
    $deleteResponse->assertOk();
    $deleteResponse->assertJsonPath('success', true);

    $verifyList = $this->actingAs($admin)->getJson('/api/v1/admin/system/backups');
    $remaining = collect($verifyList->json('data.backups'))->pluck('filename')->all();
    expect($remaining)->not->toContain($createdFile);
});

it('runs the restore command after admin confirmation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $createdFile = 'restore_test_'.uniqid().'.sqlite';
    $backupPath = storage_path('app/backups').DIRECTORY_SEPARATOR.$createdFile;
    File::put($backupPath, 'snapshot');

    Artisan::shouldReceive('call')
        ->once()
        ->with('db:restore', [
            'file' => $backupPath,
            '--force' => true,
        ])
        ->andReturn(0);
    Artisan::shouldReceive('output')
        ->once()
        ->andReturn('Database restore drill SUCCESSFUL!');

    $restoreResponse = $this->actingAs($admin)->postJson('/api/v1/admin/system/backups/restore', [
        'filename' => $createdFile,
        'confirm' => true,
    ]);

    $restoreResponse->assertOk();
    $restoreResponse->assertJsonPath('success', true);
    $restoreResponse->assertJsonPath('data.restored_file', $createdFile);

    File::delete($backupPath);
});

it('denies customers from accessing system health or backups', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)
        ->getJson('/api/v1/admin/system/overview')
        ->assertStatus(403);

    $this->actingAs($customer)
        ->getJson('/api/v1/admin/system/backups')
        ->assertStatus(403);
});

it('ignores transient journal and temporary files when listing backups', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $dir = storage_path('app/backups');
    File::ensureDirectoryExists($dir);

    $validName = 'valid_snapshot_'.uniqid().'.sqlite';
    $journalName = 'active_write_'.uniqid().'.sqlite-journal';
    $tmpName = 'pending_encrypt_'.uniqid().'.sqlite.enc.tmp_dump';

    File::put($dir.DIRECTORY_SEPARATOR.$validName, 'sqlite-snapshot');
    File::put($dir.DIRECTORY_SEPARATOR.$journalName, 'journal');
    File::put($dir.DIRECTORY_SEPARATOR.$tmpName, 'tmp');

    try {
        $response = $this->actingAs($admin)->getJson('/api/v1/admin/system/backups');
        $response->assertOk();
        $filenames = collect($response->json('data.backups'))->pluck('filename')->all();
        expect($filenames)->toContain($validName);
        expect($filenames)->not->toContain($journalName);
        expect($filenames)->not->toContain($tmpName);
    } finally {
        File::delete([
            $dir.DIRECTORY_SEPARATOR.$validName,
            $dir.DIRECTORY_SEPARATOR.$journalName,
            $dir.DIRECTORY_SEPARATOR.$tmpName,
        ]);
    }
});
