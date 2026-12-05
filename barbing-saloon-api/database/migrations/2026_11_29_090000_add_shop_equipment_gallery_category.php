<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gallery_categories')) {
            return;
        }

        if (DB::table('gallery_categories')->where('slug', 'shop-equipment')->exists()) {
            return;
        }

        $now = now();
        DB::table('gallery_categories')->insert([
            'name' => 'Shop Equipment',
            'slug' => 'shop-equipment',
            'icon' => 'camera',
            'description' => 'Equipment and tools used by our barbers.',
            'display_order' => 6,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // Keep category data and any gallery items using it.
    }
};
