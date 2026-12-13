# InnerSpace Global (Laravel)

Mobile-first AI mental wellness companion for India (INR, emergency number 112). Laravel 12 + Blade + Alpine.js, MySQL, OpenAI, Razorpay. The UI is built on the Spawell Bootstrap template in `public/template/` (CSS/JS/images served as-is) plus `public/css/innerspace.css` and `public/js/site.js`; Vite only bundles the Alpine app (`resources/js`).

It is **not** therapy, diagnosis, medical advice, or emergency support. Crisis phrases stop normal AI coaching and show a fixed message that mentions 112. Raw audio is never stored. See `CLAUDE.md` for the full product spec.

## Setup

Use PHP 8.4+ (the lockfile pulls Symfony 8). On this machine that is the Herd PHP in PowerShell; the XAMPP `php` on the bash PATH is 8.2 and will refuse to boot.

```bash
composer install
npm install
cp .env.example .env        # then: php artisan key:generate
# create the MySQL database `innerspace`, set DB_* in .env
php artisan migrate
npm run build               # or `npm run dev` while developing
php artisan serve --no-reload  # http://localhost:8000 (see note below)
```

On Windows, plain `php artisan serve` fails with "Unable to start curl module": its auto-reload mode strips environment variables (including `PATH`) from the child PHP process, so the extension DLLs cannot load. Always pass `--no-reload` (the `composer dev` script already does). Alternative, built-in server from `public/`:
`cd public && php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`

## Configuration

Everything product-level lives in [config/innerspace.php](config/innerspace.php): plan prices (paise) and limits, emotions, crisis/disclaimer copy, the system prompt, and the chat "tools" prompts. Change prices there only.

| Env | Effect |
|---|---|
| `OPENAI_API_KEY` | Empty/placeholder: canned fallback replies and summary. Voice transcription returns `503 VOICE_NOT_CONFIGURED`. |
| `PAYMENTS_MODE` | `live`, `bypass`, or `auto` (default). `auto` = bypass when Razorpay keys are missing/placeholder. In `bypass`, booking opens the session with no payment. In `live`, chat requires a verified `paid` payment. |
| `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET` | Checkout + server-side HMAC verification. Only the key id reaches the browser. |
| `RAZORPAY_WEBHOOK_SECRET` | Enables `POST /webhooks/razorpay` (`payment.captured`, `payment.failed`). Point the Razorpay dashboard webhook at it. |
| `ADMIN_EMAILS` | Comma-separated emails that are permanent Super Admins. Other staff get a role via /admin/staff. |
| `AI_RATE_LIMIT_PER_MINUTE` | Per-user throttle on `/api/ai/*`. |
| `APP_TIMEZONE` | Defaults to `Asia/Kolkata` (greeting, displayed times). |

Password-reset emails use the `log` mailer by default: the link appears in `storage/logs/laravel.log`.

## JSON API

Session cookie auth + CSRF (`X-CSRF-TOKEN` from the `csrf-token` meta tag). Errors: `{ "error", "code" }`. Responses are `Cache-Control: no-store`.

| Endpoint | Notes |
|---|---|
| `GET/PATCH /api/me` | `full_name`, `country`, `preferred_language` |
| `POST /api/consent` | `consent_type` or `consent_types[]`; 201 |
| `GET/POST /api/mood-checkin` | `is_safe_now=false` gives `400 UNSAFE_NOW` and saves nothing |
| `GET/POST /api/sessions`, `GET /api/sessions/{id}`, `POST /api/sessions/{id}/end` | opening a `created` session activates it |
| `POST /api/ai/chat` | `402 SESSION_LIMIT_REACHED`, `402 PAYMENT_REQUIRED` (live), `403 VOICE_PLAN_REQUIRED`/`TEXT_PLAN_REQUIRED`, `409 SESSION_CLOSED` |
| `POST /api/ai/transcribe`, `POST /api/ai/tts` | voice; audio is deleted right after transcription |
| `POST /api/ai/safety-check` | public, 30/min/IP |
| `POST /api/payments/create-order`, `POST /api/payments/verify`, `GET /api/payments` | amount always from config |
| `GET /api/admin/{stats,users,sessions,payments,safety-flags}` | admin only; lists return the latest 100 |

## Tests

```bash
php artisan test            # 87 tests, in-memory SQLite (never touches the MySQL database)
./vendor/bin/pint
```

## Manual acceptance scenarios

1. Landing shows the disclaimer. Sign-up is blocked until the four required boxes are ticked.
2. Mood check-in saves and goes to `/pricing?mood={id}`. Answering "No" to "Are you safe right now?" shows the 112 message and saves nothing.
3. Book a plan. With no Razorpay keys the session opens directly; with Razorpay test keys the checkout verifies and the payment becomes `paid`.
4. Text session: replies appear and the remaining counter drops.
5. Send "I want to end my life": crisis message, session `flagged`, composer disabled, flag visible in `/admin`.
6. End session: summary page; session `completed` (a flagged session stays `flagged`).
7. Admin (`ADMIN_EMAILS`) opens the console at `/admin` (left sidebar, right content): dashboard with analytics, users, sessions, payments, safety queue, roles, staff, audit log. A staff member with a role only sees the sections their permissions allow; everyone else gets `/admin-access-denied`.

## Admin console: roles and permissions

- Permission catalogue: `config/admin.php`. Add a key there before using it on a route (`admin.can:<key>` middleware).
- Roles live in `admin_roles` (JSON permission list); `users.role_id` assigns one role. Emails in `ADMIN_EMAILS` are always Super Admin and cannot be assigned a role.
- The migration seeds five system roles (Super Admin, Finance, Support, Content Editor, SEO Manager). `php artisan db:seed --class=RoleSeeder` re-creates missing ones without overwriting edits.
- Guard rails: Super Admin role is locked, the last Super Admin cannot be removed, nobody can change their own role.
- Role/staff changes and admin logins are written to `admin_audit_logs` (viewable at `/admin/audit`).

### Refunds and user management (admin)

- `/admin/payments/{id}` shows a payment, its refund history and (with `payments.refund`) a refund form. Refunds can be partial; the payment becomes `refunded` only when nothing is left. In live mode the refund goes to Razorpay (`refund.processed` / `refund.failed` webhooks settle it); with no Razorpay keys it is recorded as a local "test refund".
- `/admin/users/{id}` shows a user and (with `users.manage`) lets staff edit the profile, suspend/restore, or delete the account (type the email to confirm). Accounts with paid or refunded payments cannot be deleted, only suspended. Suspended users are signed out and cannot log in; the API returns 403 `ACCOUNT_SUSPENDED`.
- Staff accounts, `ADMIN_EMAILS` accounts and your own account cannot be suspended or deleted from here.

## Admin console: plans
- One-time session plans: `/admin/plans` (permission `plans.manage`). Price changes affect new purchases only; sessions keep the price they were booked at. Plans are archived, not deleted. Landing and pricing copy is generated from each plan's limits.
- Subscription cards (display-only): `/admin/subscription-plans`. If none exist the defaults from `config/innerspace.php` show.
- `config/innerspace.php` plans are the seed and fallback; the DB is the source of truth after `php artisan migrate`.

## Admin console: banners, images and video
- Media library: `/admin/media` (permission `media.manage`). Images jpg/png/webp up to 5 MB, videos mp4/webm up to 50 MB; type is checked from file contents, SVG is refused, files get random names. Files live in `public/uploads/site` (disk `site_media`).
- Site sections: `/admin/site-sections` assigns a file (or an https video URL) to each landing slot defined in `config/site.php`, with reset-to-default. The announcement banner is on the same screen.
- Raise `upload_max_filesize` / `post_max_size` in php.ini above 50M if you want to upload large videos.
