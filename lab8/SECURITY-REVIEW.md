# Security review 鈥?Campus Events Portal (Lab 8)

Scope: the Laravel 12 API and Blade pages, the Vue explorer, MySQL, configuration and dependencies.
Baseline: end of Lab 7 (session auth, `/api/v1`, policies, unified error envelope).

Review date: 2026-12-23. Environment: PHP 8.2.12, Laravel 12.78.0, MySQL 8.0.46, Edge 158.

## 1. Assets

| Asset | Why it matters |
| --- | --- |
| Student accounts and sessions | account takeover, registering as somebody else |
| Event records and ownership | organisers must only manage their own events |
| Registration records (name, email, attendance) | personal data; exposure or tampering |
| Organiser actions (create/update/delete) | integrity of the event catalogue |
| `APP_KEY`, DB credentials, `.env` | full application / database compromise |
| Logs and error responses | must not contain secrets, tokens or stack traces |
| Source repository | anything committed is permanent |

## 2. Entry points and trust boundaries

```
UNTRUSTED                    TRUST BOUNDARY                   TRUSTED
Browser (Blade forms)  鈹€鈹€鈻? web middleware: session, CSRF 鈹€鈹€鈻? Controllers 鈫?Policies 鈫?Services 鈹€鈹€鈻?MySQL
Browser (Vue fetch)    鈹€鈹€鈻? api group + web group         鈹€鈹€鈻? Api\V1 Controllers 鈫?Policies 鈫?Services 鈹€鈹€鈻?MySQL
Browser address bar    鈹€鈹€鈻? routes/api.php (GET public)   鈹€鈹€鈻? Api\V1 EventController 鈫?EventResource
Deployment operator    鈹€鈹€鈻? .env / env vars / CLI         鈹€鈹€鈻? config, cache, logs, backups
Composer / npm         鈹€鈹€鈻? vendor/ and node_modules       鈹€鈹€鈻? application runtime
```

| Entry point | Notes |
| --- | --- |
| `POST /login`, `POST /api/v1/login` | credentials, session creation |
| `POST /logout`, `POST /api/v1/logout` | session destruction |
| `POST /registrations` (Blade) | student self-registration |
| `POST /api/v1/events/{event}/registrations` | student self-registration (JSON) |
| `POST /api/v1/events`, `PUT/PATCH/DELETE /api/v1/events/{event}` | organiser CRUD |
| `GET /api/v1/events`, `/api/v1/events/{event}`, `/api/v1/registrations*`, `/api/v1/me` | reads |
| `GET /explorer` | Vue mount point with `data-user` / CSRF token |
| CLI: `php artisan migrate`, `db:seed` | deploy-time operations |

Default stance: deny by default at the policy layer; every controller action calls `Gate::authorize(...)`.
Blade `@can` only hides controls 鈥?it is not a control.

## 3. Rating method

Likelihood (L) and impact (I) are scored 1鈥?. Score = L 脳 I.
**High 鈮?12**, Medium 6鈥?1, Low 鈮?5. High risks must each have a control **and** an automated test.

## 4. Threat register

| ID | Threat (STRIDE) | Path 鈫?asset | L | I | Score | Priority | Control | Test |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| T01 | Stored XSS: event title / registration name rendered as HTML (Spoofing, Tampering) | event title, name 鈫?other users' browser | 3 | 4 | 12 | **High** | Blade escapes with `{{ }}` only (no `{!! !!}`); Vue mustache only, no `v-html`/`innerHTML`; CSP `script-src 'self'` (no inline scripts); inline `onsubmit` replaced by `data-confirm` listener | `SecurityTest::test_event_title_is_escaped_in_the_blade_list`, `::test_blade_views_have_no_unescaped_output_or_inline_code`, `::test_vue_templates_do_not_render_raw_html`, `EventPageTest::test_user_input_is_escaped_on_confirmation_page` |
| T02 | CSRF: forge a state-changing request with the victim's session (Spoofing) | any POST/PUT/DELETE 鈫?account actions | 3 | 4 | 12 | **High** | Laravel `ValidateCsrfToken` on web routes and on `/api/v1` (web middleware group added in `routes/api.php`); SPA sends `X-CSRF-TOKEN` from `data-csrf-token`; `SameSite=Lax` | `SecurityTest::test_api_state_changing_request_without_csrf_token_is_rejected`, `::test_web_login_form_without_csrf_token_is_rejected` (419 envelope) |
| T03 | Session fixation: attacker-set session id survives login (Spoofing) | `POST /login`, `/api/v1/login` | 2 | 4 | 8 | Medium | `session()->regenerate()` after login; `invalidate()` + `regenerateToken()` on logout | `AuthApiTest::test_login_regenerates_the_session_id`, `::test_logout_invalidates_the_session` |
| T04 | Credential stuffing / brute force on login (Spoofing) | `/login`, `/api/v1/login` 鈫?accounts | 4 | 3 | 12 | **High** | `throttle:login` = 5 attempts / minute per email+IP (`AppServiceProvider`), bcrypt hashing, identical error text for unknown email and wrong password | `SecurityTest::test_login_is_throttled_after_five_failed_attempts`, `AuthApiTest::test_wrong_password_and_unknown_email_get_the_same_message` |
| T05 | IDOR: student A reads another student's registration by changing the id (Elevation of Privilege) | `GET /api/v1/registrations/{id}` 鈫?personal data | 3 | 4 | 12 | **High** | `RegistrationPolicy::view` (owner student or event-owner organiser); index query scoped `where user_id = auth id`; registration identity taken from the session only | `SecurityTest::test_a_student_cannot_read_another_students_registration`, `AccessMatrixTest::test_another_students_registration_is_forbidden`, `::test_student_sees_only_their_own_registrations` |
| T06 | Ownership bypass: student or non-owner organiser edits/deletes an event; hidden buttons bypassed with curl (Elevation of Privilege) | `/api/v1/events/{event}`, `/events/{event}/edit` 鈫?catalogue | 3 | 5 | 15 | **High** | `EventPolicy::update/delete` = organizer **and** `event.user_id = user.id`; `EventPolicy::create` = organizer; `Gate::authorize` in every Blade and API action | `SecurityTest::test_an_organizer_cannot_update_or_delete_an_event_owned_by_another_user`, `AccessMatrixTest::test_organizer_non_owner_cannot_update_or_delete_someone_elses_event`, `::test_student_cannot_create_update_or_delete_events` |
| T07 | Mass assignment: client sends `user_id`, `id`, role or identity fields to change ownership (Tampering) | event/registration payloads | 3 | 4 | 12 | **High** | Form Requests return only `validated()` allowlisted fields; `$fillable` limited; owner and registration identity always overwritten from the session | `SecurityTest::test_mass_assignment_attempts_are_ignored_on_event_create`, `::test_registration_identity_cannot_be_tampered_with` |
| T08 | SQL / operator injection through `q`, `sort`, `direction`, `category` (Tampering) | `/api/v1/events?...` 鈫?database | 2 | 4 | 8 | Medium | Eloquent bindings; `Rule::in` allowlist for sort (`starts_at`,`title`,`capacity`), direction, category, availability, status; integer page/per_page bounds | `EventApiTest::test_sort_accepts_allowlisted_fields_and_rejects_others`, filter tests |
| T09 | Information disclosure: stack traces, SQL or secrets in API errors / logs (Information Disclosure) | any failing request 鈫?client | 3 | 4 | 12 | **High** | `ApiErrorRenderer` returns one generic 500 envelope, never the exception message; `APP_DEBUG=false` in the production template; `AuditLogger` logs only operation/user id/resource id; correlation id only | `SecurityTest::test_unexpected_errors_never_leak_exception_details`, `::test_env_example_is_a_safe_production_template` |
| T10 | Secrets in version control: `.env`, DB password in SQL/README, dumps or backups committed (Information Disclosure) | repository 鈫?credentials | 3 | 5 | 15 | **High** | `.gitignore` excludes `.env*` (except `.env.example`), dumps, backups, archives; `.env.example` placeholders only; `database/lab4-setup.sql` uses `CHANGE_ME_STRONG_PASSWORD`; local `.env` never committed | `SecurityTest::test_env_example_is_a_safe_production_template`, `::test_tracked_docs_and_setup_sql_do_not_contain_the_database_password`, plus `git status` review |
| T11 | Vulnerable dependencies (Tampering / supply chain) | Composer + npm packages | 3 | 4 | 12 | **High** | `composer audit` / `npm audit` in the release routine; lock files committed; **fixed this lab** (see 搂5) | `evidence/composer-audit-before.txt`, `evidence/composer-audit-after.txt`, `evidence/npm-audit.json` |
| T12 | Business-logic abuse: last-seat race, duplicate registration, over-capacity (Tampering) | registration endpoint | 3 | 4 | 12 | **High** | `RegistrationService`: `DB::transaction` + `lockForUpdate()`, capacity and duplicate checks, `unique(event_id,email)` in MySQL, `cascadeOnDelete` FK | `RegistrationIntegrityTest::test_the_last_seat_is_not_oversold_by_two_parallel_requests`, `::test_transaction_rolls_back_when_a_later_step_fails`, `::test_duplicate_registration_is_rejected`, `::test_registration_is_rejected_when_the_event_is_full` |
| T13 | Clickjacking / MIME sniffing / missing browser hardening (Tampering) | every response | 2 | 3 | 6 | Medium | `SecurityHeaders` middleware: CSP (default-src 'self', script-src 'self', frame-ancestors 'none', form-action 'self'), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP | `SecurityTest::test_security_headers_are_present_on_pages_and_api` |
| T14 | Demo accounts (known password `password`) created in production (Spoofing) | `php artisan db:seed --force` | 3 | 5 | 15 | **High** | `DatabaseSeeder` returns early unless `app()->environment(['local','testing'])`; deployment checklist says never seed demo data in production | `SecurityTest::test_demo_seeder_refuses_to_run_in_production` |
| T15 | Session hijack over plain HTTP / cookie theft (Spoofing, Information Disclosure) | session cookie | 2 | 5 | 10 | Medium | Production template: `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`; HTTPS + HSTS at the proxy (deployment checklist) | `SecurityTest::test_env_example_is_a_safe_production_template`; header check by curl during deployment |

## 5. Findings and fixes made in this lab

| # | Finding | Severity | Fix | Evidence |
| --- | --- | --- | --- | --- |
| F1 | `database/lab4-setup.sql` and README contained the literal development DB password | High | replaced with `CHANGE_ME_STRONG_PASSWORD`; README now says to choose a password and keep it in `.env` only; `.gitignore` hardened | `SecurityTest::test_tracked_docs_and_setup_sql_do_not_contain_the_database_password` |
| F2 | `composer audit`: **37 advisories in 11 packages** (8 high, 24 medium, 5 low) 鈥?e.g. `guzzlehttp/guzzle` (high), `symfony/http-foundation` (high), `symfony/http-kernel`, `symfony/mime` | High | `composer update` 鈫?Laravel 12.75.0 鈫?**12.78.0**, guzzle 鈫?**7.19.1**, symfony 鈫?**7.4.27**, carbon 鈫?3.16.1, commonmark 鈫?2.11.1; re-audit = **no advisories** | `evidence/composer-audit-before.txt` / `after.txt` |
| F3 | No Content-Security-Policy; inline `onsubmit="return confirm(...)"` on delete forms blocked a strict CSP | Medium | new `SecurityHeaders` middleware (CSP `script-src 'self'`); confirmation moved to `resources/js/modules/confirm.js` using `data-confirm` + `addEventListener` | `SecurityTest::test_security_headers_are_present_on_pages_and_api` |
| F4 | The generic 500 branch of `ApiErrorRenderer` had **no regression test**, and the development `.env` has `APP_DEBUG=true`, so a framework-rendered exception could have shown a trace if that branch were ever bypassed | High | the generic fallback already existed from Lab 7 — locked it with a test; production template sets `APP_DEBUG=false` | `SecurityTest::test_unexpected_errors_never_leak_exception_details`, `::test_env_example_is_a_safe_production_template` |
| F5 | `DatabaseSeeder` could create known-password demo accounts in production | High | environment guard in `DatabaseSeeder::run()` | `SecurityTest::test_demo_seeder_refuses_to_run_in_production` |
| F6 | `.env.example` was the Laravel development template (debug on, no secure-cookie / encryption flags, sqlite) | Medium | rewritten as a production template: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `DB_PASSWORD=CHANGE_ME_DB_PASSWORD` | `SecurityTest::test_env_example_is_a_safe_production_template` |

Confirmed already correct (no change needed): CSRF on `/api/v1` (added in Lab 7), session regeneration/invalidation, login throttling, policy checks, escaped output, unique constraint + transaction, error envelope.

## 6. Dependency audit record

Commands (from the project root):

```bash
composer audit --format=plain
npm audit --json
```

| Tool | Before | After |
| --- | --- | --- |
| `composer audit` | **37 advisories, 11 packages** 鈥?high 8, medium 24, low 5 | **No security vulnerability advisories found** |
| `npm audit` | 0 vulnerabilities (info 0, low 0, moderate 0, high 0, critical 0) | unchanged |

Resolution: `composer update` (within existing constraints; no application code changes were required) followed by the full test suite (56 tests before this lab's additions).

Audit outputs are stored in `evidence/composer-audit-before.txt`, `evidence/composer-audit-after.txt` and `evidence/npm-audit.json`.

## 7. Residual risks (accepted for the course prototype)

- No email verification or MFA; accounts are fictional demo accounts. Real personal data would require those, plus a password policy.
- Registration endpoint is authenticated but not separately rate-limited; the DB constraint and row lock stop abuse of capacity, not request volume. Add a `throttle:registrations` limiter before real use.
- `campus_app` has DDL rights in the local lab so `php artisan migrate` can run. Production must use a separate migration account (see `deployment-checklist.md`).
- TLS termination, HSTS, backups, log shipping and WAF are deployment concerns outside the application; they are listed in the checklist but not testable from PHPUnit.
- The database server is MySQL 8.0.46 in the lab (handbook names 8.4); no security-relevant difference for the features used.

## 8. Reproduce

```bash
php artisan test --filter=SecurityTest     # 16 security regression tests
php artisan test                          # full suite
composer audit --format=plain
npm audit
```

Raw output: `evidence/security-test-output.txt`, `evidence/test-output.txt`.
