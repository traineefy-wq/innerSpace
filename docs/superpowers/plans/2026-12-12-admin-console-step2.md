# Admin Console — Step 2 (users, payments, refunds) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans (native, as chosen for Step 1). Not a git repo: no commit steps; each task ends with a full `php artisan test` checkpoint. Run PHP via the PowerShell tool.

**Goal:** Payment detail + partial/full refunds (real Razorpay in live mode), user detail with edit / suspend / restore / delete, refund webhooks, audit entries.

**Spec:** `docs/superpowers/specs/2026-12-11-admin-console-design.md` (roadmap Step 2) + the design approved in chat on 2026-12-12 (summarised below).

## Global Constraints
- Money = integer paise; `Plans::formatRupees`. Error JSON contract unchanged. Escape all output.
- Refund needs `payments.refund`; viewing needs `payments.view`; user edit/suspend/delete need `users.manage`; viewing user needs `users.view`.
- Bypass mode (no Razorpay keys) never calls Razorpay; refund is recorded with `mode=bypass` and labelled "Test refund".
- Staff accounts (allow-listed or with a role) and the acting user cannot be suspended or deleted.
- Every refund / suspend / restore / edit / delete writes `AdminAuditLog::record`.
- No therapy/diagnosis wording; no new Composer/NPM packages.

## Approved design decisions
- Partial + full refunds via new `payment_refunds` table; `payments.status` becomes `refunded` only when nothing refundable remains. Failed refunds don't count.
- Delete user: type the email to confirm; **blocked when the user has `paid` or `refunded` payments** (payments cascade on user delete, so financial records would vanish) — suspend instead. (Ruling, surfaced to owner.)
- Suspended users are signed out everywhere (web + API 403 `ACCOUNT_SUSPENDED`) and cannot log in.
- Dashboard revenue total = paid payments minus pending/processed refunds on them (net).

## Review Focus
1. Two refund submits racing / refund > remaining → second one rejected, never over-refunds (Task 1).
2. Razorpay API throws → friendly error, no refund row, payment status unchanged (Task 1).
3. Refund on `created`/`failed` payment or live payment without `razorpay_payment_id` → rejected (Task 1).
4. Webhook `refund.failed` after a full refund → payment returns to `paid` (Task 3).
5. Suspended user mid-session (existing cookie) is logged out on next request and on API gets 403 (Task 4).
6. Deleting self/staff/user with paid payments rejected; wrong confirm email rejected (Task 5).

---

### Task 1: Refund model + service
**Files:** Create `database/migrations/2026_12_13_000001_create_payment_refunds_table.php`, `app/Models/PaymentRefund.php`, `app/Services/PaymentRefunds.php`; Modify `app/Models/Payment.php`, `app/Services/RazorpayService.php`, `app/Http/Controllers/Admin/AdminApiController.php` (net revenue); Test `tests/Feature/PaymentRefundServiceTest.php`.
**Interfaces:**
- `payment_refunds`: id, `payment_id` FK cascade, `refunded_by` nullable FK users nullOnDelete, `amount` unsignedInteger, `reason` string(255), `razorpay_refund_id` nullable unique string, `status` enum pending|processed|failed, `mode` string(10) (`live`|`bypass`|`external`), created_at.
- `Payment`: `refunds(): HasMany`; `refundedAmount(): int` (non-failed); `refundableAmount(): int` (`amount - refundedAmount()`, only meaningful when status in paid/refunded, else 0 for `created|pending|failed`).
- `RazorpayService::refundPayment(string $paymentId, int $amountPaise, array $notes = []): array{id: string, status: string}` (calls `Api->payment->fetch($id)->refund(['amount'=>..., 'notes'=>...])`).
- `PaymentRefunds::refund(User $actor, Payment $payment, int $amount, string $reason): PaymentRefund` — transaction + `lockForUpdate` on the payment; throws `ValidationException::withMessages(['amount' => ...])` for: status not `paid`; amount < 1 or > refundable; live mode without `razorpay_payment_id`; Razorpay exception ("Razorpay could not process this refund. Please try again later." — log only class name). Bypass → status `processed`, mode `bypass`. Live → status from Razorpay response (`processed`→processed else pending), mode `live`. After insert, set `payments.status='refunded'` if refundable now 0. Writes audit `payment.refunded` (meta: amount, reason, mode, refund id).
- `PaymentRefunds::syncStatus(Payment $payment): void` — sets `refunded` when refundable 0 and `paid` when > 0 (only toggles between those two).
- [ ] Tests first (RED): partial refund keeps `paid`; full (or sum of partials) → `refunded`; over-refund rejected; refund on `created` rejected; second refund after full rejected; live mode calls a mocked `RazorpayService::refundPayment` with the payment id and amount and stores refund id; mocked exception → no row, status unchanged, message shown; live w/o payment id rejected; bypass records `mode=bypass` without calling Razorpay; audit row written; `AdminApiController::totals()['revenue']` subtracts a partial refund.
- [ ] Implement; run `--filter=PaymentRefundServiceTest`; checkpoint full suite.

### Task 2: Payment detail page + refund action
**Files:** Create `app/Http/Controllers/Admin/PaymentController.php`, `app/Http/Requests/Admin/RefundRequest.php`, `resources/views/admin/payments/show.blade.php`; Modify `routes/web.php`, `resources/views/admin/records/payments.blade.php` (link rows); Test `tests/Feature/AdminPaymentDetailTest.php`.
**Interfaces:** `GET /admin/payments/{payment}` (`payments.view`, `admin.payments.show`); `POST /admin/payments/{payment}/refund` (`payments.refund`) with `amount_rupees` (numeric ≥ 0.01, max 2 decimals; converted to paise with `(int) round($v*100)`) and `reason` required ≤ 255; "Refund full remaining" submits the remaining amount. Page shows amount, status, user, session, Razorpay ids, refunds table, remaining refundable, and the form only when `payments.refund` and refundable > 0.
- [ ] Tests: page renders for `payments.view`; refund form hidden without `payments.refund` and POST → 403; POST creates refund + redirect with status message; invalid amount (0, text, 3 decimals, > remaining) → validation errors; unknown payment 404; refund list escapes reason (`<script>`).
- [ ] Implement; checkpoint.

### Task 3: Refund webhooks
**Files:** Modify `app/Http/Controllers/PaymentController.php` (`webhook`); Test `tests/Feature/RefundWebhookTest.php`.
**Interfaces:** events `refund.processed` / `refund.failed`, payload `payload.refund.entity` = `{id, payment_id, amount, status}`. Known refund id → update status; unknown refund id with known `razorpay_payment_id` → create `PaymentRefund` (mode `external`, reason "Refunded in Razorpay dashboard", `refunded_by` null, amount from payload). Then `PaymentRefunds::syncStatus`.
- [ ] Tests: pending→processed; processed full refund then `refund.failed` for it → payment back to `paid`; unknown refund creates external row and flips to `refunded` when full; bad signature → 400; unknown payment → 200 no-op.
- [ ] Implement; checkpoint.

### Task 4: Suspension enforcement
**Files:** Create `database/migrations/2026_12_13_000002_add_suspended_at_to_users.php`, `app/Http/Middleware/EnsureNotSuspended.php`; Modify `bootstrap/app.php` (append to `web` group), `app/Models/User.php` (cast `suspended_at` datetime; `isSuspended(): bool`; NOT fillable), `app/Http/Controllers/Auth/AuthController.php` (block login); Test `tests/Feature/SuspensionTest.php`.
**Interfaces:** middleware logs out + invalidates session for suspended users: web → redirect `/auth?mode=login` with flash error "This account is suspended. Please contact support."; JSON (`api/*`/expectsJson) → 403 `{error:'This account is suspended.', code:'ACCOUNT_SUSPENDED'}`. Login with correct credentials but suspended → validation error on `email` "This account is suspended. Please contact support." and no session.
- [ ] Tests: suspended user hitting `/dashboard` → redirected to login and logged out; `GET /api/me` → 403 `ACCOUNT_SUSPENDED`; login blocked; restored (null) user works; guests unaffected.
- [ ] Implement; checkpoint.

### Task 5: User detail, edit, suspend/restore, delete
**Files:** Create `app/Http/Controllers/Admin/UserController.php`, `app/Http/Requests/Admin/UserUpdateRequest.php`, `resources/views/admin/users/show.blade.php`; Modify `routes/web.php`, `resources/views/admin/records/users.blade.php` (name links, suspended badge); Test `tests/Feature/AdminUserManagementTest.php`.
**Interfaces:** `GET /admin/users/{user}` (`users.view`); `PATCH /admin/users/{user}` (`users.manage`; `name` required ≤120, `country` nullable ≤80, `preferred_language` required ≤50; audit `user.updated` with changed keys only); `POST .../suspend`, `POST .../restore` (audit `user.suspended`/`user.restored`); `DELETE /admin/users/{user}` with `confirm_email` equal to the user's email (case-insensitive) (audit `user.deleted`, summary includes the email). Guards via `App\Services\UserAdmin::assertManageable(User $actor, User $target, bool $forDelete = false): void` throwing `ValidationException` on `email`: target is staff or allow-listed ("Staff accounts can't be changed here."), target is actor ("You can't do that to your own account."), delete with paid/refunded payments ("This account has payment records. Suspend it instead."). Detail page shows profile, consents, counts, recent sessions (if `sessions.view`), recent payments linking to detail (if `payments.view`), suspension state, and the forms only with `users.manage`.
- [ ] Tests per guards above, wrong confirm email, successful delete of a clean user (rows cascade), edit validation, `users.view`-only user sees no forms and gets 403 on POST, XSS-escaped name, suspended badge.
- [ ] Implement; checkpoint.

### Task 6: Wrap-up
- [ ] Extend `AdminSmokeTest` expectations (new param-free pages need none); `vendor\bin\pint`; full `php artisan test`; `npm run build`; README admin section (refunds, suspension); screenshot-check payment detail and user detail via headless Chrome (same-origin temp file trick, delete after); final self-review; report rulings.
