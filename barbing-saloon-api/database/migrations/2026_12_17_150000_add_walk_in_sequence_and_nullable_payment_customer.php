<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                if (! Schema::hasColumn('appointments', 'walk_in_sequence')) {
                    $table->unsignedInteger('walk_in_sequence')->nullable()->after('source');
                }
                if (! Schema::hasColumn('appointments', 'payment_method')) {
                    $table->string('payment_method', 50)->nullable()->after('payment_status');
                }
                $table->index(['appointment_date', 'walk_in_sequence'], 'appointments_date_walk_in_seq_idx');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->string('transaction_type', 50)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payment_transactions')) {
            Schema::table('payment_transactions', function (Blueprint $table) {
                $table->string('transaction_type', 50)->change();
            });
        }

        if (Schema::hasTable('appointments')) {
            Schema::table('appointments', function (Blueprint $table) {
                try {
                    $table->dropIndex('appointments_date_walk_in_seq_idx');
                } catch (\Throwable) {
                }
                $cols = [];
                if (Schema::hasColumn('appointments', 'walk_in_sequence')) {
                    $cols[] = 'walk_in_sequence';
                }
                if (Schema::hasColumn('appointments', 'payment_method')) {
                    $cols[] = 'payment_method';
                }
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
