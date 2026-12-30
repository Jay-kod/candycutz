# CandyCutz — Role & Permissions Matrix

**Enforcement Middleware:** `App\Http\Middleware\CheckRole` (`check.role`) & `RequireStepUpAuth` (`step.up`)  
**Last Verified:** December 30, 2026

CandyCutz enforces strict portal and API isolation across five privilege tiers. Unauthorized requests fail closed with HTTP `403` JSON (`{ "success": false, "message": "Forbidden", "code": 403 }`).

---

## Capability Matrix

| Capability | Public / Guest | Customer | Barber | Admin | Super Admin |
| --- | :---: | :---: | :---: | :---: | :---: |
| Browse Services, Lookbook, Barbers, Blog & Approved Testimonials | Yes | Yes | Yes | Yes | Yes |
| Book Appointments & Compute Live Slot Availability | — | Yes | — | Yes | Yes |
| Express Daily-Counter Walk-In Checkout (Anonymous & Named) | — | — | Yes | Yes | Yes |
| View Verification Codes (`CC-*`) & Upload Transfer Receipts | — | Own | — | All | All |
| Submit Reviews on Completed Appointments & Manage Wishlist | — | Own | — | Moderate | Moderate |
| Manage Chair Status (`Available` / `Break`) & Working Shifts | — | — | Own | All | All |
| Complete / Mark No-Show on Assigned Appointments | — | — | Own | All | All |
| View Barber Analytics & Financial Reports (`/barber/analytics`, `/barber/reports`) | — | — | Own | All | All |
| Update Barber Cover/Avatar Profile, Specialties & Day/Night Theme | — | — | Own | All | All |
| Manage Shop Services, Bulk PDF/CSV Import, CMS, Blog & Testimonials | — | — | — | Yes | Yes |
| Payments Monitor, Verify Manual Transfers & Reassign Barbers | — | — | — | Yes | Yes |
| Issue-Gated Refund Execution (`no_show` / Issue Rows Only) | — | — | — | Yes (`step.up`) | Yes (`step.up`) |
| Brevo Email Console & Notification Broadcasts | — | — | — | Yes | Yes |
| System Health, Circuit Breakers & Dead-Letter Failed Jobs | — | — | — | Yes | Yes |
| Create/Suspend Admins & Assign Privileged Roles | — | — | — | — | Yes |
| Inspect Tamper-Evident Audit Chain (`/superadmin/audit-logs`) | — | — | — | — | Yes |
| **Railway Infrastructure Monitor** (Metrics, Spend, Probes, Logs) | — | — | — | — | Yes |
| **Railway Container Actions** (Restart, Redeploy, Monitor Settings) | — | — | — | — | Yes (`step.up`) |
| **System Documentation Vault** (`/superadmin/docs` & OpenAPI Export) | — | — | — | — | Yes |

---

## Enforcement Rules

1. **Middleware-First Authorization:** Every authenticated route declares `check.role:<allowed_roles>`; controllers never trust client-supplied `role` fields or user IDs.
2. **Audit Logging:** All non-`GET`/non-`HEAD` requests performed by `super_admin` and all security-sensitive mutations record append-only entries in `audit_logs`.
3. **2FA Step-Up Protection (`step.up`):** Critical financial payouts and infrastructure mutations require an active `X-Step-Up-Token` validated via password or email OTP.
