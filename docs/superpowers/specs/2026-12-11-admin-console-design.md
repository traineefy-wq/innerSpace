# Admin console — design

Date: 2026-12-11. Status: awaiting approval. Size: project, built in five steps. This document fixes the whole shape and specifies Step 1 in detail. Steps 2–5 get a short design addendum before each is built.

## Intent

Today `/admin` is one read-only page (4 stat cards, 4 tabs) gated by an email allow-list (`ADMIN_EMAILS`). The owner wants a real back office that covers the website: manage users, payments and refunds, subscription/session plans, banner images and videos for any section, SEO, analytics, and staff roles with permissions. Layout: left navigation sidebar, right content area.

## Goals

- One admin shell (sidebar + content) that every admin page lives in.
- Staff roles with granular permissions; sidebar and every route/API call respect them.
- An audit log of consequential admin actions.
- Everything editable at runtime that is currently in `config/innerspace.php` or hard-coded (plans, hero/banners, SEO), with config kept as fallback.
- Same visual language as the app (Bootstrap + `in-app` classes + Alpine).

## Non-goals / anti-goals

- No real recurring-billing backend for subscription plans (they stay display-only unless asked later).
- No new JS framework or build dependency for charts/permissions.
- Admin changes must never break a public page: missing DB rows fall back to config defaults ("degrade, don't crash").
- Admin copy must keep the product framing (CLAUDE.md §1): no therapy/diagnosis claims in editable content guidance.

## Approaches (decided)

1. **Permissions:** own small tables, not `spatie/laravel-permission`. Roles hold a JSON list of permission keys; the permission catalogue lives in config. Chosen for zero dependencies and fit with the project's config-as-source-of-truth style. Fixed role column rejected (owner wants editable roles).
2. **Content storage (Steps 4–5):** `site_settings` key/value + `media` table, config as fallback. Per-section tables rejected as rigid.
3. **Plans (Step 3):** DB becomes source of truth, config seeds/falls back. This deliberately departs from CLAUDE.md §5 ("plans only in config"); CLAUDE.md gets updated in Step 3. Session price/limit snapshots and the server-side amount check keep working.

## Constraints

- Laravel 12, PHP 8.2+, MySQL, Blade + Bootstrap + Alpine (no Tailwind in this build). Money is integer paise. `chat_sessions` / UUID ids stay as they are.
- Existing JSON contract `/api/admin/*` and error shape `{error, code}` stay; permission failures return 403 `ADMIN_REQUIRED` (or `PERMISSION_DENIED` for signed-in staff lacking one permission).
- Crisis/safety data is sensitive: `safety.view` is its own permission.

## Roadmap

| Step | Scope |
|---|---|
| 1 | Admin shell, roles & permissions, staff management, audit log, dashboard + analytics, existing lists moved into the shell |
| 2 | Users (detail, suspend/delete), payments list/detail, real Razorpay refunds |
| 3 | Plans and subscription-plan management |
| 4 | Banners, images, video per section, content pages |
| 5 | SEO: per-page meta, sitemap/robots editor, redirects |

## Step 1 — detailed design

### Access model
- `users.role_id` nullable FK to `admin_roles` (`nullOnDelete` is not allowed for assigned roles: deleting a role in use is blocked).
- A user is **staff** if their email is in `ADMIN_EMAILS` (always **Super Admin**, cannot be demoted) or they have a role.
- `User::isAdmin()` = staff (keeps existing callers working). New: `isSuperAdmin()`, `hasPermission(string)`, `permissions(): array`. Super Admin has every permission, including ones added later.
- Guard rails: the last Super Admin role holder cannot be removed or demoted; the built-in Super Admin role cannot be edited or deleted; a user cannot change their own role.

### Tables (new migrations)
- `admin_roles`: id, `name` unique, `slug` unique, `description` null, `permissions` json (array of keys), `is_system` bool, timestamps.
- `users.role_id` added (indexed).
- `admin_audit_logs`: id, `user_id` (actor, nullOnDelete), `action` string (e.g. `role.updated`), `subject_type` null, `subject_id` null, `summary` string, `meta` json null (changed fields; never secrets), `ip_address`, `created_at`. Index `created_at desc`.
- Seeder creates system roles: Super Admin (all), Finance, Support, Content Editor, SEO Manager.

### Permission catalogue (`config/admin.php`)
Grouped keys with labels, used by both the role editor UI and validation: `dashboard.view`, `analytics.view`, `users.view`, `users.manage`, `sessions.view`, `payments.view`, `payments.refund`, `plans.manage`, `content.manage`, `media.manage`, `seo.manage`, `safety.view`, `roles.manage`, `staff.manage`, `audit.view`, `settings.manage`. The sidebar items and routes of later steps already reference these keys, so later steps add no new keys without updating the catalogue.

### Enforcement
- Middleware `admin` (existing alias) = signed-in staff, else redirect/401/403 as today. New middleware `admin.can:<permission>` on each route group; page routes return the "no access" page, API routes return 403 JSON.
- Sidebar renders only items whose permission the user holds.
- All role/staff writes are Form Request validated against the catalogue (unknown keys rejected).

### Pages (all under `/admin`, new layout `admin.layout`)
- Layout: fixed left sidebar (brand, grouped nav, signed-in staff name + role, logout), right content area with page title and breadcrumb; sidebar collapses to an off-canvas drawer below `lg`.
- `/admin` Dashboard: stat cards (users, sessions, revenue, safety flags with true total), 30-day charts for signups, sessions by type, revenue per day; recent payments and latest safety flags panels. Charts are server-computed and drawn as inline SVG/CSS bars (no library). Cards and panels hide when the viewer lacks the matching permission.
- `/admin/safety`, `/admin/users`, `/admin/sessions`, `/admin/payments`: the current tab data as proper paginated, searchable tables (read-only in Step 1). Existing `/api/admin/*` endpoints keep working and gain permission checks.
- `/admin/roles`: list, create, edit (permission checkbox matrix grouped by module), delete (blocked when assigned or system).
- `/admin/staff`: list staff (allow-list members shown as locked Super Admins), assign/change/remove a role by user email search.
- `/admin/audit`: filterable log (actor, action, date).
- Audit entries written in Step 1 for: role created/updated/deleted, staff role assigned/changed/removed, and admin login. Later steps log their own actions through the same `AuditLog::record()` helper.

### Dashboard analytics definitions
- Revenue = sum of `payments.status='paid'` (paise, shown as ₹); refunds are deducted once Step 2 sets `refunded`.
- Signups/day, sessions/day, paid revenue/day over the last 30 days, zero-filled. Sessions by type = count per `session_type`. Flags card shows total, not the displayed 20.

### Testing
Feature tests: staff without a permission gets 403/redirect; Super Admin by allow-list; last-Super-Admin and self-role guards; unknown permission key rejected; role in use cannot be deleted; sidebar hides unpermitted items; audit row written for role/staff changes; dashboard renders with empty and populated data. Unit tests for `hasPermission`.

## Left to the builder (my calls, correctable)
- Exact visual design of the sidebar/charts within the existing palette; table pagination size (25).
- Whether the role editor uses Alpine for "select all in group" (yes, plain Alpine).
- Inline SVG chart style.
- Seeded default permission sets for Finance/Support/Content Editor/SEO Manager (reasonable defaults, editable afterwards).
