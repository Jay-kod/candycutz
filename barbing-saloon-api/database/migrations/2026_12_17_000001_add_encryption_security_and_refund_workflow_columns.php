<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Users: drop legacy plaintext indexes before widening columns to TEXT, then add blind indexes & 2FA flag
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasIndex('users', 'users_phone_idx')) {
                $table->dropIndex('users_phone_idx');
            }
            if (Schema::hasIndex('users', 'users_social_provider_unique')) {
                $table->dropUnique('users_social_provider_unique');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->text('phone')->nullable()->change();
            $table->text('real_name')->nullable()->change();
            $table->text('provider_id')->nullable()->change();

            if (! Schema::hasColumn('users', 'phone_bidx')) {
                $table->string('phone_bidx', 64)->nullable()->after('phone');
                $table->index('phone_bidx', 'users_phone_bidx_idx');
            }
            if (! Schema::hasColumn('users', 'provider_id_bidx')) {
                $table->string('provider_id_bidx', 64)->nullable()->after('provider_id');
                $table->unique(['auth_provider', 'provider_id_bidx'], 'users_social_provider_bidx_unique');
            }
            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('is_active');
            }
        });

        // 2. Barbers: ensure payout bank columns exist and widen account_name & account_number for AES ciphertext
        Schema::table('barbers', function (Blueprint $table): void {
            if (! Schema::hasColumn('barbers', 'bank_name')) {
                $table->string('bank_name', 191)->nullable()->after('bio');
            } else {
                $table->string('bank_name', 191)->nullable()->change();
            }

            if (! Schema::hasColumn('barbers', 'account_name')) {
                $table->text('account_name')->nullable()->after('bank_name');
            } else {
                $table->text('account_name')->nullable()->change();
            }

            if (! Schema::hasColumn('barbers', 'account_number')) {
                $table->text('account_number')->nullable()->after('account_name');
            } else {
                $table->text('account_number')->nullable()->change();
            }
        });

        // 3. Addresses: widen landmark to TEXT for ciphertext
        Schema::table('addresses', function (Blueprint $table): void {
            $table->text('landmark')->nullable()->change();
        });

        // 4. Refund Requests: add Barber participation, encrypted customer payout bank fields, and gateway tracking
        Schema::table('refund_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('refund_requests', 'barber_id')) {
                $table->foreignId('barber_id')->nullable()->after('customer_id')->constrained('barbers')->nullOnDelete();
                $table->index(['barber_id', 'status'], 'refund_requests_barber_status_idx');
            }
            if (! Schema::hasColumn('refund_requests', 'barber_note')) {
                $table->text('barber_note')->nullable()->after('decision_note');
            }
            if (! Schema::hasColumn('refund_requests', 'barber_recommendation')) {
                $table->string('barber_recommendation', 32)->nullable()->after('barber_note');
            }
            if (! Schema::hasColumn('refund_requests', 'barber_responded_at')) {
                $table->timestamp('barber_responded_at')->nullable()->after('barber_recommendation');
            }
            if (! Schema::hasColumn('refund_requests', 'payout_bank_name')) {
                $table->string('payout_bank_name', 191)->nullable()->after('barber_responded_at');
            }
            if (! Schema::hasColumn('refund_requests', 'payout_bank_code')) {
                $table->string('payout_bank_code', 32)->nullable()->after('payout_bank_name');
            }
            if (! Schema::hasColumn('refund_requests', 'payout_account_number')) {
                $table->text('payout_account_number')->nullable()->after('payout_bank_code');
            }
            if (! Schema::hasColumn('refund_requests', 'payout_account_name')) {
                $table->text('payout_account_name')->nullable()->after('payout_account_number');
            }
            if (! Schema::hasColumn('refund_requests', 'gateway_fee_minor')) {
                $table->unsignedBigInteger('gateway_fee_minor')->default(0)->after('original_amount_minor');
            }
            if (! Schema::hasColumn('refund_requests', 'gateway_status')) {
                $table->string('gateway_status', 50)->nullable()->after('gateway_refund_ref');
            }
        });

        // 5. Audit Logs: add tamper-evident hash chaining columns
        Schema::table('audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_logs', 'prev_hash')) {
                $table->string('prev_hash', 64)->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('audit_logs', 'entry_hash')) {
                $table->string('entry_hash', 64)->nullable()->after('prev_hash');
                $table->index('entry_hash', 'audit_logs_entry_hash_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            if (Schema::hasIndex('audit_logs', 'audit_logs_entry_hash_idx')) {
                $table->dropIndex('audit_logs_entry_hash_idx');
            }
            foreach (['prev_hash', 'entry_hash'] as $col) {
                if (Schema::hasColumn('audit_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('refund_requests', function (Blueprint $table): void {
            if (Schema::hasIndex('refund_requests', 'refund_requests_barber_status_idx')) {
                $table->dropIndex('refund_requests_barber_status_idx');
            }
            if (Schema::hasColumn('refund_requests', 'barber_id')) {
                $table->dropConstrainedForeignId('barber_id');
            }
            foreach ([
                'barber_note',
                'barber_recommendation',
                'barber_responded_at',
                'payout_bank_name',
                'payout_bank_code',
                'payout_account_number',
                'payout_account_name',
                'gateway_fee_minor',
                'gateway_status',
            ] as $col) {
                if (Schema::hasColumn('refund_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasIndex('users', 'users_phone_bidx_idx')) {
                $table->dropIndex('users_phone_bidx_idx');
            }
            if (Schema::hasIndex('users', 'users_social_provider_bidx_unique')) {
                $table->dropUnique('users_social_provider_bidx_unique');
            }
            foreach (['phone_bidx', 'provider_id_bidx', 'two_factor_enabled'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
