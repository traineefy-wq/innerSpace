# Admin Console — Step 3 (plans and subscription plans) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans (native). Not a git repo: no commit steps; each task ends with a full `php artisan test`. Run PHP via PowerShell.

**Goal:** DB-backed one-time plans and display-only subscription plans, editable from `/admin/plans` and `/admin/subscription-plans`; price changes never break in-flight checkouts.

**Spec:** `docs/superpowers/specs/2026-12-11-admin-console-design.md` (Step 3) + design approved in chat 2026-12-12.

## Global Constraints
- Money = integer paise. `App\Support\Plans` stays the single read API for one-time plans; callers don't query the table directly.
- Missing/empty `plans` table → config fallback (`config('innerspace.plans')`); app must never 500 on this.
- `plans.manage` guards every route here. Every change is audited (`AdminAuditLog::record`) with old/new price when it changes.
- Subscription plans stay display-only (button copy unchanged). No therapy/diagnosis wording.
- Plan rules: key `^[a-z][a-z0-9_]{2,39}$` immutable after create; price ≥ 100 paise (₹1); exactly one of `message_limit` / `voice_turn_limit` > 0; at most one popular plan; the last active plan cannot be archived.
- Price changes affect new purchases only: sessions keep their `price` snapshot; `create-order` and `verify` use the session's snapshot when a session is given.

## Review Focus
1. Price edited between session creation and payment verify → real payment still verifies (Task 2).
2. Archived plan: hidden from pricing and rejected for new sessions, still named correctly in admin lists and old sessions (Tasks 1, 3).
3. Both limits > 0, both 0, price < ₹1, duplicate key, bad key characters → rejected (Task 3).
4. Archiving the last active plan, or the popular plan (popular flag must clear) (Task 3).
5. Empty `plans` table → config fallback renders pricing/landing/terms (Task 1).
6. Feature lines containing HTML on subscription cards → escaped (Task 4).

---

### Task 1: Plan catalog, table, Plans delegation
**Files:** Create `database/migrations/2026_12_14_000001_create_plans_table.php` (also seeds from config), `app/Models/Plan.php`, `app/Services/PlanCatalog.php`; Modify `app/Support/Plans.php`, `app/Providers/AppServiceProvider.php` (singleton), `app/Http/Controllers/PageController.php` (popular via Plans), `resources/views/welcome.blade.php`, 4 admin views using `config("innerspace.plans…name")`; migration `2026_12_14_000002_change_session_type_to_string.php`; Test `tests/Feature/PlanCatalogTest.php`.
**Interfaces:**
- `plans` table: id, `key` string(40) unique, `name`, `price_paise` unsignedInteger, `message_limit`, `voice_turn_limit` unsignedInteger, `is_active` bool default true, `is_popular` bool default false, `sort_order` unsignedInteger default 0, timestamps. Seeded from `config('innerspace.plans')` in config order; `is_popular` from `config('innerspace.popular_plan')`.
- `PlanCatalog` (singleton): `active(): array<string, array{name, price_paise, message_limit, voice_turn_limit}>` sorted by `sort_order,id`; `everything(): array` (incl. archived, plus `is_active`, `is_popular`, `sort_order`); `popularKey(): ?string` (active popular, else null); `flush(): void`. Falls back to config when the table is missing or has zero rows (fallback plans all active; popular from config).
- `Plans`: `all()` = active; `keys()` = active keys; `find()`/`pricePaise()` = active only; new `findAny(string): ?array`, `name(string $key): string` (any plan, else the key), `allKeys(): array` (incl. archived), `popularKey(): ?string`; `limitLabel`/`formatRupees` unchanged.
- `session_type` column becomes `string(40)` (no enum).
- [ ] Tests first (RED): seeded table equals config; sort order respected; archived plan absent from `Plans::all()/keys()/find()` but present in `findAny()`/`name()`/`allKeys()`; empty table → config; popular only when active; session creation with archived key → 422; pricing page lists active plans only and badges the popular one.
- [ ] Implement, run `--filter=PlanCatalogTest`, full suite.

### Task 2: Checkout price integrity
**Files:** Modify `app/Http/Controllers/PaymentController.php`, `app/Http/Requests/PaymentOrderRequest.php`, `PaymentVerifyRequest.php` (validate with `Plans::allKeys()`); Test `tests/Feature/PlanPriceChangeTest.php`.
**Interfaces:** `createOrder`: amount = `$session->price` when a session is given, else `Plans::pricePaise($key)` (null → `AppException(422, 'This plan is not available.', 'PLAN_UNAVAILABLE')`). `verify`: expected = `$session->price` when the session resolves, else `Plans::pricePaise($planKey)`; mismatch behaviour/messages unchanged.
- [ ] Tests: price raised after session + order creation → verify still 200 paid; archived plan with existing session → create-order works; archived plan without session → 422 `PLAN_UNAVAILABLE`; wrong stored amount vs session price still 400.
- [ ] Implement, full suite.

### Task 3: Admin one-time plans
**Files:** Create `app/Http/Controllers/Admin/PlanController.php`, `app/Http/Requests/Admin/PlanRequest.php`, `resources/views/admin/plans/{index,form}.blade.php`; Modify `routes/web.php`, `config/admin.php` (nav group "Catalog": Plans `/admin/plans` icon `layers`, Subscriptions `/admin/subscription-plans` icon `tags`, both `plans.manage`), `components/icon.blade.php`; Test `tests/Feature/AdminPlansTest.php`.
**Interfaces:** routes under `admin` + `admin.can:plans.manage`: `GET /admin/plans`, `GET /admin/plans/create`, `POST /admin/plans`, `GET /admin/plans/{plan}/edit`, `PUT /admin/plans/{plan}`, `POST /admin/plans/{plan}/archive`, `POST /admin/plans/{plan}/restore` (route param = `Plan` model by id). Form fields: `key` (create only), `name` ≤60, `price_rupees` (`^\d+(\.\d{1,2})?$`, ≥ 1.00), `kind` text|voice, `limit` int 1–500, `sort_order` int 0–9999, `is_popular` checkbox. Saving popular unsets all others in a transaction; archiving clears the plan's popular flag; last-active guard → error "At least one plan must stay active." Audit: `plan.created|updated|archived|restored` (updated meta lists changed fields with old/new). `PlanCatalog::flush()` after every write.
- [ ] Tests per Review Focus 2–4, audit rows incl. old/new price, permission 403, escaped names, kind switch sets the right limit column and zeroes the other.
- [ ] Implement, full suite.

### Task 4: Subscription plans (display-only)
**Files:** Create `database/migrations/2026_12_14_000003_create_subscription_plans_table.php` (seeds from config; "₹499" → 49900 etc.), `app/Models/SubscriptionPlan.php`, `app/Http/Controllers/Admin/SubscriptionPlanController.php`, `app/Http/Requests/Admin/SubscriptionPlanRequest.php`, `resources/views/admin/subscription-plans/{index,form}.blade.php`; Modify `app/Http/Controllers/PageController.php` (pricing uses catalog; falls back to config), `app/Services/PlanCatalog.php` (`subscriptions(): array` active, sorted, each `{name, price (formatted ₹), popular, features}`), `routes/web.php`; Test `tests/Feature/AdminSubscriptionPlansTest.php`.
**Interfaces:** table: id, `name`, `price_paise`, `features` json (list of strings), `is_recommended`, `is_active`, `sort_order`, timestamps. Routes: resource `/admin/subscription-plans` (index, create, store, edit, update, destroy) under `plans.manage`. Fields: `name` ≤60, `price_rupees` ≥ 1, `features` textarea one per line (1–8 lines, each ≤100 chars), `is_recommended`, `is_active`, `sort_order`. Single recommended enforced like popular. Delete allowed (no history). Audit `subscription_plan.created|updated|deleted`.
- [ ] Tests: pricing page shows active subscription cards from DB in order with "Recommended"; empty table → config cards; create/update/delete + audit; feature line `<script>` escaped on the pricing page; validation (0 features, 9 features, long line).
- [ ] Implement, full suite.

### Task 5: Wrap-up
- [ ] Update CLAUDE.md §5 note (plans now DB-backed, config = seed/fallback), README admin section; `vendor\bin\pint`; full suite; `npm run build`; `php artisan migrate` on dev DB; headless-Chrome check of `/admin/plans`, plan form and `/pricing`; self-review; report rulings.
