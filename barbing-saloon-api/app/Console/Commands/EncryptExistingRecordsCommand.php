<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\Barber;
use App\Models\RefundRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\Crypto\BlindIndex;
use App\Support\Crypto\SafeEncryptedString;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EncryptExistingRecordsCommand extends Command
{
    protected $signature = 'security:encrypt-existing-records';

    protected $description = 'Idempotently encrypt existing sensitive records at rest and backfill blind indexes.';

    public function handle(): int
    {
        $updatedCount = 0;

        // 1. Secret API settings
        Setting::query()
            ->whereIn('key', Setting::SECRET_KEYS)
            ->chunkById(50, function ($settings) use (&$updatedCount): void {
                foreach ($settings as $setting) {
                    $raw = DB::table('settings')->where('id', $setting->id)->value('value');
                    if ($raw === null || $raw === '') {
                        continue;
                    }
                    if (! SafeEncryptedString::looksEncrypted((string) $raw) || $setting->group !== 'secrets') {
                        $plain = SafeEncryptedString::decryptValue($raw);
                        $setting->group = 'secrets';
                        $setting->value = $plain;
                        $setting->saveQuietly();
                        $updatedCount++;
                    }
                }
            });

        // 2. User PII & blind indexes
        User::withTrashed()->chunkById(100, function ($users) use (&$updatedCount): void {
            foreach ($users as $user) {
                $rawRow = DB::table('users')->where('id', $user->id)->first(['phone', 'real_name', 'provider_id', 'phone_bidx', 'provider_id_bidx']);
                if (! $rawRow) {
                    continue;
                }

                $dirty = false;
                $plainPhone = SafeEncryptedString::decryptValue($rawRow->phone);
                $plainRealName = SafeEncryptedString::decryptValue($rawRow->real_name);
                $plainProviderId = SafeEncryptedString::decryptValue($rawRow->provider_id);

                if ($rawRow->phone !== null && $rawRow->phone !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->phone)) {
                    $user->phone = $plainPhone;
                    $dirty = true;
                }
                if ($rawRow->real_name !== null && $rawRow->real_name !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->real_name)) {
                    $user->real_name = $plainRealName;
                    $dirty = true;
                }
                if ($rawRow->provider_id !== null && $rawRow->provider_id !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->provider_id)) {
                    $user->provider_id = $plainProviderId;
                    $dirty = true;
                }

                $expectedPhoneBidx = BlindIndex::hash(BlindIndex::canonicalPhone($plainPhone), 'user_phone');
                $expectedProviderBidx = BlindIndex::hash($plainProviderId, 'user_provider_id');
                if ($rawRow->phone_bidx !== $expectedPhoneBidx || $rawRow->provider_id_bidx !== $expectedProviderBidx) {
                    $user->phone_bidx = $expectedPhoneBidx;
                    $user->provider_id_bidx = $expectedProviderBidx;
                    $dirty = true;
                }

                if ($dirty) {
                    $user->saveQuietly();
                    $updatedCount++;
                }
            }
        });

        // 3. Barber bank accounts
        Barber::query()->chunkById(100, function ($barbers) use (&$updatedCount): void {
            foreach ($barbers as $barber) {
                $rawRow = DB::table('barbers')->where('id', $barber->id)->first(['account_name', 'account_number']);
                if (! $rawRow) {
                    continue;
                }
                $dirty = false;
                if ($rawRow->account_name !== null && $rawRow->account_name !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->account_name)) {
                    $barber->account_name = (string) $rawRow->account_name;
                    $dirty = true;
                }
                if ($rawRow->account_number !== null && $rawRow->account_number !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->account_number)) {
                    $barber->account_number = (string) $rawRow->account_number;
                    $dirty = true;
                }
                if ($dirty) {
                    $barber->saveQuietly();
                    $updatedCount++;
                }
            }
        });

        // 4. Customer addresses
        Address::query()->chunkById(100, function ($addresses) use (&$updatedCount): void {
            foreach ($addresses as $address) {
                $rawRow = DB::table('addresses')->where('id', $address->id)->first(['street', 'landmark']);
                if (! $rawRow) {
                    continue;
                }
                $dirty = false;
                if ($rawRow->street !== null && $rawRow->street !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->street)) {
                    $address->street = (string) $rawRow->street;
                    $dirty = true;
                }
                if ($rawRow->landmark !== null && $rawRow->landmark !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawRow->landmark)) {
                    $address->landmark = (string) $rawRow->landmark;
                    $dirty = true;
                }
                if ($dirty) {
                    $address->saveQuietly();
                    $updatedCount++;
                }
            }
        });

        // 5. Refund requests sensitive notes & payout accounts + barber_id backfill
        RefundRequest::with('appointment')->chunkById(100, function ($refunds) use (&$updatedCount): void {
            foreach ($refunds as $refund) {
                $rawRow = DB::table('refund_requests')->where('id', $refund->id)->first([
                    'barber_id',
                    'reason_text',
                    'decision_note',
                    'barber_note',
                    'payout_account_number',
                    'payout_account_name',
                ]);
                if (! $rawRow) {
                    continue;
                }

                $dirty = false;
                if ($rawRow->barber_id === null && $refund->appointment?->barber_id) {
                    $refund->barber_id = $refund->appointment->barber_id;
                    $dirty = true;
                }
                foreach (['reason_text', 'decision_note', 'barber_note', 'payout_account_number', 'payout_account_name'] as $col) {
                    $rawVal = $rawRow->{$col};
                    if ($rawVal !== null && $rawVal !== '' && ! SafeEncryptedString::looksEncrypted((string) $rawVal)) {
                        $refund->{$col} = (string) $rawVal;
                        $dirty = true;
                    }
                }
                if ($dirty) {
                    $refund->saveQuietly();
                    $updatedCount++;
                }
            }
        });

        $this->info("Encryption backfill completed cleanly ({$updatedCount} record(s) secured).");

        return self::SUCCESS;
    }
}
