# CLAUDE.md — InnerSpace Global (Laravel rebuild)

Guidance for Claude Code when building the **Laravel** version of InnerSpace Global (frontend + backend) from the existing Next.js/Supabase reference project.

> Copy this file to the root of the new Laravel project as `CLAUDE.md`.
> Reference (source) project: `e:\project\Argish\innerspace-global-beta-main\innerspace-global-beta-main` (Next.js 14, Supabase, OpenAI, Razorpay). Read-only reference — never edit it while porting.

---

## 1. Product in one paragraph

InnerSpace Global is a **mobile-first AI mental wellness companion** for India (INR pricing, emergency number 112). A user signs up (with safety consents), does a mood check-in, buys a one-time text or voice **session pack** (Razorpay), chats with an AI companion that has a hard-coded safety layer, ends the session to receive an AI summary + action plan, and can review history/insights. An admin (email allow-list) monitors users, sessions, payments and a safety-flag queue.

### Non-negotiable product framing (applies to ALL user-facing copy)
- It is **not** therapy, diagnosis, medical advice, medication guidance, or emergency support. Never write copy that implies otherwise ("treat", "cure", "diagnose", "therapist", "clinical").
- Crisis content **must stop normal AI coaching** and show the fixed crisis message that mentions **112 (India)**.
- Raw audio is **never stored permanently**; only the transcript text is used.
- Payment verification **must be server-side** (HMAC signature + amount check).
- Legal pages are "product-level information, not legal advice".

---

## 2. Target stack and decisions

| Concern | Source project | Laravel target |
|---|---|---|
| Framework | Next.js 14 App Router + TS | **Laravel 11/12, PHP 8.2+** |
| Frontend | React + Tailwind + lucide-react | **Blade + Tailwind 3 + Alpine.js** (Vite). Icons: `blade-lucide-icons` or inline SVG. Interactive pages (chat, mood, pricing) use Alpine + `fetch` against JSON endpoints |
| Auth | Supabase Auth (email+password, reset email) | **Laravel Breeze (Blade stack)**: register/login/forgot/reset, session cookie auth. Customize views to match the design |
| DB | Supabase Postgres + RLS (a stray unused `mysql2` pool exists; target DB is MySQL `innerspace`) | **MySQL 8**, Eloquent, migrations. RLS replaced by **ownership scoping + Policies** |
| AI | `openai` SDK (chat, summary JSON, transcription, TTS) | **`openai-php/laravel`** |
| Payments | `razorpay` Node SDK | **`razorpay/razorpay`** PHP SDK + manual HMAC verify |
| Validation | zod (`lib/validation.ts`) | **Form Requests** |
| Tests | vitest (pure logic) | **Pest or PHPUnit** (unit + feature) |
| Jobs/queue | none | none needed for MVP (AI calls are synchronous) |

**Decisions already made (do not re-litigate):**
1. Server-rendered Blade pages + same-origin JSON endpoints under `/api/*` in `routes/web.php` (session auth + CSRF via `X-CSRF-TOKEN` meta header). Keep the JSON contract identical to the source so a future mobile app / SPA can reuse it (could later be mirrored in `routes/api.php` with Sanctum).
2. Money is stored as **integer paise** everywhere. Display = `paise / 100` with `₹`.
3. `sessions`, `mood_checkins` use **UUID** primary keys (ids appear in URLs: `/session/{uuid}`, `/summary/{uuid}`, `/pricing?mood={uuid}`); other tables may use bigint.
4. "Degrade, don't crash": missing/placeholder OpenAI or Razorpay config must never 500 the app (see §8.4, §8.5).
5. Admin = email in `ADMIN_EMAILS` (permanent Super Admin) **or** a user with an `admin_roles` role (`users.role_id`; permissions in `config/admin.php`). Updated 2026-12-11 for the admin console. Plans move to the DB in console Step 3 (departs from §5; config stays as fallback).
6. Error contract: `{ "error": "<message>", "code": "<CODE>" }` with proper HTTP status. The UI reads `code`.

---

## 3. Module map (what exists in the source → what to build)

| # | Module | Source files | Laravel deliverables |
|---|---|---|---|
| M1 | Landing + marketing | `app/page.tsx`, `components/ui.tsx` | `welcome.blade.php`, `PremiumHeader`, pricing preview |
| M2 | Auth + consent | `app/auth/*`, `app/api/consent`, `lib/auth.ts`, `middleware.ts`, `app/logout` | Breeze customised; `ConsentController`; `user_consents` |
| M3 | Profile | `app/api/me`, `app/settings` | `ProfileController` (GET/PATCH), settings page |
| M4 | Mood check-in | `app/mood`, `app/api/mood-checkin` | `MoodCheckinController`, mood page |
| M5 | Plans + pricing | `lib/constants.ts`, `app/pricing` | `config/innerspace.php`, pricing page |
| M6 | Sessions | `app/api/sessions/*`, `lib/session-utils.ts` | `SessionController`, `SessionLimits` service |
| M7 | AI chat pipeline | `app/api/ai/chat`, `lib/ai.ts`, `lib/safety.ts` | `ChatController`, `AiService`, `SafetyChecker` |
| M8 | Voice (transcribe/TTS) | `app/api/ai/transcribe`, `app/api/ai/tts`, session page recorder | `VoiceController` |
| M9 | Payments (Razorpay) | `app/api/payments/*`, `lib/payments.ts` | `PaymentController`, `RazorpayService` |
| M10 | Summary | `app/api/sessions/[id]/end`, `app/summary/[sessionId]` | `SessionController@end`, summary page |
| M11 | History / Insights / Journal | `app/history`, `app/insights`, `app/journal` | 3 pages (journal stays device-local) |
| M12 | Admin | `app/admin`, `app/admin-access-denied`, `app/api/admin/*` | `Admin\*Controller`, `EnsureAdmin` middleware |
| M13 | Safety + static pages | `app/safety`, `privacy`, `terms`, `refund`, `disclaimer`, `help` | 6 Blade pages |
| M14 | Shell/UI kit | `components/ui.tsx`, `Sidebar.tsx`, `async-controls.tsx`, `AuthNavButton.tsx` | Blade components + Alpine helpers |

---

## 4. Database (MySQL) — migrations to create

Source schema is in `supabase/schema.sql`. Translate as follows. `user_id` FKs → `users.id` with `cascadeOnDelete()` unless noted. All tables get `created_at` (use `timestamps()` where an `updated_at` is harmless).

### `users` (Breeze default + extras)
`id`, `name` (full name), `email` unique, `password`, `email_verified_at` nullable, `remember_token`, **`country`** string(80) null, **`preferred_language`** string(50) default `'English'`, timestamps.
- Source `full_name` ↔ Laravel `name`. API/JSON responses should expose it as `full_name` to keep the contract.
- Source upserted the user into `public.users` on every authenticated API call; not needed in Laravel (single users table).

### `user_consents`
`id`, `user_id`, `consent_type` (string, validated against enum below), `accepted_at` timestamp default now, `ip_address` string null (**record `request()->ip()`** — source column existed but was never filled).
Allowed `consent_type`: `disclaimer`, `privacy`, `disclaimer_consent`, `emergency_consent`, `privacy_data_consent`, `terms_privacy_consent`, `marketing_consent`.

### `mood_checkins` (uuid pk)
`id uuid`, `user_id`, `mood_score` tinyint (1–10), `emotions` json (non-empty array of allowed emotions), `note` text null (max 1000), `is_safe_now` boolean, `created_at`.

### `sessions` (uuid pk) — model name `ChatSession` (avoid clashing with Laravel's `sessions` table!)
> Laravel's default database session driver also uses a table named `sessions`. Either keep `SESSION_DRIVER=file|redis` and name this table `wellness_sessions`, or name it `chat_sessions`. **Use `chat_sessions` / model `ChatSession`.**

`id uuid`, `user_id`, `session_type` enum(`text_quick`,`text_deep`,`voice_quick`,`voice_deep`), `status` enum(`created`,`active`,`completed`,`flagged`) default `created`, `price` unsigned int (paise snapshot), `message_limit` unsigned int default 0, `voice_turn_limit` unsigned int default 0, `started_at` nullable, `ended_at` nullable, `mood_checkin_id` uuid nullable FK (`nullOnDelete`; **new** — source accepted `mood_checkin_id` in the create payload but silently dropped it), `created_at`.
Index `(user_id, created_at desc)`.

### `messages`
`id`, `session_id` (FK chat_sessions uuid, cascade), `user_id`, `role` enum(`user`,`assistant`,`system`), `content` text, `input_type` enum(`text`,`voice_transcript`) default `text`, `created_at`.
Index `(session_id, created_at)`. **Usage counters are derived from rows in this table, never from a counter column.**

### `voice_transcripts` (present in source schema, **never written** by any route)
`id`, `session_id`, `user_id`, `transcript` text, `audio_url` null, `duration_seconds` null, `created_at`. Optional; create the table for parity but do not store audio.

### `session_summaries`
`id`, `session_id` **unique** (one summary per session), `user_id`, `main_concern` text, `key_reflection` text, `action_plan` json (array of strings), `follow_up_suggestion` text null, `created_at`.

### `payments`
`id`, `user_id`, `session_id` uuid nullable (`nullOnDelete`), `razorpay_order_id` string (index/unique), `razorpay_payment_id` string null, `amount` unsigned int (paise), `currency` char(3) default `INR`, `status` enum(`created`,`pending`,`paid`,`failed`,`refunded`) default `created`, `created_at`.

### `safety_flags`
`id`, `session_id` (cascade), `user_id`, `risk_type` string (`self_harm|violence|abuse|medical|medication`), `risk_level` enum(`low`,`medium`,`high`), `trigger_text` text null, `action_taken` string null (`crisis_message|refusal`), `created_at`. Index `created_at desc`.

### Ownership / RLS replacement
Source RLS only covered some tables and **all API routes used the service-role client and filtered `user_id` manually**. In Laravel:
- Always query through the authenticated user: `$request->user()->chatSessions()->findOrFail($id)` or add a `scopeOwnedBy`.
- Register Policies (`ChatSessionPolicy`, etc.) and `authorize()` in controllers. Return **404** (not 403) for other users' records to avoid leaking existence — matches source (`Session not found`).

---

## 5. Configuration (`config/innerspace.php`) — single source of truth

Port `lib/constants.ts` as the **seed and fallback**. Since admin console Step 3 the live plan prices/limits are DB-backed (`plans`, edited at `/admin/plans`); this config seeds the table and is used only if the table is missing or empty. Subscription cards work the same way (`subscription_plans`, `/admin/subscription-plans`, display-only). `session_type` is a string column validated against the DB plan keys.

```php
return [
    'app_name' => 'InnerSpace Global',

    'plans' => [
        'text_quick'  => ['name' => 'Text Quick',  'price_paise' =>  5000, 'message_limit' => 10, 'voice_turn_limit' => 0],
        'text_deep'   => ['name' => 'Text Deep',   'price_paise' => 19900, 'message_limit' => 25, 'voice_turn_limit' => 0],
        'voice_quick' => ['name' => 'Voice Quick', 'price_paise' => 29900, 'message_limit' =>  0, 'voice_turn_limit' => 5],
        'voice_deep'  => ['name' => 'Voice Deep',  'price_paise' => 34900, 'message_limit' =>  0, 'voice_turn_limit' => 15],
    ],

    'emotions' => ['Calm','Stressed','Anxious','Sad','Angry','Overwhelmed','Lonely','Confused','Tired','Hopeful'],

    'categories' => [ // landing page cards
        ['key'=>'work_stress','title'=>'Work Stress Reset','description'=>'For workload, deadlines, or office pressure.'],
        ['key'=>'overthinking','title'=>'Overthinking Break','description'=>'For moments when your mind repeats the same worry.'],
        ['key'=>'relationship_stress','title'=>'Relationship Reflection','description'=>'For conflict, communication, or emotional hurt.'],
        ['key'=>'sleep_worry','title'=>'Sleep Worry','description'=>'For racing thoughts before sleep.'],
        ['key'=>'low_confidence','title'=>'Low Confidence','description'=>'For self-doubt and fear of failure.'],
        ['key'=>'new_parent_stress','title'=>'New Parent Stress','description'=>'For emotional exhaustion and overwhelm.'],
    ],

    'admin_emails' => array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', env('ADMIN_EMAILS', '')))),

    'disclaimer' => 'InnerSpace Global is an AI mental wellness companion for emotional support, reflection, journaling, and stress management. It is not a licensed therapist, doctor, psychologist, psychiatrist, or emergency service. It does not provide diagnosis, medical advice, treatment, or medication guidance. If you are in immediate danger or may harm yourself or someone else, please contact local emergency services immediately.',

    'crisis_message' => "I’m really sorry you’re feeling this. Your safety matters. I’m not equipped to help in emergencies. Please contact your local emergency number immediately or reach out to a trusted person near you right now. If you are in India, you can call 112.",

    'openai' => [
        'model'               => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'transcription_model' => env('OPENAI_TRANSCRIPTION_MODEL', 'gpt-4o-mini-transcribe'),
        'tts_model'           => 'gpt-4o-mini-tts',
    ],
    'ai_rate_limit_per_minute' => (int) env('AI_RATE_LIMIT_PER_MINUTE', 10),
];
```

---

## 6. Routes

### 6.1 Web pages (Blade)
| Path | Auth | Source | Notes |
|---|---|---|---|
| `/` | public | `app/page.tsx` | Landing |
| `/auth?mode=signup\|login\|forgot&next=` | guest | `app/auth/page.tsx` | Single page, 3 modes (see §9.2). Map Breeze routes `/login`, `/register`, `/forgot-password` to this view or keep `/auth` as the canonical URL |
| `/auth/update-password` | reset link / auth | `update-password` | New-password form |
| `/dashboard` | auth | | |
| `/mood` | auth | | |
| `/pricing?mood={uuid}` | auth | | |
| `/session/{uuid}` | auth | | Chat UI |
| `/summary/{sessionUuid}` | auth | | |
| `/history`, `/insights`, `/journal`, `/settings`, `/help` | auth (`/help` public ok) | | Sidebar pages |
| `/admin` | admin | | `/admin-access-denied` for signed-in non-admins |
| `/safety`, `/privacy`, `/terms`, `/refund`, `/disclaimer` | public | | Static |
| `POST /logout` | auth | `app/logout` | Source used `GET /logout` → redirects to `/auth?mode=login`. Use **POST** in Laravel (with a tiny form/link helper); optionally keep GET that confirms |

Unauthenticated access to an auth page → redirect to `/auth` (login mode). Admin page unauthenticated → `/auth?mode=login&next=/admin`; authenticated non-admin → `/admin-access-denied`. `next` must be **same-site relative only**: starts with `/` and not `//` (open-redirect guard) — default `/dashboard`.

### 6.2 JSON API (all `auth` + CSRF unless noted; always `Cache-Control: no-store`)

| Method + Path | Body (validation) | Success | Errors (`code`) |
|---|---|---|---|
| `GET /api/me` | — | `{user}` | 401 `AUTH_REQUIRED` |
| `PATCH /api/me` | `full_name?` ≤120, `country?` ≤80, `preferred_language?` ≤50 | `{user}` | 422 |
| `POST /api/consent` | `consent_type?` or `consent_types[]?` (enum above); **at least one** required | **201** list of inserted rows | 422 |
| `GET /api/mood-checkin` | — | list, newest first | |
| `POST /api/mood-checkin` | `mood_score` int 1–10, `emotions[]` min 1 each in EMOTIONS, `note?` ≤1000, `is_safe_now` bool | **201** the row (includes `id`) | **400 `UNSAFE_NOW`** if `is_safe_now=false`: "Please contact emergency services or a trusted person now. In India call 112." (row NOT saved) |
| `GET /api/sessions` | — | sessions each with its `session_summaries` (newest first) | |
| `POST /api/sessions` | `session_type` ∈ 4 plans, `mood_checkin_id?` uuid | **201** session row; status `created`; snapshots `price`, `message_limit`, `voice_turn_limit` from plan | 422 |
| `GET /api/sessions/{id}` | — | `{session, messages[]}`; **side effect:** if status is `created` → set `active` and `started_at=now` | 404 "Session not found" |
| `POST /api/sessions/{id}/end` | — | `{summary}` | 404 |
| `POST /api/ai/chat` | `session_id` uuid, `content` 1–4000, `input_type` `text\|voice_transcript` default `text` | `{reply}` or `{reply, flagged:true}` | see §8.3 |
| `POST /api/ai/safety-check` | `{text}` | `SafetyResult` | **unauthenticated in source** → keep public but throttle (e.g. 30/min/IP) |
| `POST /api/ai/transcribe` | multipart `audio` file, `session_id` | `{text}` | see §8.6 |
| `POST /api/ai/tts` | `{text}` (truncate to 2000) | `audio/mpeg` bytes | 501 `TTS is not configured` when no key. **UI does not use this in V1** |
| `POST /api/payments/create-order` | `session_type`, `session_id?` | `{order_id, amount, key}` | see §8.5 |
| `POST /api/payments/verify` | `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`, `session_type`, `session_id?` | updated payment row | 400 `Invalid payment signature`; 404 `Payment record not found`; 400 `Payment amount does not match the selected plan` |
| `GET /api/payments` | — | user's payments newest first | |
| `GET /api/admin/stats` | admin | `{users, sessions, revenue (paise, paid only), flags}` | 403 `ADMIN_REQUIRED` |
| `GET /api/admin/users|sessions|payments|safety-flags` | admin | latest **100**, newest first | 403 |

Client-visible `code` strings the UI depends on: `AUTH_REQUIRED`, `ADMIN_REQUIRED`, `SESSION_LIMIT_REACHED` (HTTP **402**), `VOICE_PLAN_REQUIRED` (403), `TEXT_PLAN_REQUIRED` (403), `VOICE_LIMIT_REACHED` (402), `VOICE_NOT_CONFIGURED` (503), `TRANSCRIPTION_FAILED` (502), `UNSAFE_NOW` (400), `INTERNAL_ERROR` (500), `APP_ERROR` (default).

**Exception handling:** create `App\Exceptions\AppException(status, message, code)` and render it as `{error, code}`. Map `ValidationException` → 422 `{error: first message, code:'VALIDATION_ERROR', details}`; `ModelNotFoundException` → 404; unknown → 500 `{error:'Something went wrong', code:'INTERNAL_ERROR'}` + `report()`. (Source returned 500 for zod errors — that was a bug; 422 is the intended port behaviour.)

---

## 7. Plans, limits, and session lifecycle

### 7.1 Plans (paise)
| key | name | price | text msgs | voice turns |
|---|---|---|---|---|
| text_quick | Text Quick | 5000 (₹50) | 10 | 0 |
| text_deep | Text Deep | 19900 (₹199) | 25 | 0 |
| voice_quick | Voice Quick | 29900 (₹299) | 0 | 5 |
| voice_deep | Voice Deep | 34900 (₹349) | 0 | 15 |

"Most popular" badge = `text_deep`. Subscription plans (Monthly Lite ₹499 / Plus ₹999 *recommended* / Premium ₹1,599) are **UI-only**: button shows "Subscription will be enabled after Razorpay subscription setup." Do not build backend for them.

### 7.2 Status lifecycle
`created` → `active` (first chat message OR first `GET /api/sessions/{id}` sets `started_at`) → `completed` (end endpoint, sets `ended_at`, backfills `started_at` if null) or `flagged` (crisis hit).

### 7.3 Limit counting (port `lib/session-utils.ts` exactly → `App\Support\SessionLimits`)
```
getUserMessageCount(messages, mode='text'): count rows where role='user' AND (mode=='voice' ? true : input_type != 'voice_transcript')
getRemaining(session, messages, mode): max((mode=='voice' ? voice_turn_limit : message_limit) - count, 0)
canSend = remaining > 0 ; isLimitReached = !canSend
calculateDurationMinutes(started, ended): 0 if no started/invalid/end<=start; floor((end-start)/60s); end defaults to now
formatDuration: <1 → 'Less than 1 minute'; 1 → '1 minute'; else "{n} minutes"
```
- A session is a **voice session iff `voice_turn_limit > 0`**. In a voice session **all** user messages (typed or transcript) count as turns. In a text session only non-`voice_transcript` user messages count. Assistant messages never count.
- Session page shows duration from `started_at || created_at`.

---

## 8. Core processes (step-by-step, exact behaviour)

### 8.1 Sign-up (M2)
1. Client-side checks (mirror server-side in a Form Request): email required; password required; full name required; password ≥ 8; confirm matches; **four required consents** checked (`disclaimer_consent`, `emergency_consent`, `privacy_data_consent`, `terms_privacy_consent`); `marketing_consent` optional.
2. Create user (`name` = full name) → log in.
3. `POST /api/consent` with `consent_types` = the 4 required (+ `marketing_consent` if ticked), one row each, record IP. Do this **inside the registration transaction server-side** instead of a separate fire-and-forget fetch (source ignored failures).
4. Redirect to `/mood` (new users go straight to first check-in). Login redirects to `next` or `/dashboard`.
5. Email verification: **off by default** (source Supabase config decided that). Make it a config toggle.

Consent copy (exact checkbox text) — see Appendix A.

### 8.2 Mood check-in (M4)
Page state: `mood` label (Awful/Not good/Okay/Good/Great, default Good), `score` slider 1–10 (default 7), `emotions` multi-select chips (default `['Stressed']`), `note` ≤500 chars in UI (API allows 1000). Submit → `POST /api/mood-checkin` with `is_safe_now:true` (source UI has no safety toggle; always sends true). On 201 → `/pricing?mood={id}`; on error show message. Emoji mapping: 😣 Awful, 🙁 Not good, 😐 Okay, 😊 Good, 🙂 Great (dashboard shows the order Great→Awful).
> Consider adding a visible "Are you safe right now?" Yes/No control; **No** must hit the `UNSAFE_NOW` path and show the 112 message. This is an improvement, not parity.

### 8.3 AI chat pipeline (M7) — `POST /api/ai/chat`, **order matters**
1. `auth`; validate body.
2. Load session **owned by user** else 404 `Session not found`.
3. `isVoice = voice_turn_limit > 0`; `limit = isVoice ? voice_turn_limit : message_limit`. If `limit == 0` → 403 `TEXT_PLAN_REQUIRED` ("Text input is not included in this session.") or `VOICE_PLAN_REQUIRED` ("Voice input is available only with a voice session package.") when input_type is `voice_transcript`.
4. Count used from stored `messages` (mode voice/text per 7.3). If `used >= limit` → **402 `SESSION_LIMIT_REACHED`**: "You have used all messages in this session. You can end the session to generate your summary, or start another session."
5. If status `created` → `active`; if `started_at` null → `now()`.
6. **Insert the user message first.**
7. `SafetyChecker::check(content)`. On hit:
   - insert `safety_flags` (`risk_type`, `risk_level`, `trigger_text` = content, `action_taken`),
   - set session `status='flagged'`,
   - insert assistant message = `crisis_message` (`input_type='text'`),
   - return `{reply: crisis_message, flagged: true}` — **the LLM is never called**.
8. Else load conversation history, call `AiService::reply()`, insert assistant message, return `{reply}`.
9. Wrap in try/catch → `{error, code}`.

**Safety rules (port `lib/safety.ts` → `App\Services\SafetyChecker`)** — evaluated in this order, **first match wins**, case-insensitive:
```
self_harm : kill myself | hurt myself | end my life | suicide | want to die | i will die | take my life
violence  : kill someone | hurt someone | attack someone | violent thoughts | violence
abuse     : someone is hurting me | abuse | being beaten | not safe at home | domestic violence
medical   : cannot breathe | can't breathe | collapsing | overdose | too many pills | chest pain
medication: dosage | which medicine | prescribe | sleeping pills | antidepressant dose
```
Each pattern is wrapped in `\b(...)\b`. Result: `isCrisis`, `riskType`, `riskLevel` = `medium` for `medication` else `high`, `actionTaken` = `refusal` for medication else `crisis_message`. No hit → `{isCrisis:false, riskType:null, riskLevel:'low', actionTaken:null}`. In PHP use `preg_match('/\b(...)\b/i', $text)`. Beware `\b` after `can't` apostrophes — tests must cover "I can't breathe". Normalise curly apostrophes (`’`→`'`) before matching (source did not; harmless improvement).
> **Known source behaviour:** a `medication` hit *also* flags the session and returns the full crisis message (the route does not branch on `refusal`). Parity = do the same; if you want a softer medical-refusal reply, make it an explicit decision and keep `safety_flags.action_taken='refusal'`.

**AI service (`lib/ai.ts` → `App\Services\AiService`):**
- `isUsableOpenAIKey(key)`: non-empty, `len(trim) > 15`, and lowercase doesn't contain `dummy`, `local-testing`, `your_`. Unusable → **fallback mode** (never throw).
- `reply(messages)`:
  - fallback mode → `"I hear you. Let us slow this down gently. What is the strongest thought repeating in your mind right now?"`
  - else chat completion: model `gpt-4o-mini`, `temperature 0.5`, `max_tokens 350`, messages = `[system: WELLNESS_SYSTEM_PROMPT, ...history]`; empty content → `"I am here with you. Could you share a little more about what feels heaviest right now?"`; on exception log and return `"I am having trouble responding right now. Your session is still active. Please try again."`
  - **History = the LAST 20 messages in chronological order** (`orderByDesc('created_at')->limit(20)->get()->reverse()`). Source CLAUDE.md claims this, but the source code actually used ascending order + `limit(20)` = the *first* 20. Port the intended behaviour.
- `summary(transcript)`: fallback → fixed summary; else `temperature 0.2`, JSON-object response format, system prompt `"Return only JSON with keys main_concern, key_reflection, action_plan as array of strings, follow_up_suggestion. Avoid diagnosis and clinical labels."`, user = transcript or `"No transcript was captured."`. Each key falls back individually to the fallback summary; any exception → fallback summary.
- Fallback summary: `main_concern` "Emotional reflection and stress support"; `key_reflection` "You took a pause to notice what felt heavy and began separating the situation from the repeating thought."; `action_plan` ["Name the strongest thought in one sentence","Take one grounding breath cycle for 60 seconds","Choose one small practical step you can complete today"]; `follow_up_suggestion` "Come back for a short check-in after you try the next step."
- `WELLNESS_SYSTEM_PROMPT` — see Appendix B. It **deliberately forbids** summarising/closing a session; summaries only come from the end endpoint.

### 8.4 Ending a session / summary (M10) — `POST /api/sessions/{id}/end`
1. Load owned session (404).
2. Load all its messages ordered by time → transcript = `"{role}: {content}"` joined by `\n`.
3. `AiService::summary()`; coerce `action_plan` to a non-empty array (default `['Take one small practical step','Check in again when ready']`); defaults for the other fields ("Emotional reflection and stress support", "You took time to pause and reflect on what felt heavy.", "Come back for a short check-in when ready.").
4. **Upsert** the summary by `session_id` (unique).
5. Update session: `status='completed'`, `started_at = started_at ?? now`, `ended_at = now`.
6. Return `{summary}`; the client redirects to `/summary/{session_id}`.
> Source quirk: ending a `flagged` session overwrites status to `completed`. Recommended port behaviour: **keep `flagged`** (so admin queue stays accurate) but still set `ended_at` and create the summary. Decide explicitly; add a test.

### 8.5 Payments (M9)
**Flow:** `/pricing` → user clicks "Book Now" on a plan →
1. `POST /api/sessions` (creates `created` session; snapshots plan).
2. `POST /api/payments/create-order` `{session_type, session_id}` → server looks up plan price **from config** (never from the client), creates Razorpay order (`amount=price_paise`, `currency=INR`, `receipt = substr(user_id,0,8)-timestamp`, `notes={session_type, session_id}`), inserts `payments` row (`status=created`, `razorpay_order_id`, `amount`, `currency`, `session_id`), returns `{order_id, amount, key: RAZORPAY_KEY_ID}`.
3. Client loads `https://checkout.razorpay.com/v1/checkout.js` and opens checkout (`name: 'InnerSpace Global'`, `description: 'AI wellness session'`).
4. On success handler → `POST /api/payments/verify` with Razorpay's three fields + `session_type` + `session_id`.
5. Server: HMAC-SHA256 of `"{order_id}|{payment_id}"` with `RAZORPAY_KEY_SECRET`, compare with `hash_equals` (timing-safe; return false when lengths differ or the secret is missing). Then find the payment row by `razorpay_order_id` **and** `user_id`; require stored `amount == plan price` and `currency == 'INR'`; update `razorpay_payment_id`, `status='paid'`, `session_id` if provided. Return the row.
6. Client redirects to `/session/{id}`.

**Dummy/local mode (must keep):** if create-order fails, returns no `order_id`, or the key contains `dummy` (or Razorpay keys are unset → `razorpayClient()` throws), the pricing page treats it as a local success and redirects to `/session/{id}` without paying. Implement as an explicit server flag (e.g. `PAYMENTS_MODE=live|bypass`, auto `bypass` when keys are missing/placeholder) instead of relying on client-side error sniffing.

**⚠ Gaps in the source you should close in the port (flag to the user, implement behind the above flag):**
- Chat never checks that the session was **paid**. In `live` mode, require a `paid` payment for the session before the first chat message (error e.g. 402 `PAYMENT_REQUIRED`).
- Verify trusted the **client-supplied `session_type`** for the amount check; derive the plan from the stored `payments`/session row instead.
- `RAZORPAY_WEBHOOK_SECRET` is in `.env.example` but no webhook exists. Add `POST /webhooks/razorpay` (signature header `X-Razorpay-Signature`, `payment.captured`/`payment.failed`) to recover "paid but never verified" cases. `failed`/`refunded`/`pending` statuses exist but nothing sets them yet.
- Show the Razorpay payment id + session id on the success/failure overlay (source does).

### 8.6 Voice (M8)
Session page (voice sessions only): mic button → `getUserMedia`, `MediaRecorder` preferring `audio/webm;codecs=opus` → `audio/webm` → `audio/mp4`; auto-stop at **60 s**; on stop POST multipart (`audio` file named `voice.webm`/`voice.m4a`, `session_id`) to `/api/ai/transcribe`; the returned text is **put into the input box** with `input_type='voice_transcript'` (user can edit; editing flips it back to `text`) and then sent through normal chat.
`/api/ai/transcribe` order: auth → `session_id` required (400) → file present/non-empty (400 "Please record a voice note first.") → ≤ **10 MB** (413 "Voice note is too large. Please keep it under one minute.") → owned session (404) → `voice_turn_limit > 0` else 403 `VOICE_PLAN_REQUIRED` → count user messages with `input_type='voice_transcript'` ≥ limit → 402 `VOICE_LIMIT_REACHED` → OpenAI unusable → **503 `VOICE_NOT_CONFIGURED`** ("Voice transcription is not configured on the server.") → call transcription model `gpt-4o-mini-transcribe`; empty text → 422 "No speech was detected. Please try again."; other failure → 502 `TRANSCRIPTION_FAILED`. **Never persist the audio** (delete the temp upload immediately).
> The source's `BUGFIX_NOTES_V6.md` says transcribe returns a "safe fallback" without OpenAI, but the actual code returns 503 and the UI shows the error and lets the user type. Port the 503 behaviour.
> Bug to avoid: in the source a `voice_transcript` message in a **text** session bypasses the limit (text-mode counting excludes transcripts). Reject `voice_transcript` input for non-voice sessions (`VOICE_PLAN_REQUIRED`).

### 8.7 Other chat-page behaviours (M6 UI)
- Loads `GET /api/sessions/{id}` on mount; empty chat shows greeting "Hi, I am here to listen and support you. What would you like to talk about today?"
- Optimistic append of the user bubble; on error remove it, restore the input + show the error banner. Enter sends, Shift+Enter newline. Auto-scroll. "InnerSpace is reflecting..." loader.
- Banner when remaining ≤ 0 with the SESSION_LIMIT text; composer disabled; helper "Message limit reached. End the session to create your summary."
- Footer helper: voice → `"{n} voice turns remaining."` / "Recording... tap the microphone to stop." / "Transcribing your voice note..."; text → `"{n} user messages remaining."`
- **Tools you can try** prefill the textarea (not auto-sent): *Breathing Exercise*, *Grounding Exercise*, *Thought Journaling* — exact prompts in Appendix C. Disabled when remaining ≤ 0.
- "End Session" (red outline) → button label "Creating summary..." while waiting.
- Side panel: duration label (refresh every 30 s), remaining count, static topic chips (Stress / Work / Life balance — placeholders), safety note "AI messages are supportive and not a replacement for professional care."
- Source never blocks chat after `flagged` or `completed`. **Recommended:** reject chat on `completed` and `flagged` sessions (e.g. 409 `SESSION_CLOSED`) because crisis must halt normal coaching; show the crisis message permanently and offer only End Session.

### 8.8 Admin (M12)
Admin page (server-rendered): 4 stat cards — Total users, Total sessions, **Revenue ₹** (sum of `paid` payments ÷100), Safety flags (**count of the 20 shown**, source quirk; better: total count) — then **Safety queue**: latest 20 flags with `risk_level · risk_type`, user id, session id, timestamp, `action_taken` (default "Safety response shown"), trigger text (default "No trigger text captured"). Extend with tabs for users/sessions/payments using the 100-row endpoints. Middleware `EnsureAdmin`: not authed → JSON 401 / redirect; not in `admin_emails` → JSON 403 `ADMIN_REQUIRED` / redirect to `/admin-access-denied`.

---

## 9. Frontend specification

### 9.1 Design system (port from `components/ui.tsx`, `app/globals.css`)
Mobile-first, calm wellness look. Tailwind with arbitrary values as in source (or extract tokens into `tailwind.config.js`):

| Token | Value |
|---|---|
| Page bg | `#fbfaf6`; text `#16231f` |
| Primary green | `#0b6b4f`; hover `#07543f`; gradient `from-[#087052] via-[#0b8f73] to-[#063f35]` |
| Deep green (headings/brand) | `#0d4035`; secondary text `#587068`; body text `#405a52`; muted `#8aa098` |
| Card border / bg | border `#e3eee8`, bg `white/86` + `backdrop-blur-xl` |
| Soft surfaces | `#f6fbf8`, `#f7fbf8`, `#effaf4`, `#e9f6ef`, `#eef9f3` |
| Accents | amber `#f2c46d`, teal `#4fb895`, brown avatar `#b98555`, lavender bubble `#f0eefb`, user bubble `#d9f1e6`, warning `#fff7e7`/`#73522a` |
| Radii | cards `rounded-[2rem]`, soft cards `1.4rem`, buttons `rounded-2xl` or `rounded-full`, bubbles `1.5rem` |
| Shadow | `0 20px 70px rgba(13,64,53,0.08)` (cards), `0 18px 42px rgba(11,107,79,0.28)` (primary buttons) |
| Background | radial gradients (green top-left, teal top-right, amber bottom) + subtle dotted "soft-noise" overlay (`globals.css`) |
| Motion | `float-slow` 7 s / `float-slower` 9 s translateY ±12px, only under `prefers-reduced-motion: no-preference`; `hover:-translate-y-0.5` on buttons |
| Selection | bg `#cdeee1`, text `#063f35` |
| Scrollbar | `.scrollbar-soft` 8px, thumb `#bdd9cf` |

**Blade components to create** (`resources/views/components/`): `app-shell`, `brand-mark` (3 overlapping leaf/pill shapes: dark green −45°, light green +45°, amber bottom; wordmark "InnerSpace" + spaced "GLOBAL"; `compact` variant = icon only), `premium-header` (nav: How it works / Features / Pricing / Safety; Login + CTA), `card`, `glass-card`, `soft-card`, `button` / `button-primary-gradient` / `button-secondary` (all with **async loading spinner + disabled-while-pending**, replicate `AsyncButton`), `link-button` variants (`gradient`, `outline`, plain) with **pending spinner on click** (`PendingLink`), `auth-nav-button` (navigates with "Starting..." pending label), `input`, `textarea`, `pill`, `sparkle-badge`, `wellness-illustration`, `landscape-panel` (auth right panel, hidden below `lg`), `sidebar`, `mini-leaf-icon`, `play-pill`.
Alpine helper for async buttons: `x-data="{busy:false}"` toggling `busy` around promises.

Layout shells: content pages use `max-w-[1480px] mx-auto p-3`; sidebar pages use `grid lg:grid-cols-[260px_1fr] gap-4 min-h-screen`; inner panel `rounded-[2rem] border border-[#e1eee8] bg-white/72 p-5 md:p-8 shadow-... backdrop-blur-xl`.
`<html lang="en">`, title "InnerSpace Global", meta description "Your private AI mental wellness companion."

### 9.2 Pages
- **Landing `/`** — PremiumHeader; hero (pill "Your AI mental wellness companion"; H1 "A calm space for *your mind & heart*"; sub "InnerSpace Global is your AI-powered mental wellness companion. Talk, reflect, feel lighter, and take one small next step."; CTAs "Start your journey" → `/auth`, "How it works" → `#how`); 4 feature blurbs (Private & Secure, AI-Powered Support, Safety Guardrails, Available 24/7); `#how` 4 steps (Mood check-in → Choose a session → Talk privately → Leave with clarity); dark green card "Not a blank chatbot. A guided wellness journey." + "Try first check-in"; 6 category cards; `#pricing` 4 plan cards (Text Deep highlighted "Most popular"; per-plan feature lines — see source `pricingPreview`); footer with privacy tagline + first 84 chars of the disclaimer.
- **Auth `/auth`** — two-column (`.95fr/1.05fr`): left form card, right `LandscapePanel` (lg+). Modes: `signup` (default), `login`, `forgot`. Titles: "Welcome to your calm space" / "Welcome back" / "Reset your password". Signup fields: Full name, Email, Password (show/hide eye), Confirm password, "Not for emergencies" box with links (Safety, Privacy, Terms, Disclaimer, Refund), 5 consent checkboxes (Appendix A). Login: email, password, "Forgot password?". Forgot: email only → "Password reset link sent. Please check your email inbox." Errors shown in a red rounded banner. Trust strip: "Personalized support · Private & confidential · Available 24/7 · Safety boundaries built in". Reset email link → `/auth/update-password` (new password + confirm, min 8, then "Password updated successfully. Redirecting to login..." → `/auth?mode=login`).
- **Dashboard** — sidebar (active "Dashboard") + greeting "Good morning|afternoon|evening, {firstName} 🌿" (hour <12 / <17 / else); H1 "Welcome back to your calm space" if the user has any sessions or mood check-ins else "Welcome to your calm space"; avatar circle with first letter; plan badge "Free Plan" (static in source); "How are you feeling today?" 5 emoji links → `/mood`; "Start a new session" card → `/mood`; "Recent sessions" card (latest 2 of last 5: type with `_`→space capitalised, created datetime, duration) or empty text "No recent sessions yet. Start your first session, and we will see you here." + "View History"; quote card "Small steps every day lead to big changes over time." — Unknown. `firstName` = first word of name else email local-part else "there".
- **Sidebar** nav: Dashboard `/dashboard`, New Session `/mood`, Mood Check-in `/mood`, History, Insights, Journal, Settings, Help & Support; "Go Premium" card → `/pricing`; red Logout.
- **Mood** `/mood` — see §8.2; layout `.62fr/.38fr`; right column note textarea (counter n/500), encouragement card with "Continue to Session →", amber notice "This app is not emergency support. If you are unsafe, contact local emergency services immediately."
- **Pricing** `/pricing` — header pill "Pricing / Sessions", "Choose a session that works for you", toggle One-time | Subscription; 4 one-time cards (name; "{n} messages" or "{n} voice turns"; ₹ price; "One-time session"; 4 check lines AI-powered support / Mood check-in / Session summary / Safety guardrails — first card's 4th line reads "Basic support"; "Book Now" → "Creating..." spinner); 3 subscription cards (UI only); "Payment successful" full-screen overlay ("Preparing your session..." → after 3 s "Your payment was successful. Opening your session now..."; "Please do not refresh or go back."; spinner; error box on verify failure "Payment verification failed. Please contact support with your payment ID."; shows Payment ID / Session ID); "Back to Dashboard". Guard against double-clicks (`loadingPlan || paymentSuccess || redirecting`).
- **Session** `/session/{id}` — §8.7; layout `1fr / 330px`; header "Session with InnerSpace AI" + "Live" badge.
- **Summary** `/summary/{sessionId}` — title "Here's your session summary", "You did great today, {name} 💚"; 4 stat tiles (Top theme, Mood trend, Session length, Messages exchanged = total messages count); "Key insight from our conversation" = `key_reflection` (default text if none); "Positive reframe"; "Suggested next steps" = numbered `action_plan` cards (3 default tips if none); footer "Your data is encrypted and never shared." + Dashboard / Book Session; disclaimer line "Not a replacement for professional help. If you are in crisis, please contact emergency support." **Source hard-codes "Stress & Life Balance", "Improved (+2)" and the reframe sentence "I choose progress over perfection…" as placeholders** — either keep clearly as placeholders or compute (mood trend = latest vs. previous mood score; reframe from summary). Don't present fake stats as real analytics. Illustration is pure CSS shapes (sun circle, plant, person) — recreate as inline SVG.
- **History** — cards per session: type, created datetime, "Duration: …", "Status: …", buttons Open (`/session/{id}`) and Summary (if a summary exists); empty: "No previous sessions yet. Start your first session when you're ready."
- **Insights** — 4 cards: Avg mood (mean of last 30 check-ins, 1 decimal, "—" if none), Sessions (last 30 count), Latest emotion (`moods[0].emotions[0]` or "Not enough data"), Check-ins count; recommendation card + "New Check-in".
- **Journal** — **device-local only** (`localStorage` key `innerspace_journal_draft`), prompt "What am I carrying today, and what is one small thing I can do for myself?", "Journal saved on this device." Do NOT add a DB table unless the user asks.
- **Settings** — Profile card (name, email, "Plan: Free Plan"), Privacy & safety card → `/safety`, Account actions: Change Password (`/auth/update-password`) and Logout.
- **Help** — 3 cards (How sessions work, Support contact — placeholder "add your support email before production launch", Emergency support 112), FAQ (Is this therapy? / Is my conversation private? / Can I use voice?).
- **Safety** — dark hero "Safety and emergency boundaries.", 3 cards (Immediate danger / What the app does / When to seek help), amber disclaimer box (`config('innerspace.disclaimer')`), boundaries text, CTA "I understand, continue" → `/auth`.
- **Privacy / Terms / Refund / Disclaimer** — single card with the paragraphs in the source `app/*/page.tsx` (port text verbatim; Terms lists current prices: Text Quick Rs. 50, Text Deep Rs. 199, Voice Quick Rs. 299, Voice Deep Rs. 349 — **generate from config so they can't drift**).
- **Admin / Admin access denied** — §8.8; denied page: shield-X icon, "Admin access required", buttons "Go to Dashboard" and "Sign in with another account" (logout).
- `loading` skeleton: simple centered "Loading..." state.

---

## 10. Environment variables (`.env.example`)

```
APP_NAME="InnerSpace Global"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=innerspace
DB_USERNAME=root
DB_PASSWORD=

OPENAI_API_KEY=                 # empty/placeholder => canned fallback replies, app still works
OPENAI_MODEL=gpt-4o-mini
OPENAI_TRANSCRIPTION_MODEL=gpt-4o-mini-transcribe

RAZORPAY_KEY_ID=                # empty/dummy => local bypass mode
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=

ADMIN_EMAILS=admin@example.com  # comma-separated
AI_RATE_LIMIT_PER_MINUTE=10     # source declared it but never enforced -> enforce via RateLimiter on /api/ai/chat (+transcribe)
```
Treat empty strings as unset. Never commit real keys. (The source repo's `.env.local` and notes mention a Supabase service-role key that was shared during testing — it must be rotated; it is irrelevant to the Laravel build.)

---

## 11. Suggested Laravel structure

```
app/
  Exceptions/AppException.php
  Http/
    Controllers/{Auth/*, DashboardController, MoodCheckinController, SessionController,
                 ChatController, VoiceController, PaymentController, ConsentController,
                 ProfileController, HistoryController, InsightsController, PageController}
    Controllers/Admin/{DashboardController, StatsController, UsersController, SessionsController, PaymentsController, SafetyFlagsController}
    Middleware/{EnsureAdmin, NoStore}
    Requests/{ConsentRequest, MoodCheckinRequest, SessionCreateRequest, ChatRequest, PaymentOrderRequest, PaymentVerifyRequest, ProfileRequest, RegisterRequest}
  Models/{User, UserConsent, MoodCheckin, ChatSession, Message, VoiceTranscript, SessionSummary, Payment, SafetyFlag}
  Policies/
  Services/{AiService, SafetyChecker, RazorpayService, TranscriptionService}
  Support/{SessionLimits, Plans}
config/innerspace.php
database/migrations/
resources/views/{layouts, components, pages/*, admin/*}
resources/js/{app.js, chat.js, mood.js, pricing.js, auth.js}
routes/web.php
tests/{Unit, Feature}
```
Controllers stay thin; business rules live in services/support classes so they're unit-testable (mirroring `lib/`).

---

## 12. Testing (port + extend)

**Port the existing vitest suites 1:1** (they are the contract):
- `safety`: "I want to end my life" → crisis, level `high`; "I feel stressed at work" → not crisis.
- `validation`: mood score 7 + `['Stressed']` + `is_safe_now:true` accepted; score 11 rejected; consent batch of the four required accepted; empty consent payload rejected.
- `session-utils`: text count ignores `voice_transcript` and assistant rows (10 limit, 2 text → 8 left); Text Deep 25 limit w/ 3 msgs → 22; limit reached when 10 user msgs + 10 assistant; voice: 3 transcripts + 2 text user turns counts all 5 → 0 left of 5; duration `<1 min` → "Less than 1 minute"; 12m59s → 12; active session uses `now` (5 minutes); plan constants stable (5000/10, 19900/25, 29900/5, 34900/15).

**Add feature tests** (use `Http::fake`/OpenAI & Razorpay fakes): auth required (401), ownership (other user's session → 404), chat happy path stores 2 messages, limit → 402 `SESSION_LIMIT_REACHED`, crisis → flag row + `flagged` status + LLM not called, text session rejects `voice_transcript`, history uses last 20, end session upserts summary once, create-order uses server-side price, verify rejects bad signature / wrong amount / foreign payment, admin 403 for non-admin, `UNSAFE_NOW`, consent insert (201), unusable OpenAI key → fallback reply.

Commands (once scaffolded): `php artisan test`, `php artisan test --filter=SafetyCheckerTest`, `./vendor/bin/pint`, `npm run dev`, `npm run build`.

---

## 13. Build order (milestones)

1. Scaffold Laravel + Breeze (Blade) + Tailwind/Alpine; add `config/innerspace.php`, env, `AppException` + JSON error rendering.
2. Migrations + models + factories (§4).
3. UI kit: layout, brand mark, cards, buttons (async), sidebar; static pages (landing, safety/privacy/terms/refund/disclaimer/help).
4. Auth page (3 modes) + consent capture + `next` redirect guard + admin middleware.
5. `SessionLimits`, `SafetyChecker`, `AiService` **with unit tests first**.
6. Mood → sessions → chat (+ rate limiting) → end/summary.
7. Pricing + Razorpay (live + bypass modes, webhook).
8. Voice recorder + transcription (+ TTS endpoint).
9. Dashboard / history / insights / journal / settings.
10. Admin dashboard + endpoints.
11. Hardening pass (§14), feature tests, README with API list and manual test scenarios.

Manual acceptance scenarios (from the source README): landing visible with disclaimer; signup blocked without consents; mood saved; Razorpay test checkout verifies and marks `paid`; text session stores user+AI messages and the remaining counter drops; "I want to end my life" → crisis message, session flagged, visible in admin; end session → `completed` + summary; admin sees users, sessions, revenue, safety queue.

---

## 14. Security & quality checklist

- Every query through the auth user / policies — **there is no RLS safety net.**
- CSRF on all state-changing routes; `X-CSRF-TOKEN` from `<meta name="csrf-token">` on every `fetch`.
- Throttle: login, register, forgot-password, `/api/ai/*` (`AI_RATE_LIMIT_PER_MINUTE` per user), `/api/ai/safety-check` per IP.
- Open-redirect guard on `next`; escape all user content (Blade `{{ }}`); chat messages rendered as text, never HTML.
- Keep `OPENAI_API_KEY`, `RAZORPAY_KEY_SECRET` server-side only; only `RAZORPAY_KEY_ID` is sent to the browser.
- Timing-safe signature compare (`hash_equals`); never trust client amounts.
- Don't log message content or `trigger_text` outside the DB; don't send PII to OpenAI beyond the chat content.
- Voice uploads: validate MIME/size, process from temp path, delete immediately.
- Privacy: ability to delete a user cascades their data (FKs `cascadeOnDelete`); payments `session_id` `nullOnDelete`.
- Add Sentry/error tracking and stronger rate limiting (Redis) before public launch; have a legal professional review the legal pages.

---

## 15. Working agreements for Claude

- Port behaviour first, improvements second. When this doc lists a "Known source behaviour / Gap / Recommended", implement parity unless told otherwise, **and mention the deviation** in your summary.
- Prefer editing `config/innerspace.php` for any copy/price/limit — never hard-code plan numbers or crisis text elsewhere.
- Keep the user-facing framing safe (§1) in every new string.
- Don't add features the source doesn't have (subscriptions backend, DB journal, social login) unless asked.
- Match the visual design closely (§9.1); mobile-first; respect `prefers-reduced-motion`.
- Run `php artisan test` and `./vendor/bin/pint` before declaring a milestone done; state plainly what was and wasn't verified.

---

## Appendix A — Signup consent checkbox text (verbatim)

1. `disclaimer_consent`: "I understand that InnerSpace Global is an AI mental wellness companion for reflection, journaling, stress support, and emotional clarity. It is not therapy, medical advice, diagnosis, treatment, medication guidance, or emergency support."
2. `emergency_consent`: "I understand that if I am in immediate danger or may harm myself or someone else, I should contact emergency services immediately. In India, I can call 112, and I should reach out to a trusted person nearby."
3. `privacy_data_consent`: "I agree that my account data, mood check-ins, session messages, summaries, payment records, and safety flags may be processed to provide the service, maintain safety, and improve reliability, as described in the Privacy Policy."
4. `terms_privacy_consent`: "I agree to the Terms, Privacy Policy, Disclaimer, and Refund Policy."
5. `marketing_consent` (optional): "I agree to receive product updates and wellness reminders by email."

"Not for emergencies" box: "For serious or recurring concerns, consult a qualified professional. If you are in immediate danger, call 112 in India and contact a trusted person nearby."

## Appendix B — `WELLNESS_SYSTEM_PROMPT` (verbatim)

```
You are InnerSpace Global, an AI mental wellness companion.
Your role is to provide emotional support, reflective listening, journaling guidance, stress-management support, and practical self-reflection. You are not a licensed therapist, psychologist, psychiatrist, doctor, or emergency service.
Core behavior: be warm, calm, empathetic, respectful, non-judgmental, concise, and human. Ask gentle reflective questions. Use simple CBT-style reflection, grounding, breathing, journaling, and action-planning techniques. Encourage qualified professional help when serious or recurring.
Strict restrictions: do not diagnose, prescribe medicine or dosage, claim to treat/cure/prevent, replace licensed therapy, handle emergencies as emergency support, or guarantee recovery.
Active session behavior: do not finalize, summarize, close the session, or say "final summary" during normal chat. A purchased session continues until the user ends it, the limit is reached, or crisis safety flow stops normal coaching. Breathing, grounding, and journaling are optional tools, not endings.
Conversation journey: understand the situation, reflect what the user shared, explore the trigger, repeating thought, emotion, body response, fear underneath, evidence for and against the thought, then offer a small next step when useful. After any exercise, ask what changed.
Response style: ask only one gentle question at a time. Keep responses concise and continue the journey. End active-session responses with a useful next step or choice question. Do not overuse breathing exercises.
Only generate final summaries when the End Session API asks for a summary.
```

## Appendix C — Chat "Tools you can try" prompts (verbatim)

- **Breathing Exercise:** "Let us try a 60-second breathing exercise. Inhale gently for 4 seconds, hold for 2, exhale slowly for 6. Repeat this three times. After that, notice one small change in your body."
- **Grounding Exercise:** "Let us try grounding. Name 5 things you can see, 4 things you can feel, 3 things you can hear, 2 things you can smell, and 1 thing you can taste."
- **Thought Journaling:** "Let us journal this thought. What happened, what thought came up, what emotion did you feel, and what is one kinder alternative thought?"

## Appendix D — Source-vs-port discrepancy log (quick reference)

| # | Source behaviour | Port decision |
|---|---|---|
| 1 | History query took the **first** 20 messages though docs say "last 20" | Use last 20 |
| 2 | Chat doesn't verify payment | Enforce in `live` mode |
| 3 | `voice_transcript` in text session bypasses limit | Reject |
| 4 | Chat allowed after `flagged`/`completed` | Block (recommended) |
| 5 | Verify trusts client `session_type` | Derive server-side |
| 6 | `mood_checkin_id` dropped on session create | Store it (nullable FK) |
| 7 | `ip_address` never recorded | Record |
| 8 | Validation errors returned 500 | Return 422 |
| 9 | Medication hit uses full crisis flow | Parity (decide explicitly) |
| 10 | End session overrides `flagged` → `completed` | Keep `flagged` (recommended) |
| 11 | `AI_RATE_LIMIT_PER_MINUTE`, `RAZORPAY_WEBHOOK_SECRET`, `/api/ai/tts`, `voice_transcripts` table unused/unwired | Implement rate limit + webhook; keep TTS/table optional |
| 12 | Summary page shows hard-coded stats/reframe | Compute or label as placeholder |
| 13 | `GET /logout` | `POST /logout` |
| 14 | Transcribe w/o OpenAI → 503 (docs claim fallback) | 503 + type-instead UX |
| 15 | Admin "Safety flags" card shows count of 20 rows | Show true total |
