<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('blog_reactions')) {
            return;
        }

        $duplicateGroups = DB::table('blog_reactions')
            ->select('post_id', 'customer_id')
            ->selectRaw('MAX(id) as keep_id')
            ->groupBy('post_id', 'customer_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            DB::table('blog_reactions')
                ->where('post_id', $group->post_id)
                ->where('customer_id', $group->customer_id)
                ->where('id', '<>', $group->keep_id)
                ->delete();
        }

        Schema::table('blog_reactions', function (Blueprint $table): void {
            $table->unique(['post_id', 'customer_id'], 'blog_reactions_post_customer_unique');
            $table->dropUnique('blog_reactions_post_id_customer_id_reaction_type_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('blog_reactions')) {
            return;
        }

        Schema::table('blog_reactions', function (Blueprint $table): void {
            $table->unique(['post_id', 'customer_id', 'reaction_type']);
            $table->dropUnique('blog_reactions_post_customer_unique');
        });
    }
};
