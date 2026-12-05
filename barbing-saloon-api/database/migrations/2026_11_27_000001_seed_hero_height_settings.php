<?php

declare(strict_types=1);

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Setting::firstOrCreate(
            ['key' => 'hero_height'],
            [
                'value' => (string) Setting::DEFAULT_HOME_HERO_HEIGHT,
                'group' => 'hero',
            ]
        );

        foreach (Setting::PAGE_HERO_PAGES as $page) {
            $defaultHeight = $page === 'home'
                ? Setting::DEFAULT_HOME_HERO_HEIGHT
                : Setting::DEFAULT_PAGE_HERO_HEIGHT;

            Setting::firstOrCreate(
                ['key' => "page_hero_{$page}_height"],
                [
                    'value' => (string) $defaultHeight,
                    'group' => 'hero',
                ]
            );
        }
    }

    public function down(): void
    {
        $keys = array_merge(
            ['hero_height'],
            array_map(
                static fn (string $page): string => "page_hero_{$page}_height",
                Setting::PAGE_HERO_PAGES
            )
        );

        Setting::whereIn('key', $keys)->delete();
    }
};
