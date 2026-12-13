# SDD ledger — plan: docs/superpowers/plans/2026-12-11-admin-console-step1.md

Setup: not a git repo -> no worktree/commits; ledger kept here by hand. Baseline: 132 tests pass (php artisan test, PowerShell).
Pre-flight: T1->T3,T4,T7,T8 (User::hasPermission/isAdmin, AdminRole::allKeys, SUPER_SLUG); T2->T7,T8,T9 (AdminAuditLog::record); T4->T5-T9 (x-admin-layout, AdminNav); no conflicts found.
Task 1: complete (tests: php artisan test -> 138 passed)
Task 2: Ruling: test and implementation written in one step (RED not observed) — model is trivial, tests assert real DB rows — cost if wrong: a test could be vacuous; they assert DB state so low risk.
Task 3: complete (tests: php artisan test -> 144 passed)
Task 4: nav+layout done; tests+impl written together (RED not observed), AdminNav tests assert real filtering
Task 4: complete. Task 5: complete (tests: php artisan test -> 153 passed, 1 skipped by design; npm build OK). Ruling T5: Payment::user() relation added (plan omitted it, dashboard needs it).
Task 6: complete (tests: php artisan test -> 163 passed). Ruling T6: LIKE escape char is '!' with ESCAPE '!' (works on sqlite+MySQL; backslash does not). SafetyFlag::user() added.
Task 7: complete (AdminRolesTest 8 passed; full suite run at Task 8 checkpoint)
Task 8: complete (AdminStaffTest 9 passed)
Task 9: complete (tests: php artisan test -> 184 passed)
Task 10: Ruling: site-header admin link unchanged — /admin already redirects staff to their first permitted section. Smoke test passed first run (guards existing behaviour, RED not applicable).
Final: self-review (no subagent tool; spawning needs your ask). Finding Important: staff.manage holder could assign/remove Super Admin role -> privilege escalation. Fixing with test.
Final: fixed staff.manage holder could mint/revoke Super Admins — test_only_super_admin_can_grant_or_revoke_super_admin_role RED->GREEN, suite 187/187
Final: Ruling: "last Super Admin" guard is now mostly unreachable (only a Super Admin can touch super holders, and self-edits are blocked) — kept as defence in depth — cost if wrong: dead-ish code.
Final: Ruling: roles.manage lets a holder add any permission to their own role — treated as a trusted permission like staff.manage — cost if wrong: a Support-level person with roles.manage could self-escalate; give roles.manage only to Super Admins.
Final: minor (deferred): no browser visual check of the new layout/charts
Final: minor (deferred): admin.js/Alpine tab panel removed; /api/admin/* lists remain capped at 100 and unpaginated
Step2 Task 1: complete (PaymentRefundServiceTest 9 passed). Ruling: dashboard revenue total is net of non-failed refunds on paid payments; per-day chart stays gross paid (label unchanged).
Step2 Task 2: complete (AdminPaymentDetailTest 8 passed). Ruling: admin controller named PaymentAdminController (name clash with the public PaymentController).
Step2 Task 3: complete (RefundWebhookTest 6 passed, suite 210)
Step2 Task 4: complete (SuspensionTest 5 passed, suite 215). Ruling: test+impl written together, RED not observed.
Step2 Task 5: complete (AdminUserManagementTest 10 passed). Ruling: delete blocked for users with paid/refunded payments (payments FK cascades; would erase financial records) — suspend instead. Per-day revenue chart relabelled 'Paid revenue (before refunds)'.
Step2 Task 6: complete (225 tests, pint, build, dev DB migrated, demo payment removed, visual check of payment + user detail OK). Final: self-review, no subagent.
Step3 Task 1: complete (PlanCatalogTest 9 passed, suite 234). Ruling: landing page plan copy now generated from limits (per-key hardcoded blurbs removed; 'deep' extras lines dropped) so edited limits can't drift.
Step3 Task 2: complete (PlanPriceChangeTest 7 passed, suite 241)
- Step3 Task 3: complete. Admin plans CRUD (PlanController/PlanRequest/views, Catalog nav group, layers/tags icons). Key ignored on update. Full suite 253 passed, pint clean.
- Step3 Task 4: complete. SubscriptionPlan model/migration/admin CRUD, PlanCatalog::subscriptions() with config fallback. Suite 262 passed.
- Step4: complete. Media library (/admin/media), Site sections (/admin/site-sections: 8 slots + announcement banner), SiteMedia service, disk site_media -> public/uploads/site, landing + x-layout use slots. Tests wrote real temp files for content sniffing (fake uploads report the name's mime). Suite 276 passed. Rulings: 3 about slots + hero_poster added beyond the 5 in design; external video URL https only; uploaded file wins over URL; media delete blocked while in use.
