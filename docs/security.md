# Security review (Phase 5)

Scope: the whole Laravel app (web, admin, API), configuration, uploads, dependencies. Method: code review against the OWASP Top 10,
automated tests for each fix, `composer audit` (no advisories) and `npm audit --omit=dev` (0 vulnerabilities).
No critical findings remain open. Items below marked OPEN need an owner decision or work on the server.

## Findings and fixes

| # | Severity | Finding | Status |
|---|---|---|---|
| 1 | High | Ownership documents uploaded by hosts were stored on the **public** disk and reachable by URL. | FIXED: `documents` collection moved to the private `local` disk; owner downloads through an authorised route; admins use the admin panel. Test: `keeps ownership documents private...` |
| 2 | Medium | Cached guest pages could be **served to signed-in users and to pages with flash messages** (the cache profile only guarded writing, not reading). Found while testing the page cache. | FIXED: profile now controls reading and writing. Tests cover signed-in, flash, partial, API. |
| 3 | Medium | No browser hardening headers. | FIXED: nosniff, frame, referrer, permissions, COOP, HSTS (production HTTPS only) and a **report-only** CSP, on web and API, plus `.htaccess` fallbacks. |
| 4 | Medium | Admin accounts had no second factor. | FIXED: Filament authenticator-app 2FA with recovery codes (secrets encrypted). Optional in development, **mandatory in production**. |
| 5 | Medium | Public forms (enquiry, register) open to bots beyond the honeypot and throttle. | FIXED: Cloudflare Turnstile, enforced only when `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET` are set. |
| 6 | Low | Delete-my-data re-created the user (logout re-saved the deleted row). | FIXED in Phase 3, covered by a test. |
| 7 | Low | No audit trail for admin changes. | FIXED: activity log on hosts, reviews, pages, menus, banners, redirects, islands (status/featured/verified) etc., read-only viewer in the admin. |
| 8 | Low | No backups. | FIXED: daily database + uploads backup, cleanup and health monitor, failures emailed (`BACKUP_NOTIFY_EMAIL`). |
| 9 | Info | Easy to launch with debug on or sync queue. | ADDED: `php artisan app:preflight` lists what is not production-ready. |

## Checked and fine

* **AuthZ**: every host and admin route is covered by a test that another host or a normal user gets 403 (web and API). Policies on islands and enquiries; admin API behind role middleware.
* **Validation / injection**: all input goes through validation or form requests; queries use bindings (search `LIKE` is parameterised); mass assignment only ever receives validated arrays.
* **XSS**: Blade escapes output; user Markdown is rendered with HTML stripped and unsafe links off; JSON for Alpine goes through `@js`.
  The CMS "Raw HTML" block is unsanitised by design (admins only, labelled).
* **CSRF**: all web forms; htmx requests send the token header; the CSP report endpoint is the only CSRF-exempt route (rate limited, log only).
* **Uploads**: type whitelist (images jpg/png/webp, documents pdf/jpg/png), 10 MB limit, counts capped, alt text required for photos, generated file names.
* **Rate limits**: login/register/reset 10 or 5 per minute, enquiries 6 per minute (web) and 10 (API), API 60/120 per minute, partner keys custom.
* **Account enumeration**: password reset answers identically; login errors are generic.
* **Secrets**: `.env` is git-ignored and denied to the assistant; API keys are stored as SHA-256 hashes and shown once; no keys in the repo.
* **Passwords**: minimum 10 characters, bcrypt, forced change for the seeded admin.
* **Dependencies**: no known advisories (Filament pinned to 5.x, which includes the November 2026 login-enumeration fixes).

## OPEN items (decisions or server work)

1. **CSP is report-only.** Alpine needs `unsafe-eval` and inline scripts; enforce only after reviewing `storage/logs` CSP reports and moving to Alpine's CSP build.
2. **Hosts have no 2FA** (only admins). Add if hosts handle sensitive data beyond listings.
3. **Production environment must be set**: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS URL, real mail driver, queue worker/cron, Turnstile keys. Run `php artisan app:preflight` after deploying; it should print no `[FAIL]` lines.
4. **Backups stay on the same server** by default. Add an off-server disk (S3/Backblaze) in `config/backup.php` before launch.
5. **Raw HTML block** can run arbitrary scripts for anyone with admin access; keep admin accounts few and 2FA-protected.
6. Penetration test / third-party review has **not** been done.
