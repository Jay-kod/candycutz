<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('facilities')) {
            Schema::table('facilities', function (Blueprint $table) {
                $table->string('category')->nullable()->default('amenity')->change();
                $table->string('image_alt', 160)->nullable()->change();
                $table->unsignedInteger('sort_order')->default(0)->change();
            });

            DB::table('facilities')->whereNull('category')->update(['category' => 'amenity']);
            DB::table('facilities')->whereNull('image_alt')->update(['image_alt' => DB::raw('name')]);
            DB::table('facilities')->whereNull('sort_order')->update(['sort_order' => 0]);
        }
    }

    public function down(): void
    {
        // The original columns and existing data are retained.
    }
};
