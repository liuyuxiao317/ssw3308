# Production deployment & rollback checklist — Campus Events Portal

No real credentials appear in this file. Replace every `<placeholder>` at deploy time.
Companion document: [SECURITY-REVIEW.md](SECURITY-REVIEW.md).

## 0. Before you deploy

- [ ] Release tag reviewed: `git log --oneline -5`, `git status` clean.
- [ ] `composer audit` → no advisories; `npm audit --audit-level=high` → no high findings.
- [ ] CI / local suite green: `php artisan test` (all feature tests incl. `SecurityTest`).
- [ ] A database backup exists and a restore has been rehearsed (§7).
- [ ] Previous release artefact is kept for rollback (§9).

## 1. Environment (`APP_ENV`, `APP_DEBUG`, secrets)

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` — **never** true in production; a stack trace must not reach a client.
- [ ] `APP_KEY` generated once with `php artisan key:generate --show` and stored in the
      secret manager / server environment. Never commit it. Rotating it invalidates
      sessions and encrypted cookies.
- [ ] `APP_URL=https://<your-domain>` — used for URL generation.
- [ ] `.env` is created on the server only (not in git), owned by the deploy user,
      mode `600`. Copy the structure from `.env.example` (production template).
- [ ] `.env` contains no development values: no `APP_DEBUG=true`, no sqlite, no
      `SESSION_DRIVER=file` (production uses `database`, or Redis if available).
- [ ] `LOG_CHANNEL=stack`, `LOG_STACK=daily`, `LOG_LEVEL=warning`; logs outside the web root.
- [ ] `BCRYPT_ROUNDS` left at the framework default (12) or higher.

## 2. HTTPS, proxies and hosts

- [ ] TLS 1.2+ on the load balancer; HTTP → HTTPS redirect.
- [ ] HSTS at the proxy (e.g. `Strict-Transport-Security: max-age=31536000; includeSubDomains`)
      after HTTPS is proven.
- [ ] `TrustProxies` limited to the load balancer's own addresses — never `*`.
      (Laravel reads the forwarded headers only from trusted proxies; the framework
      version is ≥ 12.77 so the forwarded-prefix advisories are fixed.)
- [ ] Host header / allowed hostnames enforced at the web server; `APP_URL` matches.
- [ ] Only `public/` is the document root; `storage/`, `vendor/`, `.env` are not reachable.
- [ ] `php artisan storage:link` only if public storage is actually used.

## 3. Secure cookies and sessions

- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_HTTP_ONLY=true`
- [ ] `SESSION_SAME_SITE=lax`
- [ ] `SESSION_ENCRYPT=true`
- [ ] `SESSION_DRIVER=database` (tables exist after `php artisan migrate --force`)
      or a shared cache store.
- [ ] Verify with `curl -I https://<domain>/login` that the `Set-Cookie` line contains
      `Secure; HttpOnly; SameSite=Lax`.

## 4. Least-privilege MySQL account

The local lab script `database/lab4-setup.sql` grants DDL to the same user because
`php artisan migrate` runs as that user during the course. **Production must split it:**

```sql
-- run as a DBA once, with your own strong passwords in a secret manager
CREATE USER 'campus_migrate'@'<db-host>' IDENTIFIED BY '<placeholder>';
GRANT ALL PRIVILEGES ON `campus_events`.* TO 'campus_migrate'@'<db-host>';

CREATE USER 'campus_app'@'<app-host>' IDENTIFIED BY '<placeholder>';
GRANT SELECT, INSERT, UPDATE, DELETE ON `campus_events`.* TO 'campus_app'@'<app-host>';
```

- [ ] Runtime `.env` uses `campus_app`: **DML only** — no CREATE / ALTER / DROP / GRANT.
- [ ] Migration runs use `campus_migrate` (separate `.env` value for the deploy step only).
- [ ] MySQL port is not reachable from the internet; TLS to the DB where supported.
- [ ] `campus_app` has no access to `campus_events_test` in production.
- [ ] No `root` account in any application config.

## 5. Build, migrate, warm the caches

```bash
# maintenance mode while files change
php artisan down --retry=30

composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

php artisan up
```

- [ ] `public/build/manifest.json` exists after `npm run build`.
- [ ] Migrations run with `--force` only after a backup; **never** run
      `migrate:fresh` / `db:wipe` in production.
- [ ] Seeders are **not** run in production. `DatabaseSeeder` already refuses
      (`app()->environment(['local','testing'])` guard).
- [ ] Queue worker restarted after deploy (`php artisan queue:restart`), scheduler cron active.
- [ ] OPcache invalidated (PHP-FPM reload).

## 6. Post-deploy smoke checks

- [ ] `GET /` → 200, styles and scripts load.
- [ ] Response headers: `curl -I https://<domain>/` shows
      `Content-Security-Policy` (script-src 'self'), `X-Content-Type-Options: nosniff`,
      `X-Frame-Options: DENY`, `Referrer-Policy`.
- [ ] Browser console has no CSP violation on `/`, `/explorer`, `/events/{id}`;
      the delete confirmation dialog (`data-confirm`) still appears for an organiser.
- [ ] Login / logout works; `POST /api/v1/events` without a session → **401** JSON envelope.
- [ ] `POST /api/v1/login` without `X-CSRF-TOKEN` → **419** `csrf_token_mismatch`.
- [ ] A student account receives **403** on `/events/1/edit`.
- [ ] `APP_DEBUG=false` check: request an unknown API route → JSON envelope, no trace.

## 7. Backups and restore

- [ ] Nightly `mysqldump --single-transaction --routines --triggers` (or managed backup),
      encrypted at rest, copied off-site, retention agreed.
- [ ] Only the `campus_events` schema; **not** in the git repository, not on the web root.
- [ ] Restore rehearsal: restore into a scratch database, point a staging copy at it,
      run the smoke checks above.
- [ ] Restore procedure documented with the actual commands and verified by more than one person.

## 8. Logging and monitoring

- [ ] `LOG_LEVEL=warning`, daily rotation, retention policy.
- [ ] Audit lines (`auth.login`, `event.created`, …) ship to the central log store;
      they contain operation, user id, resource id and correlation id only — no
      passwords, tokens, session ids or request bodies.
- [ ] Alerts on 5xx rate, login 429 rate, disk space, failed backups.
- [ ] Access to logs is least-privilege.
- [ ] `storage/`, `bootstrap/cache/`, `.env` are outside the repository (`.gitignore`).

## 9. Rollback plan

1. **Hot-fix config only?** revert the env change, `php artisan config:cache`, reload FPM.
2. **Bad application release:**
   - `php artisan down --retry=30`
   - check out the previous release tag (or switch the symlink to the previous release dir)
   - `composer install --no-dev --optimize-autoloader`
   - `npm ci && npm run build` (or restore the previous `public/build`)
   - `php artisan config:clear && php artisan route:clear && php artisan view:clear`
   - only if the release added a backwards-incompatible migration:
     `php artisan migrate:rollback --step=<n> --force` **after** the backup exists;
     never roll back a migration that dropped or rewrote data without restoring the backup
   - `php artisan up`
   - run the §6 smoke checks and check the error log.
3. **Data incident:** stop writes, restore the last good encrypted dump into a
   scratch schema, verify, then swap; record what was lost in the incident log.
4. **Secret exposure:** rotate DB password and `APP_KEY` (all sessions invalidated),
   revoke tokens, remove the leaked data, review logs.

## 10. Release notes

- [ ] `README.md`, `SECURITY-REVIEW.md` and this checklist are part of the release.
- [ ] Demo accounts are never seeded in production
      (`student.a@example.test`, `organizer.one@example.test`, password `password` are
      fictional **local** accounts only).
- [ ] Local/dev credentials seen in lab files (`database/lab4-setup.sql`,
      `.env.example`) are placeholders (`CHANGE_ME_*`) and must be replaced on the server.
