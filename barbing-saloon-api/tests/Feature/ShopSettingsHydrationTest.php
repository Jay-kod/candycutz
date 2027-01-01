<?php

declare(strict_types=1);

use App\Domain\Shared\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;

it('hydrates canonical shop settings from legacy keys without overwriting saved values', function () {
    $superAdmin = User::factory()->create(['role' => UserRole::super_admin, 'is_active' => true]);

    Setting::updateOrCreate(['key' => 'saloon_name'], ['value' => 'CandyCutz Royal', 'group' => 'general']);
    Setting::updateOrCreate(['key' => 'tagline'], ['value' => 'Sharp Fades Always', 'group' => 'general']);
    Setting::updateOrCreate(['key' => 'about_teaser_text'], ['value' => 'Luxury grooming studio in Keffi.', 'group' => 'about']);
    Setting::updateOrCreate(['key' => 'bank_name'], ['value' => 'Zenith Bank', 'group' => 'payment']);
    Setting::updateOrCreate(['key' => 'account_name'], ['value' => 'CandyCutz Ltd', 'group' => 'payment']);
    Setting::updateOrCreate(['key' => 'account_number'], ['value' => '1012345678', 'group' => 'payment']);
    Setting::updateOrCreate(['key' => 'social_tiktok'], ['value' => 'https://tiktok.com/@candycutz', 'group' => 'social']);
    Setting::updateOrCreate(['key' => 'currency'], ['value' => 'USD', 'group' => 'general']);

    $res = $this->actingAs($superAdmin)->getJson('/api/v1/admin/settings')->assertOk();

    $res->assertJsonPath('data.site_name', 'CandyCutz Royal')
        ->assertJsonPath('data.brand_name', 'CandyCutz Royal')
        ->assertJsonPath('data.brand_tagline', 'Sharp Fades Always')
        ->assertJsonPath('data.site_description', 'Luxury grooming studio in Keffi.')
        ->assertJsonPath('data.manual_transfer_bank', 'Zenith Bank')
        ->assertJsonPath('data.manual_transfer_account_name', 'CandyCutz Ltd')
        ->assertJsonPath('data.manual_transfer_account_number', '1012345678')
        ->assertJsonPath('data.tiktok', 'https://tiktok.com/@candycutz')
        ->assertJsonPath('data.currency', 'USD');
});

it('synchronizes legacy saloon_name, shop_name, tagline, and timezone aliases when saving shop settings', function () {
    $superAdmin = User::factory()->create(['role' => UserRole::super_admin, 'is_active' => true]);

    $this->actingAs($superAdmin)->postJson('/api/v1/admin/settings', [
        'settings' => [
            'site_name' => 'Royal Cutz Lounge',
            'brand_name' => 'Royal Cutz',
            'brand_tagline' => 'Refined Executive Barbering',
            'timezone' => 'Africa/Lagos',
        ],
    ])->assertOk();

    expect(Setting::getValue('saloon_name'))->toBe('Royal Cutz');
    expect(Setting::getValue('shop_name'))->toBe('Royal Cutz');
    expect(Setting::getValue('tagline'))->toBe('Refined Executive Barbering');
    expect(Setting::getValue('shop_timezone'))->toBe('Africa/Lagos');
});
