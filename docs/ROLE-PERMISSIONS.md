# CandyCutz — Role & Permission Matrix

**Last verified:** 2026-12-18  
**Authoritative Architecture:** [`../ARCHITECTURE.md`](../ARCHITECTURE.md) §4  
**Framework:** Laravel 12 Middleware Guards, Policies & Strict Portal Isolation

---

## 1. Role Definitions & Strict 1-to-1 Login Portals

Every web login portal accepts **only** its assigned role. Cross-portal login attempts return `403 AUTH_PORTAL_FORBIDDEN` (`"You do not have access to log in here."`), issue zero tokens or 2FA challenges, log `auth.portal_mismatch`, and redirect to `/`.

| Role Identifier | DB Value | Dedicated Login URL | Dashboard Prefix | Description |
| :--- | :--- | :--- | :--- | :--- |
| `super_admin` | `'super_admin'` | `/superadmin/login` | `/superadmin/*` | Global platform administrator controlling users, roles, audit logs, security policies, and governance. |
| `admin` | `'admin'` | `/admin/login` | `/admin/*` | Shop manager running operations, CMS, services, payments, issue-gated refunds, barbers, customers, and reports. |
| `barber` | `'barber'` | `/barber/login` | `/barber/dashboard/*` | Staff barber managing chair status, assigned bookings, express walk-ins, schedule, refund recommendations, portfolio, and own blog posts. |
| `customer` | `'customer'` | `/customer/login` (alias `/login`) | `/customer/dashboard/*` | Grooming client booking appointments, uploading transfer receipts, tracking visits, submitting reviews, and requesting refunds. |

---

## 2. Granular Permission Capabilities

| Capability | Super Admin | Admin | Barber | Customer | Public / Guest |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Browse Services, Barbers, Gallery & Blog** | Yes | Yes | Yes | Yes | Yes |
| **Book Online Appointment** | Yes | Yes | — | Yes | Redirects to login |
| **Create Express Daily-Counter Walk-In** | Yes | Yes | Yes | No | No |
| **Cancel Own Booking** | Yes | Yes | No | Yes (within policy) | No |
| **Approve / Force-Approve / Reassign Booking** | Yes | Yes | No | No | No |
| **Mark Booking Completed / No-Show** | Yes | Yes | Yes (assigned) | No | No |
| **Verify Manual Bank Transfer Receipt** | Yes | Yes | Yes (assigned) | No | No |
| **View Live Payments & Refunds Command Center** | Yes | Yes | No | Own payments only | No |
| **Request Refund** | — | — | Recommendation/note | Yes (own booking) | No |
| **Finalize Refund / Gateway Payout (2FA Step-Up)** | Yes | Yes | No | No | No |
| **Manage Customers (CRUD, Suspend, Reset)** | Yes | Yes | No | Own profile only | No |
| **Manage Barbers (CRUD, Hours, Payout Bank)** | Yes | Yes | Own hours/profile | No | No |
| **Bulk Service Import (PDF / CSV / TXT)** | Yes | Yes | No | No | No |
| **Moderate Testimonials (Live Preview & Bulk Delete)** | Yes | Yes | No | Create review only | View approved only |
| **Manage CMS Website Content & Shop Map Pin** | Yes | Yes | No | No | No |
| **Manage Blog Posts** | Yes | Yes | Own posts only | No | View published only |
| **Configure Email (Brevo/SMTP), Google OAuth & Flags** | Yes | Yes | No | No | No |
| **Execute Backups, Health Diagnostics & Failed Job Retries** | Yes | Yes | No | No | No |
| **Manage Users & Role Provisioning** | Yes | No | No | No | No |
| **Inspect Hash-Chained System Audit Logs** | Yes | No | No | No | No |
| **Manage Maintenance Mode & Global Security Policy** | Yes | No | No | No | No |

---

## 3. Authorization & Security Layers

1. **`auth:sanctum`**: Authenticates Bearer tokens (with role-scoped expirations and selective single-session revocation).
2. **`check.role:role1,role2`**: Coarse route-group gate rejecting unauthorized roles with `403`.
3. **Policies & Gates (`AppointmentPolicy`, `manage-customers`)**: Fine-grained record ownership and privileged access checks.
4. **`EnsureUserActive` Middleware**: Blocks suspended or deactivated accounts across protected endpoints.
5. **Strict Portal Isolation (`portal` field)**: Enforced on `/auth/login`, `/auth/verify-2fa`, `/auth/demo-login`, and `/auth/social-login` with defense-in-depth inside `auth.store.js`.
6. **2FA Step-Up (`X-Step-Up-Token`)**: Required before finalizing sensitive admin actions such as refund payouts when Step-Up enforcement is enabled.
