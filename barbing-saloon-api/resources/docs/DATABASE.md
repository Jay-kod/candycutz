# CandyCutz — Database Schema & Integrity Reference

**Primary Engine (Production & Local):** MySQL `9` (`utf8mb4` / `utf8mb4_unicode_ci`)  
**Automated Test Engine:** In-memory SQLite (`barbing-saloon-api/.env.testing`)  
**Schema Footprint (2026-12-30):** `70` Migrations · `48` Eloquent Models · `59` Active Tables  
**Source of Truth:** `barbing-saloon-api/database/migrations/`

---

## 1. Domain Entity Groups

| Group | Core Tables / Models | Responsibilities |
| --- | --- | --- |
| **Identity & Access** | `users`, `personal_access_tokens`, `audit_logs`, `consent_records` | Encrypted PII + blind indexes, role assignment, Sanctum tokens, consent tracking, tamper-evident hash chain |
| **Catalogue & Operations** | `services`, `service_categories`, `barbers`, `barber_schedules`, `barber_blocked_periods`, `working_hours`, `holidays`, `home_service_zones`, `facilities` | Pricing, duration, cleanup buffers, Keffi zones, working shifts, chair availability |
| **Bookings & Walk-Ins** | `bookings`, `booking_items`, `appointments`, `walk_in_counters` | Concurrent slot holds (`lockForUpdate()`), verification codes (`CC-*`), daily-resetting walk-in sequence (`CUS/WALK-IN/YYYY-MM-DD/HH:MM`) |
| **Payments & Refunds** | `payments`, `refund_requests`, `payment_webhook_events`, `idempotency_keys` | Paystack transactions, customer fee breakdown, manual bank transfer SLAs, issue-gated refund requests + encrypted bank payout fields, nullable `customer_id` for anonymous walk-ins |
| **Content & Marketing** | `settings`, `testimonials`, `gallery_images`, `blog_posts`, `newsletter_subscribers` | Public hero/page settings, animated sections, moderation (`is_approved`, `is_featured`), lookbooks |
| **Notifications & System** | `notifications`, `notification_deliveries`, `notification_preferences`, `user_devices`, `failed_jobs`, `system_errors` | Multi-channel in-app & Brevo email logs, quiet hours, dead-letter vault |

---

## 2. Encrypted Columns & Blind Indexes

All PII and sensitive financial payout attributes use AES-256-GCM transparent Eloquent encryption with HMAC-SHA256 blind indexes where indexed lookup is required:
- `users`: encrypted contact/identity fields + `email_hash`, `phone_hash`, `username_hash`
- `bookings` / `appointments`: encrypted customer snapshot notes/contact fields
- `payments`: encrypted manual/refund bank payout fields (account name, bank, account number) + nullable `customer_id` for quick anonymous walk-ins
- `customer_reviews`: encrypted reviewer metadata
- `settings`: encrypted infrastructure tokens (e.g., Railway Monitor API token stored via Super Admin settings)

Run `php artisan security:encrypt-existing-records` after schema upgrades or imports to ensure every record carries encrypted attributes and up-to-date blind indexes cleanly (idempotent).

---

## 3. Concurrency, Integrity & Composite Indexes

- **Double-Booking Prevention:** `BookingService` encloses slot creation in `DB::transaction()` with pessimistic `lockForUpdate()` over overlapping appointment windows.
- **Key Composite Indexes:**
  - `appointments`: `(barber_id, scheduled_at, status)`, `(booking_code)`
  - `payments`: `(status, created_at)`, `(gateway_reference)`
  - `testimonials`: `(is_approved, is_featured)`, `(barber_id, is_approved)`
  - `blog_posts`: `(status, published_at)`
  - `notifications`: `(user_id, read_at, created_at)`

---

## 4. Backup, Restore & Maintenance Commands

Run inside `barbing-saloon-api` (`C:\xampp\php\php.exe` locally on Windows):

```powershell
# Create an atomic database snapshot
C:\xampp\php\php.exe artisan db:backup

# Restore from the latest snapshot and verify integrity
C:\xampp\php\php.exe artisan db:restore

# Force restore a specific snapshot file
C:\xampp\php\php.exe artisan db:restore storage/app/backups/<filename>.sql --force

# Backfill encryption & blind indexes on any plaintext rows (idempotent)
C:\xampp\php\php.exe artisan security:encrypt-existing-records

# Verify / rebuild append-only audit log SHA-256 chain after external restore
C:\xampp\php\php.exe artisan audit:rechain
```

Transient journal and SQLite temporary files are automatically filtered out of backup listings. For full host-to-host MySQL dumps, row verification, and `/app/storage/app` transfer steps, follow [`DEPLOYMENT-AND-MIGRATION.md`](./DEPLOYMENT-AND-MIGRATION.md).
