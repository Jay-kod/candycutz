# CandyCutz Database Architecture & Runbook

**Last verified:** 2026-12-18  
**Schema Snapshot:** 68 PHP migrations · 48 Eloquent models

This document is the guide to the CandyCutz database schema, relational structure, field-level encryption and blind-index columns, indexing strategy, concurrency controls, and disaster recovery runbook.

---

## 1. Architectural Overview

CandyCutz enforces a single canonical database tier owned by `barbing-saloon-api`. All clients (Web PWA, standalone Expo app under `MOBILE/`, and Admin dashboards) interface with this database strictly via `/api/v1/*`.

- **Production Database:** MySQL 8.0 (InnoDB engine, `utf8mb4` collation) on Railway.
- **Automated Test Database:** SQLite 3 (in-memory isolated snapshots via `RefreshDatabase`).
- **ORM:** Laravel Eloquent with explicit API Resources, encrypted casts, and foreign-key constraints.

---

## 2. Core Table Groups

1. **`users`**
   - Roles: `customer`, `barber`, `admin`, `super_admin`.
   - Unique `email`, `@`-prefixed `username`, `is_active`, `status`, `email_verified_at`, `two_factor_enabled`, `gender`.
   - **Encrypted at rest:** `phone`, `real_name`, `provider_id` (`TEXT` columns using `SafeEncryptedString`).
   - **Blind indexes:** `phone_bidx` (indexed), `provider_id_bidx` (unique composite `(auth_provider, provider_id_bidx)`).

2. **`barbers`, `working_hours`, `blocked_periods`**
   - Extends user profiles for barbers with `chair_status` (`available`, `busy`, `on_break`, `offline`), bio, specialties, rating, and availability schedules.
   - **Encrypted payout columns:** `account_name`, `account_number` (`TEXT`).

3. **`services`, `service_categories`, `facilities`, `facility_service`**
   - Service catalogue with durations, prices, featured flags, active status, sort ordering, and linked shop tools/facilities.

4. **`appointments` & `appointment_items`**
   - Central reservation records with pessimistic row locking (`lockForUpdate()`) during booking creation.
   - Lifecycle states: `draft`, `pending`, `confirmed`, `checked_in`, `in_progress`, `completed`, `cancelled`, `no_show`.
   - Supports express daily-counter walk-ins via `walk_in_sequence` (resetting daily) and anonymous titles (`CUS/WALK-IN/YYYY-MM-DD/HH:MM`).

5. **`payments`, `payment_transactions`, `payment_audits`, `refund_requests`**
   - `payments`: Tracks service principal, customer-paid Paystack processing fees, total amount paid, gateway verification status, nullable `customer_id` (for anonymous express walk-ins), and SLA expiration timestamps for manual bank transfers.
   - `payment_transactions`: Immutable gateway capture/refund ledger with unique event-ID idempotency constraints.
   - `refund_requests`: End-to-end refund pipeline linking `customer_id`, optional `barber_id` (`barber_note`, `barber_recommendation`, `barber_responded_at`), admin decision/payout fields, and **encrypted payout bank columns** (`payout_account_number`, `payout_account_name`).

6. **`addresses`**
   - Saved customer locations for Keffi home-service bookings. `landmark` is widened to `TEXT` and encrypted at rest.

7. **`audit_logs`**
   - Append-only security and operations log (`user_id`, `user_role`, `action`, `module`, `target_type`, `target_id`, `old_value`, `new_value`, `ip_address`, `user_agent`, `prev_hash`, `entry_hash`).
   - Records cross-portal login attempts (`auth.portal_mismatch`), admin lockouts, 2FA events, Step-Up confirmations, and financial overrides.

8. **`notifications`, `notification_deliveries`, `device_tokens`**
   - In-app welcome/transactional notifications, Brevo/SMTP/push delivery audit records, and Expo/FCM/APNS tokens.

9. **`gallery`, `blog_posts`, `testimonials`, `settings`**
   - CMS content, hero configurations, brand identity, testimonials moderation (`is_approved`, `is_featured`), feature flags, Google OAuth settings, and Brevo/SMTP runtime configuration.

---

## 3. Recent Schema Milestones (December 2026)

| Migration | Purpose |
| --- | --- |
| `2026_11_26_000004_create_refund_requests_table.php` | Introduces end-to-end customer refund requests table |
| `2026_12_17_000001_add_encryption_security_and_refund_workflow_columns.php` | Widens encrypted PII/bank columns to `TEXT`, adds `phone_bidx` & `provider_id_bidx` blind indexes, adds `users.two_factor_enabled`, and adds barber recommendation + encrypted payout bank columns to `refund_requests` |
| `2026_12_17_150000_add_walk_in_sequence_and_nullable_payment_customer.php` | Adds daily-resetting walk-in sequence support and allows anonymous walk-in payments with nullable `customer_id` |

---

## 4. Indexing Strategy

| Table | Key Indexes | Purpose |
| --- | --- | --- |
| `users` | `(role, status)`, `phone_bidx`, unique `(auth_provider, provider_id_bidx)` | Role filtering and fast blind-index lookups without storing plaintext PII indexes |
| `working_hours` | `(barber_id, day_of_week)` | Fast barber shift lookup during slot calculation |
| `services` | `(is_active, category_id, display_order)`, `(is_active, is_featured)` | Fast public catalogue and featured queries |
| `appointments` | `(barber_id, appointment_date, status)`, `(customer_id, status)`, `(appointment_date, status)` | Slot locking, customer history, and daily salon operations |
| `payments` | unique `transaction_ref`, `(appointment_id, status)`, `(status, created_at)`, `(status, sla_expires_at)` | Webhook idempotency, verification queue, and SLA monitoring |
| `refund_requests` | `(barber_id, status)` | Fast barber recommendation queue and admin refund filtering |
| `notifications` | `(recipient_id, is_read, created_at)` | Fast unread badge count and paginated notification feed |
| `testimonials` | `(is_approved, is_featured)`, `(barber_id, is_approved)` | Ensures only live approved/featured reviews reach public endpoints |
| `blog_posts` | `(status, published_at)` | Chronological published blog queries |

---

## 5. Disaster Recovery & Operational Commands

```powershell
cd barbing-saloon-api

# Backfill encryption & blind indexes on existing plaintext records (idempotent)
C:\xampp\php\php.exe artisan security:encrypt-existing-records

# Create a consistent database backup snapshot
C:\xampp\php\php.exe artisan db:backup

# Restore from latest snapshot and verify integrity
C:\xampp\php\php.exe artisan db:restore

# Force restore a specific snapshot file
C:\xampp\php\php.exe artisan db:restore storage/app/backups/<filename>.sql --force
```

Temporary and SQLite journal files are automatically excluded from backup listings.
