# Admin Console — Step 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the single read-only `/admin` page with an admin shell (left sidebar, right content) that has roles and permissions, staff management, an audit log, a dashboard with analytics, and the existing four lists as searchable paginated pages.

**Architecture:** Permission catalogue in `config/admin.php`; roles are rows in `admin_roles` holding a JSON permission list; `users.role_id` assigns one role. `ADMIN_EMAILS` members are always Super Admin. Route groups use the existing `admin` middleware plus a new `admin.can:<permission>` middleware. A standalone `x-admin-layout` Blade component builds the shell. Controllers stay thin; guard rules live in `App\Services\StaffRoles`, charts data in `App\Services\AdminAnalytics`.

**Tech Stack:** Laravel 12, PHP 8.2+ (run artisan/phpunit via the **PowerShell** tool, Herd PHP 8.5 — not Bash), MySQL (tests: sqlite in-memory), Blade + Bootstrap + Alpine, no new packages.

**Spec:** `docs/superpowers/specs/2026-12-11-admin-console-design.md`

> **Not a git repository** — there are no commit steps. Each task ends with a "Checkpoint" test run instead.

## Global Constraints

- Money stays integer paise; display with `App\Support\Plans::formatRupees(int $paise)`.
- Error contract on `/api/*`: `{ "error": "<message>", "code": "<CODE>" }`. Not signed in: 401 `AUTH_REQUIRED`. Signed in, not staff: 403 `ADMIN_REQUIRED`. Staff lacking one permission: 403 `PERMISSION_DENIED`.
- Existing `/api/admin/{stats,users,sessions,payments,safety-flags}` responses keep their exact shape (limit 100); `GET /api/admin/stats` still returns exactly `{users, sessions, revenue, flags}`.
- `ADMIN_EMAILS` members (lowercased compare) are always Super Admin and cannot be assigned a role or demoted.
- The Super Admin role (slug `super-admin`) cannot be edited or deleted; the last Super Admin cannot be removed; nobody can change their own role.
- Escape all user content with Blade `{{ }}`. Admin pages send `noindex`. Page size 25.
- Product-framing rule: no therapy/diagnosis wording in any new copy.
- No new Composer/NPM dependencies. Charts are server-rendered inline SVG/CSS.
- PHP files must be written with the Write/Edit tools or heredocs (no BOM).

## Review Focus

1. A role holding a permission key that was later removed from the catalogue → unknown key ignored, never a 500 (Task 1).
2. Admin whose `ADMIN_EMAILS` entry differs in case from their account email → still Super Admin (Task 1).
3. Dashboard on a nearly empty database (all-zero series, no payments, no flags) → renders, no divide-by-zero (Task 5).
4. Search text containing `%` or `_` → matches those characters literally, not "everything" (Task 6).
5. Role name containing `<script>` → shown escaped in roles, staff and audit pages (Tasks 7–9).
6. Assigning a role to an email that has no account, or an allow-list email → friendly validation error, not an exception (Task 8).

## File Structure

| File | Responsibility |
|---|---|
| `config/admin.php` | Permission catalogue (groups, keys, labels) + sidebar items |
| `database/migrations/2026_12_12_000001_create_admin_roles_table.php` | `admin_roles`, `users.role_id`, runs `RoleSeeder` |
| `database/migrations/2026_12_12_000002_create_admin_audit_logs_table.php` | `admin_audit_logs` |
| `database/seeders/RoleSeeder.php` | Five system roles, `firstOrCreate` (never overwrites edits) |
| `app/Models/AdminRole.php`, `app/Models/AdminAuditLog.php` | Models |
| `app/Support/AdminNav.php` | Sidebar items visible to a user; first permitted URL |
| `app/Services/StaffRoles.php` | Assign/remove role with guard rules |
| `app/Services/AdminAnalytics.php` | Dashboard series |
| `app/Http/Middleware/EnsureAdminPermission.php` | `admin.can:<key>` |
| `app/Http/Controllers/Admin/{DashboardController,RecordsController,RoleController,StaffController,AuditController}.php` | Pages |
| `app/Http/Requests/Admin/{RoleRequest,StaffRequest}.php` | Validation |
| `resources/views/components/admin-layout.blade.php`, `components/admin/bar-chart.blade.php` | Shell + chart |
| `resources/views/admin/**` | Pages |
| `public/css/admin.css` | Shell styles |

---

### Task 1: Permission catalogue, roles table, User permission methods

**Files:**
- Create: `config/admin.php`, `database/migrations/2026_12_12_000001_create_admin_roles_table.php`, `database/seeders/RoleSeeder.php`, `app/Models/AdminRole.php`
- Modify: `app/Models/User.php`, `database/seeders/DatabaseSeeder.php`
- Test: `tests/Unit/AdminPermissionsTest.php` (uses `RefreshDatabase`; extend `Tests\TestCase`)

**Interfaces:**
- Produces:
  - `config('admin.permissions')`: array of groups `['Group label' => ['key' => 'Label', ...]]` containing exactly: `dashboard.view`, `analytics.view`, `users.view`, `users.manage`, `sessions.view`, `payments.view`, `payments.refund`, `plans.manage`, `content.manage`, `media.manage`, `seo.manage`, `safety.view`, `roles.manage`, `staff.manage`, `audit.view`, `settings.manage`.
  - `AdminRole` model: fillable `name, slug, description, permissions, is_system`; casts `permissions => array`, `is_system => bool`; `const SUPER_SLUG = 'super-admin'`; `isSuper(): bool`; `static allKeys(): array` (flat list of catalogue keys); `users(): HasMany`.
  - `User`: `role(): BelongsTo`; `isAllowListed(): bool`; `isSuperAdmin(): bool` (allow-listed or role is super); `isAdmin(): bool` (allow-listed or `role_id !== null`); `hasPermission(string $key): bool`; `permissions(): array` (all keys for super admin; otherwise the role's keys filtered to the catalogue).
  - Fillable on `User` gains `role_id`.

- [ ] **Step 1: Write failing tests** in `AdminPermissionsTest`:
  - `test_allow_listed_email_is_super_admin_case_insensitively`: `config(['innerspace.admin_emails'=>['boss@example.com']])`, user email `Boss@Example.com` → `isAdmin()`, `isSuperAdmin()`, `hasPermission('roles.manage')` all true.
  - `test_role_user_only_has_listed_permissions`: role with `['users.view']` → `hasPermission('users.view')` true, `hasPermission('payments.refund')` false, `isAdmin()` true, `isSuperAdmin()` false.
  - `test_unknown_keys_in_role_are_ignored`: role permissions `['users.view','ghost.key']` → `permissions()` equals `['users.view']`; `hasPermission('ghost.key')` false.
  - `test_super_admin_role_has_every_catalogue_key`: user with role slug `super-admin` → `permissions()` equals `AdminRole::allKeys()`.
  - `test_plain_user_is_not_admin`: no role, not listed → `isAdmin()` false, `permissions()` equals `[]`.
  - `test_default_roles_are_seeded`: slugs `super-admin, finance, support, content-editor, seo-manager` exist (migration seeds them); all `is_system`.
- [ ] **Step 2: Run** `php artisan test --filter=AdminPermissionsTest` (PowerShell). Expected: FAIL (class/columns missing).
- [ ] **Step 3: Implement** `config/admin.php` with the catalogue under `'permissions'`. Migration: create `admin_roles` (`id`, `name` unique, `slug` unique, `description` nullable, `permissions` json, `is_system` bool default false, timestamps); add nullable indexed `users.role_id` (plain unsignedBigInteger, **no FK cascade**; deleting an assigned role is blocked in the controller); `up()` ends by calling `(new \Database\Seeders\RoleSeeder)->run()`. `RoleSeeder` uses `firstOrCreate(['slug'=>…], [...])` with: Super Admin = all keys; Finance = `dashboard.view, analytics.view, users.view, sessions.view, payments.view, payments.refund`; Support = `dashboard.view, users.view, users.manage, sessions.view, payments.view, safety.view`; Content Editor = `dashboard.view, content.manage, media.manage`; SEO Manager = `dashboard.view, analytics.view, seo.manage`. All `is_system = true`. Add `RoleSeeder` to `DatabaseSeeder` before `AdminSeeder`. Implement `AdminRole` and the `User` methods above.
- [ ] **Step 4: Run** `php artisan migrate` is not needed for tests; run `php artisan test --filter=AdminPermissionsTest`. Expected: PASS.
- [ ] **Step 5: Checkpoint** — run `php artisan test`; existing suite must still pass (AdminTest still green because `isAdmin()` behaviour for allow-list is unchanged).

---

### Task 2: Audit log model and recorder

**Files:**
- Create: `database/migrations/2026_12_12_000002_create_admin_audit_logs_table.php`, `app/Models/AdminAuditLog.php`
- Test: `tests/Unit/AdminAuditLogTest.php`

**Interfaces:**
- Consumes: `User`.
- Produces: `AdminAuditLog` (`UPDATED_AT = null`; fillable `user_id, action, subject_type, subject_id, summary, meta, ip_address`; cast `meta => array`; `actor(): BelongsTo` to `User`). `static AdminAuditLog::record(string $action, string $summary, ?\Illuminate\Database\Eloquent\Model $subject = null, array $meta = []): AdminAuditLog` — actor is `auth()->id()`, IP is `request()->ip()`, `subject_type` is the class basename, `subject_id` the key as string.

- [ ] **Step 1: Write failing tests**: `test_record_stores_actor_ip_and_subject` (act as a user, record `role.created` with an `AdminRole` subject → row has `user_id`, `action`, `subject_type='AdminRole'`, `subject_id` string); `test_record_works_without_a_signed_in_user` (actor null); `test_meta_round_trips_as_array`.
- [ ] **Step 2: Run** `php artisan test --filter=AdminAuditLogTest`. Expected: FAIL.
- [ ] **Step 3: Implement** migration (`id`, nullable `user_id` with `nullOnDelete` FK, `action` string(60) indexed, nullable `subject_type`/`subject_id` strings, `summary` string(255), `meta` json null, `ip_address` string(45) null, `created_at`; index on `created_at`) and the model with `record()`.
- [ ] **Step 4: Run** the filter again. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 3: Permission middleware and API enforcement

**Files:**
- Create: `app/Http/Middleware/EnsureAdminPermission.php`
- Modify: `bootstrap/app.php` (alias `'admin.can' => EnsureAdminPermission::class`), `routes/web.php` (API admin group), `app/Http/Controllers/PageController.php` (remove `admin()` later in Task 5; leave now), `resources/views/admin/denied.blade.php` (unchanged copy)
- Test: `tests/Feature/AdminPermissionMiddlewareTest.php`

**Interfaces:**
- Consumes: `User::hasPermission`.
- Produces: middleware alias `admin.can:<permission>`, always used **after** `admin`. Non-API denial → `response()->view('admin.denied', [], 403)`. API denial → `AppException(403, 'You do not have permission to do that.', 'PERMISSION_DENIED')`.

- [ ] **Step 1: Write failing tests**: role `['users.view']` user → `GET /api/admin/users` 200, `GET /api/admin/payments` 403 with `code=PERMISSION_DENIED`, `GET /api/admin/stats` 403; allow-listed admin → all five endpoints 200; non-staff → 403 `ADMIN_REQUIRED` (unchanged); guest → 401.
- [ ] **Step 2: Run** `php artisan test --filter=AdminPermissionMiddlewareTest`. Expected: FAIL (role user gets 200 on payments).
- [ ] **Step 3: Implement** the middleware and change the API group to `Route::middleware('admin')->prefix('admin')->group(...)` with per-route `->middleware('admin.can:<key>')`: stats → `dashboard.view`, users → `users.view`, sessions → `sessions.view`, payments → `payments.view`, safety-flags → `safety.view`.
- [ ] **Step 4: Run** the filter. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test` (existing `AdminTest` API tests must pass unchanged).

---

### Task 4: Admin shell layout, sidebar and nav helper

**Files:**
- Create: `app/Support/AdminNav.php`, `resources/views/components/admin-layout.blade.php`, `public/css/admin.css`
- Modify: `config/admin.php` (add `'nav'` items), `resources/views/components/icon.blade.php` (add any missing icon names used: `users`, `credit-card`, `layers`, `image`, `search`, `key`, `scroll-text`, `layout-dashboard`, `chart-line`, using Font Awesome 6 classes already bundled)
- Test: `tests/Feature/AdminShellTest.php`

**Interfaces:**
- Produces:
  - `config('admin.nav')`: ordered list of `['label'=>string, 'path'=>string, 'icon'=>string, 'permission'=>string, 'group'=>string]` for: Dashboard `/admin` (`dashboard.view`), Safety queue `/admin/safety` (`safety.view`), Users `/admin/users` (`users.view`), Sessions `/admin/sessions` (`sessions.view`), Payments `/admin/payments` (`payments.view`), Roles `/admin/roles` (`roles.manage`), Staff `/admin/staff` (`staff.manage`), Audit log `/admin/audit` (`audit.view`). Groups: Overview, Records, Access.
  - `AdminNav::items(User $user): array` (the items whose permission the user holds, grouped by `group` as `['Group' => [items]]`); `AdminNav::home(User $user): ?string` (first permitted path or null).
  - `<x-admin-layout title="…" active="/admin/users">slot</x-admin-layout>`: standalone HTML page (not `x-layout`; no site header/footer): `noindex` meta, csrf meta, Bootstrap + Font Awesome + `css/innerspace.css` + `css/admin.css`, `@vite('resources/js/app.js')`, left sidebar (brand, grouped links with `aria-current="page"` on the active one, signed-in name + role name, Logout POST form), right content area with title bar. Below `lg` the sidebar is an off-canvas drawer opened by a menu button (Alpine `x-data="{open:false}"`).

- [ ] **Step 1: Write failing tests** in `AdminShellTest` using a temporary route-free approach: add Task-5 route later; for now test `AdminNav` as unit-style feature test: role `['users.view','audit.view']` → `AdminNav::items()` contains only Users and Audit log groups; `home()` returns `/admin/users`; super admin gets all 8; user with a role of `[]` → `home()` null.
- [ ] **Step 2: Run** `php artisan test --filter=AdminShellTest`. Expected: FAIL.
- [ ] **Step 3: Implement** `AdminNav`, the `nav` config, the layout component and `admin.css` (grid: sticky 260px sidebar + fluid content; use the existing CSS variables `--primary-color`, `--secondary-color`, `--accent-color`, `--divider-color`; table, stat-card and badge classes prefixed `adm-`).
- [ ] **Step 4: Run** the filter. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 5: Dashboard and analytics

**Files:**
- Create: `app/Services/AdminAnalytics.php`, `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php` (replace the old file), `resources/views/components/admin/bar-chart.blade.php`
- Modify: `routes/web.php` (`GET /admin` → `DashboardController`, middleware `admin` + `admin.can:dashboard.view`), `app/Http/Controllers/PageController.php` (delete `admin()` and unused imports), `app/Http/Controllers/Admin/AdminApiController.php` (keep `totals()`), `resources/js/admin.js`, `resources/js/app.js` (remove the old `adminPanel`)
- Test: `tests/Feature/AdminDashboardTest.php`; update `tests/Feature/AdminTest.php`

**Interfaces:**
- Consumes: `AdminApiController::totals(): array`, `AdminNav::home`, `x-admin-layout`.
- Produces: `AdminAnalytics` with `signupsPerDay(int $days = 30): array`, `sessionsPerDay(int $days = 30): array`, `revenuePerDay(int $days = 30): array` — each a zero-filled list of `['date' => 'Y-m-d', 'value' => int]`, oldest first, last entry = today (revenue in paise, `paid` only); `sessionsByType(): array<string,int>` containing all four plan keys (zero when none). `<x-admin.bar-chart :series="…" :label="…" :money="false" />` draws bars scaled to `max(1, max value)`.
- Dashboard shows: stat cards (users, sessions, revenue, safety flags total), three 30-day charts, "Sessions by type" list, recent 5 payments, latest 5 safety flags. Cards/panels needing a permission the viewer lacks are not rendered. If a staff user has no `dashboard.view`, `GET /admin` redirects to `AdminNav::home($user)`; if that is null → 403 denied view.

- [ ] **Step 1: Write failing tests** (`AdminDashboardTest`): `test_series_are_zero_filled_and_ordered` (30 entries, last is today, a payment made today with status paid shows in last revenue entry, `created` payment excluded); `test_sessions_by_type_has_all_four_keys`; `test_dashboard_renders_on_empty_database` (admin only, assertOk, assertSee 'Total users'); `test_dashboard_hides_revenue_without_payments_permission` (role `['dashboard.view']` → does not see 'Revenue'); `test_staff_without_dashboard_permission_is_redirected_to_first_section` (role `['users.view']` → redirect `/admin/users`). Update `AdminTest::test_admin_page_shows_safety_queue` to request `/admin/safety` (route arrives in Task 6 — mark that single test to be updated in Task 6, leave it failing until then is not allowed: temporarily skip it with `markTestSkipped` and un-skip in Task 6).
- [ ] **Step 2: Run** `php artisan test --filter=AdminDashboardTest`. Expected: FAIL.
- [ ] **Step 3: Implement** analytics queries with `selectRaw('DATE(created_at) as d, COUNT(*) as c')` grouped by `d` (works on sqlite and MySQL), merged into the zero-filled date range; controller + views. Remove the old Alpine `adminPanel` registration.
- [ ] **Step 4: Run** the filter, then `npm run build` once to confirm the JS bundle still builds. Expected: PASS / build OK.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 6: Records pages (safety, users, sessions, payments)

**Files:**
- Create: `app/Http/Controllers/Admin/RecordsController.php`, `resources/views/admin/records/{safety,users,sessions,payments}.blade.php`, `resources/views/admin/partials/search-bar.blade.php`
- Modify: `routes/web.php`, `tests/Feature/AdminTest.php` (un-skip and point at `/admin/safety`)
- Test: `tests/Feature/AdminRecordsTest.php`

**Interfaces:**
- Consumes: `x-admin-layout`, `Plans::formatRupees`.
- Produces: routes (all `admin` + `admin.can:<key>`): `GET /admin/safety` (`safety.view`, name `admin.safety`), `/admin/users` (`users.view`), `/admin/sessions` (`sessions.view`), `/admin/payments` (`payments.view`). `RecordsController` methods `safety`, `users`, `sessions`, `payments`, each `(Request $request): View`; private `escapeLike(string $q): string` escaping `\`, `%`, `_`; all paginate 25 with `withQueryString()`. Query params: `q` (users: name/email; sessions: user email or id; payments: order id, payment id or user email; safety: trigger text or risk type), `status` (sessions, payments), `risk` (safety: low|medium|high). Safety rows show `risk_level · risk_type`, user, session id, timestamp, `action_taken` defaulting to "Safety response shown", `trigger_text` defaulting to "No trigger text captured". Users list never exposes `password`/`remember_token`.

- [ ] **Step 1: Write failing tests** (`AdminRecordsTest`): safety page shows trigger text and the default action text; users search `q=ann` returns only matching users; `q=%` returns only the user whose name contains a literal `%` (escape test); payments `status=paid` filter; page 2 of 26 users shows 1 row, page 99 shows empty state without error; role `['users.view']` gets 200 on `/admin/users` and 403 view on `/admin/payments`; a user named `<script>x</script>` appears escaped.
- [ ] **Step 2: Run** `php artisan test --filter=AdminRecordsTest`. Expected: FAIL.
- [ ] **Step 3: Implement** controller and views (tables using `adm-table`, an empty-state row, pagination links via `{{ $rows->links() }}` with Bootstrap 5 pagination: call `Paginator::useBootstrapFive()` in `AppServiceProvider::boot`).
- [ ] **Step 4: Run** `php artisan test --filter=Admin`. Expected: PASS including the un-skipped `AdminTest`.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 7: Roles management

**Files:**
- Create: `app/Http/Controllers/Admin/RoleController.php`, `app/Http/Requests/Admin/RoleRequest.php`, `resources/views/admin/roles/{index,form}.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminRolesTest.php`

**Interfaces:**
- Consumes: `AdminRole`, `AdminAuditLog::record`, catalogue.
- Produces: resource routes `/admin/roles` (index, create, store, edit, update, destroy; names `admin.roles.*`) under `admin` + `admin.can:roles.manage`. `RoleRequest` rules: `name` required string max 60, unique on `admin_roles.name` ignoring the edited role; `description` nullable max 255; `permissions` required array min 1, each value `Rule::in(AdminRole::allKeys())`. Slug = `Str::slug(name)` made unique by suffixing `-2`, `-3`… Editing or deleting the `super-admin` role → 403 view; deleting any `is_system` role → redirect back with error "System roles cannot be deleted."; deleting a role with assigned users → error "This role is assigned to N staff member(s)." Audit actions: `role.created`, `role.updated`, `role.deleted` (meta: old/new permission lists on update).

- [ ] **Step 1: Write failing tests** (`AdminRolesTest`): create role stores slug and audit row; duplicate name rejected; unknown permission key rejected (422/redirect with error); empty permissions rejected; update changes permissions and writes `role.updated` audit with meta; super-admin edit/delete blocked; system role delete blocked; custom role assigned to a user cannot be deleted; unassigned custom role deletes and audits; user with `['users.view']` cannot open `/admin/roles` (403); role name `<script>` renders escaped on index.
- [ ] **Step 2: Run** `php artisan test --filter=AdminRolesTest`. Expected: FAIL.
- [ ] **Step 3: Implement** controller/request/views. Form: permission checkbox matrix grouped by catalogue group with a per-group "select all" toggle (Alpine); super-admin row shows "All permissions (locked)".
- [ ] **Step 4: Run** the filter. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 8: Staff management

**Files:**
- Create: `app/Services/StaffRoles.php`, `app/Http/Controllers/Admin/StaffController.php`, `app/Http/Requests/Admin/StaffRequest.php`, `resources/views/admin/staff/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminStaffTest.php`

**Interfaces:**
- Consumes: `AdminRole`, `AdminAuditLog::record`, `User`.
- Produces:
  - `StaffRoles::assign(User $actor, User $target, AdminRole $role): void`, `StaffRoles::remove(User $actor, User $target): void`, `StaffRoles::superAdminCount(): int` (distinct users that are allow-listed or hold the super-admin role). All throw `Illuminate\Validation\ValidationException::withMessages(['email' => '<message>'])` on rule violation: target is allow-listed ("This account is a permanent Super Admin."), actor equals target ("You cannot change your own role."), removing/demoting the last Super Admin ("At least one Super Admin must remain.").
  - Routes under `admin` + `admin.can:staff.manage`: `GET /admin/staff` (list: allow-listed users as locked Super Admin rows + users with `role_id`), `POST /admin/staff` (`email`, `role_id`; user must already exist → error "No account found for that email."), `PATCH /admin/staff/{user}` (`role_id`), `DELETE /admin/staff/{user}`. Audit actions: `staff.assigned`, `staff.changed`, `staff.removed`.

- [ ] **Step 1: Write failing tests** (`AdminStaffTest`): assign role by email makes the target `isAdmin()` and writes audit; assigning to unknown email shows validation error; assigning to an allow-listed email rejected; changing own role rejected; demoting the only super-admin-role holder when no allow-listed user exists in the DB rejected, but allowed when an allow-listed admin account exists; remove clears `role_id` and the user is no longer admin; role name `<script>` escaped in the staff list; actor without `staff.manage` gets 403 view.
- [ ] **Step 2: Run** `php artisan test --filter=AdminStaffTest`. Expected: FAIL.
- [ ] **Step 3: Implement** service, controller, request (`email` required email, `role_id` required `exists:admin_roles,id`), view.
- [ ] **Step 4: Run** the filter. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 9: Audit log page and login audit

**Files:**
- Create: `app/Http/Controllers/Admin/AuditController.php`, `resources/views/admin/audit/index.blade.php`
- Modify: `routes/web.php`, `app/Http/Controllers/Auth/AuthController.php` (after successful login)
- Test: `tests/Feature/AdminAuditTest.php`

**Interfaces:**
- Consumes: `AdminAuditLog`.
- Produces: `GET /admin/audit` (`audit.view`, name `admin.audit`), `index(Request): View`, paginated 25, newest first, filters `action` (exact), `actor` (actor email contains, LIKE-escaped), `from`/`to` (dates, inclusive). Successful web login by a user with `isAdmin()` records `admin.login` ("Signed in to the admin console") — non-staff logins record nothing.

- [ ] **Step 1: Write failing tests**: staff login creates one `admin.login` row, a normal user login creates none; `action` filter narrows; `actor` filter matches email; date range filter inclusive; user without `audit.view` gets 403 view; summary containing `<script>` escaped.
- [ ] **Step 2: Run** `php artisan test --filter=AdminAuditTest`. Expected: FAIL.
- [ ] **Step 3: Implement** controller, view (action select populated from distinct existing actions) and the login hook.
- [ ] **Step 4: Run** the filter. Expected: PASS.
- [ ] **Step 5: Checkpoint** — `php artisan test`.

---

### Task 10: Hardening and wrap-up

**Files:**
- Modify: `resources/views/components/site-header.blade.php` (admin link goes to `AdminNav::home` or `/admin`), `README.md` (admin section: roles, `php artisan db:seed --class=RoleSeeder`, permission catalogue), `CLAUDE.md` (§1 note: admin = allow-list **or** assigned role; Step-3 plan-in-DB deviation noted as pending)
- Test: `tests/Feature/AdminSmokeTest.php`

**Interfaces:**
- Consumes: everything above.

- [ ] **Step 1: Write failing test** `test_every_admin_route_requires_staff`: loop all `admin*` GET routes (from the router collection whose URI starts with `admin`, excluding `admin-access-denied`) → guest redirected to login, plain user redirected to `/admin-access-denied`, allow-listed admin gets 200.
- [ ] **Step 2: Run** `php artisan test --filter=AdminSmokeTest`. Expected: FAIL until the header/README edits and any missed middleware are in place.
- [ ] **Step 3: Implement** any middleware gaps found, plus the header link, README and CLAUDE.md edits.
- [ ] **Step 4: Run** `./vendor/bin/pint` (PowerShell: `vendor\bin\pint`), then `php artisan test`, then `npm run build`. Expected: pint clean, all tests pass, build OK.
- [ ] **Step 5: Manual check** (state plainly in the final report what was and wasn't verified): start the dev server per the PHP-environment memory, sign in as the allow-listed admin, open each sidebar item, create a role, assign it to a second account, sign in as that account and confirm only permitted sidebar items appear and a forbidden URL shows the denied page.
