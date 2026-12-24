# HANDOFF

## Current state (20 December 2026)
Live on Hostinger. 336 imported listings are public; broker permission is still being collected.

**Working notes**
- Local PHP: `C:/Users/user/php85`. Full tests: `php -d memory_limit=2G vendor/bin/pest --compact` (5 to 10 minutes).
- Deploy from a clean `main`: `bash scripts/deploy.sh` (about 30 minutes; packages `git archive HEAD`, so do not edit until it says "Installing production PHP packages"). Run `npm run build` and commit `public/build` first.
- SQLite locally is looser than MySQL live: column lengths (`pages.kind` is 10) and bound numbers compared as text have both caused bugs.
- A signed URL uses the request key `signature`; do not name a form field that.
- Live sitemap: `public_html/sitemap.xml` is a symlink to `laravel/public/sitemap.xml`.

**Built since the phases** (main places)
- Broker mail and inbox: `app/Actions/Mail`, Filament `MailMessages`; private broker page `/broker/{host}` and buyer page `/deal/{deal}` (signed links).
- Scheduled: `mail:fetch`, `brokers:chase` (follow-ups, monthly check, monthly report, hides listings unconfirmed 90 days), `summary:weekly`, description translation. See `routes/console.php`.
- Editable in Site settings: email templates, agreement text, call booking times.
- Ownership guide: page `can-foreigners-buy-an-island`; translations are pages of kind `language`, slug ending `--es` and so on.
- Currency and ha/acres follow the visitor; `?lang=xx` is each language's address.

**Open, needs the owner**
- Written broker permission; lawyer review of terms, privacy, guide and agreement; native check of translations.
- Off-site backup keys (`BACKUP_S3_*`, `BACKUP_OFFSITE=true`); WhatsApp alerts need a paid service.

## Build history
- Current phase: Phase 2 done (core slice), awaiting review. Next: nothing planned (all six phases done); see 'Before launch' below.
- Stack as built: Laravel 13.48, **Filament 5.12** (not 3: Filament 3's Spatie plugins don't support Laravel 13), **PHP 8.4** (spatie packages need it; confirm Hostinger plan offers 8.4), Livewire 4, Tailwind 4 (Vite), Pest 4. Translatable admin plugin = `lara-zeus/spatie-translatable` (installed, not yet wired into forms; Island form edits `title.en` etc).
- Done: migrations (all data-model tables in `2026_12_17_120000_create_marketplace_tables.php`), models, policies (AdminPolicy base; IslandPolicy scopes hosts to own islands), factories, seeders (roles, admin, 10 countries, 30 demo islands, 3 hosts, 5 users, FAQs, testimonials), `php artisan demo:purge`, Filament panel `/admin` (Island/Host/User/Enquiry/Country resources, Island tabs + approve/reject/feature actions, SiteSettings page), forced password change for the seeded admin, base layout + Blade components + design system, cookie banner, 14 Pest tests passing.
- Decisions: SQLite local, MySQL prod. Roles only (no granular permissions yet). Demo islands have no photos yet (gradient placeholders to come in Phase 2). `public/build` is committed (removed from .gitignore). Local PHP: `C:\Users\user\php84` on PATH.
- Known gaps / next: wire lara-zeus translatable switcher; Pages/Menus/Banners/Faqs/Testimonials/Reviews/Redirects/ScrapeQueue admin resources are Phase 4/6; FX rates in SiteSettings are placeholder values; Boost + 12 wshobson plugins + caveman installed (user scope).
- Admin login: admin@theuniqueisland.com — password printed once by `php artisan migrate:fresh --seed`; must change on first login.

## Phase 2 (public site)
- Done: `SearchIslands` action (shared with future API), home (sections ordered by SiteSettings), `/islands` `/buy` `/rent` (filters in URL, grid/map toggle, htmx infinite scroll), `/island/{slug}` (gallery+GLightbox, Buy/Rent cards, Flatpickr + price estimate, ownership warning, Leaflet map, similar, reviews, JSON-LD, report, WhatsApp, share), favourites (htmx heart), compare (max 3, localStorage), hosts directory/profile, FAQ/About/Contact/Terms/Privacy (terms+privacy are DRAFT text), 404, currency switcher (session, FX from settings), enquiry/booking request (spatie honeypot, throttle, queued mail to host + admin, saved in enquiries), simple register/login/logout, sitemap command (daily) + robots.txt. 24 Pest tests pass.
- Gap-fill (also done): password reset, Google login (routes appear only when GOOGLE_CLIENT_ID/SECRET set in .env), saved searches + daily email alerts (`searches:alert`, scheduled), "Near you" strip (geolocation on click), Guides (3 seeded incl. Philippines; legal text is general info, not advice), locale switcher (structure only: `config('app.supported_locales')` = ['en']; add codes + translations to enable), hero parallax + optional `hero_video` setting, map markers for all matches (cap 500), generated gradient demo photos with WebP conversions. 30 Pest tests pass.
- Still open: no real translations; Terms/Privacy are draft text; demo photos are flat gradients (not real images); `public/storage` symlink must be created on each machine (`php artisan storage:link`); public disk URL is relative (`/storage`).
- Notes: queue = database; run `php artisan queue:work` locally to send enquiry mail (mailer defaults to log).

## Phase 3 (host & user dashboards) - done, 44 Pest tests pass
- Become-a-host: `/host/become` application (ID/licence on the private `local` disk), pending -> admin approves in Filament Hosts (grants `host` role, emails host, sets verified). `EnsureHost` middleware (`host` alias) guards `/host/*`.
- Host dashboard `/host`: stats, my islands with edit / pause / resume / mark sold, plan badge. Enquiry inbox `/host/enquiries` (new/contacted/completed/closed). Availability calendar per island (blocked dates hide the island from date searches).
- Listing wizard (6 steps, one route each, draft saved per step): Basics + Leaflet pin, Details + amenities, Media (drag-drop, alt text required, min 5 photos, docs, video URL), Pricing, Description (+ template text), Review (checklist, readiness errors) -> status `pending`. Admin approve/reject (Filament table + bulk) notifies the host by queued mail.
- User dashboard `/account`: favourites, saved searches, my enquiries, profile (country/currency/locale), delete-my-data (password confirmed; removes host + listings, keeps enquiries anonymised).
- Reviews: only guests with a `completed` enquiry, once per island, land as `pending`; moderated in Filament Reviews.
- Policies: IslandPolicy/EnquiryPolicy scope hosts to own records; every host route has an authz test.
- Fixed along the way: base Controller uses AuthorizesRequests; delete-account order (log out first, otherwise logout re-saved and resurrected the user); Filament closure params must be named `$query`/`$search`.
- Not done: no host reply-to-enquiry from the dashboard; plan is a label only; admin is not emailed when a listing is submitted (visible in Filament Islands, status filter); photo upload step not exercised in a real browser (covered by feature tests only).

## Phase 4 (CMS & API) - done, 74 Pest tests pass
- CMS (Filament, group "Content"): Pages with a block builder (Hero, Heading, Text/Markdown, Bullet list, Image+Text, Island grid, Country tiles, FAQ, CTA, Testimonials, Stats, Raw HTML), Menus (header/footer, drag-sort repeater, cached, fall back to built-in links), Banners (top bar or popup, schedule, per-path targeting, dismissible), FAQs (reorderable), Testimonials, Redirects (applied on 404, GET only), Site settings (colours, logo, favicon, hero video, home section order). A page with slug `home` is rendered by the home page "blocks" section; a published CMS page with slug `about` etc. overrides the built-in page. Public URL for a page is `/{slug}` (route is last, so it cannot shadow real routes). Guides are pages with kind=guide and use the same blocks.
- API `/api/v1` (65 routes): public (islands search with the shared `SearchIslands` action + near/radius, island, similar, availability, countries, hosts, pages, guides, settings/public, POST enquiries), auth (register, login, logout, forgot/reset, social = Google token, needs GOOGLE_* in .env), me, favourites, saved searches, my enquiries/reviews, post review, host (island CRUD, submit, status, media, availability, enquiries, stats), admin (moderation of islands and hosts, users, pages, banners, settings). Bearer tokens via Sanctum.
- Cross-cutting: uniform error JSON `{error:{code,message,details}}`; limits 60/min anon (IP), 120/min signed in, or a partner key's own limit (`X-API-Key`; keys are hashed, shown once in Filament, rotate action); ETag + `Cache-Control: public, max-age=60` on public GETs (304 supported), `no-store` when signed in; CORS for `api/*` (origins via `CORS_ALLOWED_ORIGINS`, default `*`, bearer tokens only, no cookies).
- Docs: Scramble at `/docs/api` and `/docs/api.json` (open outside production, admins only in production via the `viewApiDocs` gate). OpenAPI exported to `docs/openapi.json` (`php artisan scramble:export`; re-run after API changes). Import it into Postman/Insomnia for a collection.
- Gotchas learned: spatie `throttle` middleware is priority-sorted ahead of custom middleware, so `ApiKeyAuth` is prepended in `bootstrap/app.php`; on public API routes use `$request->user('sanctum')`; in tests call `app('auth')->forgetGuards()` when switching bearer users; CLI memory_limit raised to 512M for the full suite (php.ini at C:\Users\user\php84).
- Not done: theme fonts (only Playfair/Inter are self-hosted, so no font picker); per-key usage stats beyond last_used_at; no Postman collection file (OpenAPI only); partner keys are not scoped to endpoints; island media DELETE returns 204 even if file removal is queued; admin API has no user write endpoints; Raw HTML block is unsanitised (admins only).

## Phase 5 (polish, performance, security) - done, 91 Pest tests pass
- Reports: `docs/perf.md` (Lighthouse mobile 98-100 perf, 100 a11y/best-practices/SEO on home/listing/island WITH gzip + long cache as `.htaccess` provides; 82-95 without compression on the PHP dev server; ~170 KB/page; not measured on Hostinger) and `docs/security.md` (findings, fixes, open items).
- Guest page cache: `App\Support\GuestPageCache` + dedicated `pages` cache store; flushed by `App\Support\PageCache::flush()` on any content save (note: `ResponseCache::clear()` did NOT work, use the helper; `php artisan responsecache:clear` is also ineffective). Disabled in tests via phpunit.xml. View counts via POST beacon. Infinite scroll uses `?partial=1` (HX headers are not in the cache key).
- Security: private ownership documents (local disk + authorised download), SecurityHeaders middleware + report-only CSP (`/csp-report`), `.htaccess` hardening/compression/caching, admin 2FA (Filament app auth; mandatory when APP_ENV=production, new user columns), Turnstile (env-gated), `php artisan app:preflight`.
- A11y/UX: contrast-safe tokens (`text-teal-ink`, `bg-teal-ink`, `text-gold-ink`; raw teal/gold fail AA on light backgrounds, tested), focus ring, 44px targets, aria-pressed, card heading levels, sticky mobile CTA, heart pop, view transitions, hero CSS fade, lazy Leaflet/lightbox/flatpickr.
- Backups (spatie): daily clean/run/monitor scheduled, includes `storage/app` + DB, alerts only on failure. Activity log on admin-managed models + read-only Filament viewer (v5 stores diffs in `attribute_changes`). GDPR: JSON data export (`/account/export`), delete-my-data, consent-gated analytics (GA only after accept), fuller privacy page (still draft for legal review). SEO: RealEstateListing JSON-LD with Place/GeoCoordinates/breadcrumb, hreflang + x-default, og:image fallback to logo, sitemap with countries/guides/CMS pages.
- Local dev notes: CLI memory_limit is 512M in `C:\Users\user\php84\php.ini`. Never leave `php artisan optimize` caches or APP_ENV=production env vars set in your shell (I cleared them).
- Not done: CSP enforcing; host 2FA; off-server backups; Lighthouse on real host; penetration test; 1280px not separately QA'd.

## Phase 6 (tools & launch) - done, 105 Pest tests + 11 Python tests pass
- Island import/export (Admin -> Islands -> Import / export): `App\Support\IslandImporter` (CSV/XLSX, check-only mode, drafts only, duplicate detection by normalised title+country or country+~1 km, row report as downloadable CSV via signed admin route `admin.import-report`), `IslandsExport`, template download.
- Leads: `scrapers/` Python tool (requests + bs4 + defusedxml, venv in `scrapers/.venv`, gitignored): approved-sites allowlist, hard blocklist (onepropertee.com, mondinion.com), robots.txt, 2 s delay, UA with contact email, paywall skip, facts-only CSV. 11 unittest tests against a local server. It has NOT been run against the real sites (URL patterns in `scrapers/sites.py` are guesses; read scrapers/README.md before the first run). Admin -> Leads imports `leads.csv` (`App\Support\LeadImporter`: only allowlisted hosts, facts only), outreach text modal (you send it yourself), status workflow. Leads never reach the public site (tested).
- Launch: `DEPLOY.md` (non-developer guide: plan check, PHP 8.4, DB, layout with symlink or copied public_html, .env, commands, cron, SMTP/SPF/DKIM/DMARC, Cloudflare, Search Console, go-live checklist, troubleshooting), `.env.production.example`, `scripts/deploy.sh` (tests, local build, committed code only, composer --no-dev in a temp copy, scp, remote maintenance mode/migrate/optimize/queue restart/page-cache flush, never touches .env or storage; `DRY_RUN=1` builds without connecting), `scripts/public_html_index.php`, `.htaccess` https+www redirect for theuniqueisland.com only, scheduler now also runs `queue:work --stop-when-empty` (one cron line), `php artisan app:flush-page-cache`. README.md rewritten (setup, admin guide, import, scraper, API, backups, launch checklist, troubleshooting); START_HERE.md is now a pointer.
- DEPLOYMENT CAVEAT: the app needs PHP 8.4 (composer.json `^8.4`). The original brief assumed 8.2/8.3; confirm the Hostinger plan offers 8.4 before anything else.
- Before launch (owner): confirm PHP 8.4 + SSH + cron on the plan; fill `.env`; run `app:preflight`; change admin password + set up 2FA; `demo:purge`; real Terms/Privacy pages; update FX rates; off-server backups; review robots.txt/terms of source sites before any scraper run; run Lighthouse on the live URL.
- Not done / not verified: real deployment to Hostinger (never run), the scraper against real sites, `deploy.sh` upload step (only DRY_RUN build verified), Cloudflare/Search Console steps are instructions only, newsletter section is not implemented (not in home_sections), the kit's `/review` and `/perf` slash commands were not re-run (tests, composer/npm audit and the Phase 5 Lighthouse report were used instead).

## Phase 6 wrap-up notes
- `scripts/deploy.sh` DRY_RUN verified end to end on this Windows machine (Git Bash + PHP 8.4): clean-tree check, npm ci + build, `git archive HEAD`, `composer install --no-dev`, tar into a separate folder, package about 20 MB with no .env, tests, scrapers, node_modules, logs, sqlite or dev packages (the only 'tests' paths are inside the third-party phpoffice/wmf package). The upload and remote steps were NOT run (no server). Windows needs `COMPOSER_CMD="php /c/path/composer.phar"` and PHP 8.4 first on PATH; it takes about 15 minutes locally (Composer is slow here).
- Gotchas fixed on the way: the archive was written inside the folder being packed; `COMPOSER` is Composer's own env var (use COMPOSER_CMD); the committed `public/build` changed on every build because Tailwind scanned compiled views and the previous build output, so `resources/css/app.css` now uses `@import 'tailwindcss' source(none)` plus explicit `@source '../views'` and `'../js'` (builds are reproducible; CSS shrank from 97 to 73 KB). After changing views or JS, run `npm run build` and commit `public/build` (deploy.sh refuses to run with uncommitted changes).
- Local speed: OPcache was disabled in the local PHP 8.4 (`C:\Users\user\php84\php.ini`); enabling it (and `PHP_CLI_SERVER_WORKERS=4` for `php artisan serve`) cut uncached page time from 1.4-4.4 s to about 0.25 s.
- The v1.0.0 tag was moved forward to the final commit (local only, never pushed).

## Post-1.0 improvement round (design review) - 122 Pest tests + 11 Python tests pass
- Backlog of 50 items with status: `docs/improvements.md` (17 done, 33 open; "before launch" = items 14, 15, 16, 34, 47). Module map and rules for new code: `docs/architecture.md`.
- Deep modules added (one rule, one place; controllers are thin adapters): `SubmitEnquiry` (+ visitor receipt `EnquiryConfirmation`), `SubmitReview` + `ReviewEligibility`, `ChangeIslandStatus` (+ `IllegalStatusChange`), `SubmitForReview` (+ `IslandNotReady`, admin email `ListingSubmitted`), `ReviewHostApplication`, `SearchIslands::rules()`, `IslandVocab`.
- Bug fixed by the refactor: admin BULK approve used to set drafts/sold/rejected listings live; now only pending listings are moderated and the rest are skipped and reported. Behaviour change: the website can no longer send a live listing back to pending via the review step (matches the API).
- Also: noindex (header + meta) on private/utility pages, standalone branded 403/419/429/500/503 pages, favicon.svg + site.webmanifest + theme-color, composer scripts (`lint`, `fix`, `check`), `.github/workflows/ci.yml` (never run: no remote), removed unused packages (intervention/image, spatie/laravel-query-builder, lara-zeus/spatie-translatable), `ProductionSeeder` (DEPLOY.md now uses it), daily log files in `.env.production.example`.
- Gotchas: Python edits on Windows convert LF to CRLF in the working tree (git normalises via .gitattributes `eol=lf`; tests that read files should strip `\r`); a Blade `@include(..., 'text with an apostrophe')` inside single quotes breaks the include (use plain wording); in Livewire tests `callTableAction`/modals do not render modal text, assert via view render instead.
- `v1.0.0` still points at the Phase 6 wrap-up commit; these changes come after it (a `v1.1.0` tag would be the natural next one, not created).

## Second improvement round - 130 Pest tests pass
- Done from `docs/improvements.md`: 11 (`AttachIslandMedia`), 12 (`ExportAccountData`, `DeleteAccount`, API `/me/export` + `DELETE /me`), 17 (listing expiry: `config/marketplace.php`, `islands:expire` daily 03:00, `expiry_warned_at` column, host Renew button, `ChangeIslandStatus::renew/canRenew`), 21 (`DuplicateIsland` + admin action), 23 (`Island::withRating()` scope, stars on cards, aggregateRating), 50 (`queue:failed-digest` daily 08:30). 23 of 50 done, 27 open.
- Gotchas: `getMedia()` caches the media list on the model, so count media with a query right after adding files; `replicate()` leaves excluded fields null in memory, `refresh()` to load DB defaults; Carbon 3 `diffInDays` is signed (call it on the earlier date).
- Existing data: listings approved before this round have no `expires_at` and never expire. Set it in the admin or with a one-off query if you want them to.

## Design system pass - 136 Pest tests pass
- `docs/design-system.md`: three token layers (primitive in `:root`, semantic in `@theme inline`, component classes in `@layer components`), rules for templates, how to add tokens, what dark mode would need, known gaps.
- Replaced ~129 pasted input styles with `.field` and ~19 pasted message styles with `.alert .alert-success/.alert-error`; red is now the semantic `danger` token (`text-danger`, `bg-danger-surface`) and success is `success`/`success-surface`. No raw Tailwind colour scales or hex values remain in views (admin modal and the standalone error page are exempt).
- `tests/Feature/DesignSystemTest.php` enforces it: tokens exist, no raw colours in templates, component classes used instead of repeated utilities, feedback colours pass contrast, the doc matches the CSS.
- Not done (listed in the doc): semantic surface/text tokens to replace `bg-white`/`text-navy` before any dark mode, a living style-guide page, aligning the Filament admin theme.
- Review findings from the two-axis code review (standards + spec vs v1.0.0) are NOT fixed yet: receipt email abuse vector, admin Status dropdown bypassing approval/expiry, `each()` in ExpireListings, review module calling abort(), missing tests for AttachIslandMedia and /me endpoints, stale docs/architecture.md.

## Code-review fixes - 147 Pest tests pass
Fixed from the two-axis review of v1.0.0..HEAD:
- Receipt email: only to a signed-in person at their own address (case-insensitive), no quoting of their message; anonymous visitors get none (was a way to mail strangers).
- Admin edit form: Status is read-only; Approve / Reject / **Change status** (host rules) are the only ways, so approval and expiry always apply. Docblock now true.
- `ExpireListings` uses `chunkById` (was `each()`, which skips rows past 1000 when the filtered column changes); tested with 440 rows.
- `ChangeIslandStatus`: `renew` enforces the window for the API too; a paused listing past its date cannot be resumed; new `hostActionsFor()`.
- Modules no longer call `abort()`: `ReviewEligibility::orFail()` throws `ReviewNotAllowed`; `bootstrap/app.php` maps `IllegalStatusChange` (409) and `ReviewNotAllowed` (403/409) once; API controllers lost their own try/catch.
- Tests added for AttachIslandMedia (limits, alt rules), `/me/export` (no-store, only my data), `DELETE /me` (password, tokens, host data), renew window, admin Change status, ratings on all card sources.
- Ratings now also on host profile, favourites and island-grid blocks. `public/sitemap.xml` is generated and no longer tracked (gitignored).
- `docs/architecture.md` and `docs/improvements.md` brought up to date. Social-login users must set a password (forgot-password flow) before `DELETE /me`.
- Not done from the review: a status enum for the repeated status strings, the wizard's leftover `readiness()` wrapper, return types on older controller methods, `Island::ownerUser()` helper for the `host?->user?->` chain, inline comments vs doc blocks (minor).

## Launch features round - 164 Pest tests pass
Built from the backlog (before-launch items 14, 15, 16, 47) plus a newsletter:
- `/health` + `HealthCheck` + `Schedule::call` heartbeat each minute. Point an uptime monitor at it (see DEPLOY.md section 9). Missing heartbeat = failure in production only.
- Admin dashboard: `SiteOverview`, `EnquiriesChart`, `ListingsByStatusChart`, `WaitingForReview` (default Filament widgets removed).
- `rejection_reason` on islands. `ChangeIslandStatus::reject(island, reason)` requires 5+ characters; emailed and shown on the host dashboard; cleared on approval. Admin row/bulk reject and the API ask for it.
- `UpdateIslandDetails`: ownership_type, lease_years, country_code, lat, lng, area_ha, listing_type changes on a live or paused listing send it to `pending` and notify admins (`ListingSubmitted` now takes an optional note). The wizard flashes a message.
- Newsletter: footer form with double opt-in (`Subscribe`), signed confirm/unsubscribe links, admin list with CSV export and erasure, privacy page text. **There is no way to send a newsletter yet** (roadmap item 32); only collection is built.
- New migration `2026_12_18_090000` (rejection_reason, newsletter_subscribers). Run `php artisan migrate` on any other machine.
- `docs/roadmap.md` holds 50 new product ideas (4 marked done). Only backlog item 34 (off-server backups) is left from the before-launch group.

## Off-server backups - 171 Pest tests pass
- Added `league/flysystem-aws-s3-v3` (the only way to talk to S3-compatible storage; needed for this feature). New disk `offsite` in `config/filesystems.php`, env vars `BACKUP_S3_*`, switch `BACKUP_OFFSITE`, archive password `BACKUP_ARCHIVE_PASSWORD` (see `.env.example`).
- `config/backup.php`: destination and monitor disks are `local` + `offsite` when enabled; `continue_on_failure` is now true. Backups include `storage/app` only (photos, private ownership documents), never `.env`.
- `HealthCheck` has a `backup` check on every destination (36 h; missing is a failure only in production, so run `php artisan backup:run` once after deploying). `app:preflight` fails until backups go offsite and are encrypted.
- **Verified here:** a files-only backup creates a zip and `backup:list` is healthy; `/health` reports it; 7 new tests (`tests/Feature/BackupTest.php`).
- **Not verified:** an actual upload to a bucket (no credentials), and a database dump: `sqlite3` is not installed on this PC, and on Hostinger `mysqldump` must exist (check with `which mysqldump` over SSH; if missing, set `dump.dump_binary_path` in `config/database.php`).
- DEPLOY.md section 12b has the setup steps and the restore drill. Every before-launch backlog item is now done in code.

## Roadmap round - trust, visitors, hosts, operations (208 Pest tests pass)
New migrations: `2026_12_19_100000` (verification, verified_at), `2026_12_20_100000` (price history, alert frequency), `2026_12_21_100000` (enquiry replies, reply templates), `2026_12_22_100000` (newsletter campaigns) and a settings migration (`site.fx_updated_at`). Run `php artisan migrate` elsewhere.
- **Trust:** `is_verified` is now computed from `verification` (list of ticked checks) in `Island::booted()`; never set it by hand. `EnquiryScreening` holds suspicious enquiries (`status = flagged`) for admin release; `type = report` goes to the admin only. `Enquiry::visibleToHost()` and `EnquiryPolicy` keep reports and held messages away from hosts. `ListingRisk` flags appear on the form, the widget and the review email. Page `/how-we-verify`.
- **Visitors:** `island_price_changes` + `scopeForCards()` (rating and price cut in one query); price per hectare and `ppha_asc` sort; `NotifyInstantSearchMatches` job (fires when an island goes live; the daily command now only does `alert_frequency = daily`); compare up to 4; `/islands/type/{type}` and `/buy/under/{amount}` pages (also in the sitemap); recently viewed is browser-only (localStorage) so cached pages stay shareable.
- **Hosts:** `ReplyToEnquiry` (host address shared only when ticked), reply templates (max 20), response-time badge, `ListingQuality`, getting-started checklist, iCal feed `/island/{slug}/availability.ics`, signed one-click renew (`host.renew-link`), `OrderIslandPhotos`.
- **Operations:** `ExchangeRates` + `rates:update` (daily, guards against bad data), `SendNewsletter` + admin page (test first; staggered), audit-log CSV export, moderator role + role picker on the user screen (super admin only), `data:prune`.
- **Needs you:** none of these need accounts, but the rate feed is a third-party free service (open.er-api.com): check its terms still suit you and that Hostinger allows outgoing HTTPS requests (`php artisan rates:update` on the server).
- **Skipped on purpose** (need a decision, an account, or legal text): lawyer/surveyor directory, per-country checklist PDFs, country guides beyond the three seeded, identity-check provider, paid plans, Sentry, Larastan/Playwright (new dev dependencies), auto-translate, extra languages, referral links, map clustering (needs a library), a staging site.

## Possible-items round (235 Pest tests pass)
New migrations: `2026_12_23_100000` (airport, access, climate, document dates), `2026_12_24_100000` (questions, shortlists, referral), `2026_12_24_110000` (calendar feeds). Run `php artisan migrate` elsewhere. `pragmarx/google2fa` and `chillerlan/php-qrcode` are now declared in composer.json (they were already installed through Filament).
- **Host and account two-factor:** `TwoFactor` + `TwoFactorController` (`/account/security`, `/two-factor`). Same columns as the admin panel's app authentication. Password or Google sign-in parks the login in the session for ten minutes until a code is entered; codes cannot be replayed; recovery codes work once. Optional: nothing forces hosts to turn it on.
- **Q&A:** `AskQuestion`: a question stays private until the host answers; links and scam wording are stored `hidden` silently. There is no admin screen for questions yet.
- **Calendar import:** `CalendarImporter` fetches host-supplied https links, so it checks them hard (public IPs only, pinned connection, no redirects, 2 MB cap). Hourly `calendar:sync`. Imported dates are marked with `feed_id` and recreated on every sync.
- **Other:** `VideoEmbed` (click to load), `documents:remind`, shareable shortlists (`/shortlist/{code}`), referral codes (`users.referral_code`, `hosts.referred_by`), host bulk import (50 rows, drafts only), FAQ and breadcrumb JSON-LD.
- **Not built, on purpose:** printable comparison PDF, share images per island (needs a font and image library), map clustering, blog, extra languages, country guides, paid plans, Sentry/Larastan/Playwright, staging, per-day view statistics.

## Last open items (241 Pest tests pass, Larastan level 1 clean)
- **Map clustering** in `resources/js/app.js` (`cluster()`): islands within 56 screen pixels become one numbered circle. Checked in the browser (30 islands: 8 clusters, 3 singles).
- **Print or save as PDF** on comparisons (`@media print` in `app.css`).
- **News:** CMS page kind `news` -> `/news`, `/news/{slug}` (NewsArticle data, sitemap, footer link when any exist).
- **Plausible option:** `plausible_domain` setting; script loads with no banner. CSP (report-only) allows plausible.io.
- **Admin Questions screen** for admins and moderators (take off the page, delete).
- **Static analysis:** `phpstan.neon` (level 1), `composer analyse`, part of `composer check` and CI. Fixed the one real finding (return type on `Country::islands()`).
- **Still open:** identity provider, paid plans, auto-translate, extra languages, country guides, per-island share image, draw-an-area search, Sentry, staging site, Playwright. All need a decision, an account, content or a new tool.

## More features round (264 Pest tests pass, Larastan level 1 clean)
New migrations: `2026_12_26_100000` (favourite notes and price-alert stamp, `users.price_alerts`, enquiry offers), `2026_12_27_100000` (`island_view_days`). Run `php artisan migrate` elsewhere.
- **Discovery:** `Valuation` (indicative range from similar live listings; at least 5 comparables, never presented as an appraisal; cached one hour per country/currency/type), airport-distance filter (`max_airport_km`, also in the API), draw-an-area search (`bbox` = south,west,north,east; "Search this area" on the map), country pages `/countries` and `/countries/{code}` (stats from live data, in the sitemap), `Recommendations` (from favourites only).
- **Buyers:** private notes on favourites, `NotifyPriceDrop` (>=1% cut, one email per person per island per week, opt out on the favourites page), `offer` enquiries (amount and currency; not binding, no money; shown to the host with the percentage of the asking price; screened like any enquiry).
- **Hosts:** `ViewCounter` (views per day, 30-day sparkline, pruned after 400 days), `LeadScore` badge in the inbox, photo width and SHA-1 kept in media custom properties with tips for small or repeated photos (warnings only), embed card `/embed/island/{slug}` (framable by any site; every other page is `SAMEORIGIN`; exempt from the hex-colour design test because it must work without site CSS).
- **Site:** high-contrast switch (footer; `html.hc`, set before paint), service worker `public/sw.js` + `public/offline.html`: only pages the server marks `X-Offline-OK` (public island pages seen signed out) are kept.
- **Not built (need a partner, content, a decision or new tooling):** title-check and escrow partners, document vault, scam database, natural-language search, financing links, ownership-law comparison, weather data, group trip planner, team accounts, per-date prices, transfers, auto-translate, more languages, paid plans, share images, Sentry, staging, Playwright.

## Final round (272 Pest tests pass)
New migration `2026_12_28_100000`: `site_visited_on`, `guest_info`, `rent_price_month` on islands; `chased_at`, `escalated_at` on enquiries; tables `callback_requests`, `island_seasonal_prices`, `scam_alerts`.
- **Site-visit badge** (admin sets the date), **"verified" label on reviews**, host **guest notes** ("Before you go"), **monthly price**, **seasonal prices** (host manages them on the availability page; shown on the island page), **price hint** in the pricing step (`Valuation`).
- **`/cost-calculator`:** client-side only, no country data and no claims; the price can be passed as `?price=`. Users type the fees their lawyer gives them.
- **`enquiries:chase`** (daily 10:00): host reminded after 3 days without a reply, our team told after 7 (once each).
- **Call-back requests:** form on `/contact`, admin list (admins only), email to the contact address. Nothing is sent to the visitor automatically.
- **Scam alerts:** admin-written warnings, public page `/scam-alerts` (only published ones).
- **Needs a partner, content, account or decision and is therefore NOT built:** title-check and escrow partners, document vault, natural-language search, financing links, ownership-law comparison, weather data, satellite layer, group trip planner, team accounts, transfers, auto-translate, extra languages, share images, paid plans, Sentry, staging, Playwright, real-user accessibility audit.

## Host plans (284 Pest tests pass)
New migration `2026_12_29_100000`: `plans` (a default **Free** plan with 3 islands is inserted by the migration), `hosts.plan_id/plan_ends_at/plan_warned_at`, `plan_requests`. Run `php artisan migrate` on the server.
- **Admin (Hosts group):** *Plans* (name, price, currency, length in days, most islands, feature switch, on offer, sort; the default plan cannot be deleted), *Plan requests* (Activate with an end date, or Decline), and a *Set plan* action on the Hosts list. Admins only.
- **Hosts:** `/host/plan` shows the plan, island usage and the plans on offer, and sends a request (one open request per host). **No payment on the site**: the team invoices outside, then activates. Public page `/plans`.
- **Rules** (`PlanLimits`): a limit only blocks ADDING islands (wizard, API, file import); rejected, sold and expired islands do not count; a plan whose end date has passed counts as the default plan; nobody's live island is switched off. `plans:expire` (daily 09:30) warns 7 days before and then moves the host back to the default plan.
- **Featured placement:** a plan with the feature switch puts its host's live islands first in search and adds the Featured badge, until the plan ends (`plan_featured` column, `Island::featuredAnyWay()`).
- **Seed values to review:** the Free plan allows 3 islands. Change it in the admin (Plans) before launch if you want a different limit. No paid plans are created: add yours in the admin.
- **Later:** online card payments (needs a provider account).

## Language switcher (295 Pest tests pass)
Languages: English, Spanish, Filipino, French, Chinese, Arabic (right to left). Switcher in the header (desktop and mobile) shows each language by its own name.
- **How it works:** templates mark text with `__('English text')`; translations are `lang/{es,fr,fil,zh,ar}.json` (English text is the key, so English needs no file). `SetLocale`: the visitor's choice (switcher or profile) wins, then the first browser language we offer (`tl` counts as Filipino), then English. The page cache is keyed by language. `config('app.default_locale')` is the fixed site language (`app.locale` is overwritten while a request runs).
- **Covered:** layout (menu, footer, cookie banner, newsletter), home, search and filters, island cards, the island page, compare, login/register/reset, country pages. **Not translated** (still English): host and account areas, admin, emails, FAQ/guides/news/terms/privacy text, error pages, validation messages, and the text hosts write about their islands (listings keep the host's own words).
- **The translations are machine-quality drafts written without a native speaker.** Have a native speaker per language review `lang/*.json` before launch, especially the legal-sounding lines (offers, "never pay a deposit", title advice).
- **Guard tests (`LanguageTest`):** every `__('...')` in a template must exist in every language file, the files must have identical keys, no unused keys, and no translation may add or drop a placeholder or link.
- **SEO limit:** the language is not part of the address, so search engines see only English; only the default language is declared in `hreflang`. Per-language addresses (`/es/...`) would be a separate, larger change.
- **Add a language:** add `lang/xx.json` with the same keys, add the code to `supported_locales`, `locale_names` (and `rtl_locales` if right to left).
- **Dev note:** the browser console may show "An unknown error occurred when fetching the script" on the local dev server; it is the service worker registration failing on the single-process dev server, and `/sw.js` itself serves fine.


## 3D / immersive viewing (branch `feature/3d`)
Full notes: `docs/3d-tours.md` (how to add tours, scenes, changelog) and `docs/perf-3d.md` (numbers).
- **Built:** 360 photo tours with arrows, drone video (lazy), real or illustrated 3D model with AR, satellite layer with fly-to, `Island Story` scroll page, `tour=1` filter, card badges, admin and host tour screens, API `tour` object.
- **Honesty rule:** a model is "Real 3D scan" only when the owner picks that main view; every mode is explained on the island page.
- **Deploy:** run `php artisan migrate --force` (migration `2026_12_30_100000_immersive_tours`); the deploy script already copies `public/build` and `.htaccess` (which now sets the `.glb` type). Check PHP upload limits allow 25 MB (`upload_max_filesize`, `post_max_size`).
- **Not tested on a real phone** (gyroscope, AR) or on the live host. Translations of the new text are drafts for native review.

- PHP 8.5 move (Dec 2026): all 487 tests pass on PHP 8.5.14. Hostinger has 8.5 (`/opt/alt/php85/usr/bin/php`); it has no usable 8.6 command-line program. The website, the cron job, `REMOTE_PHP_DIR` and the local PHP (`C:/Users/user/php85`) all run 8.5, and `composer.json` now requires `^8.5`. `/health` shows the PHP version in use.

## AI sales agent (branch `feature/ai-agent`, not deployed)
New migration `2027_02_03_100000_agent_drafts` (`agent_drafts`, `agent_chats`, `ai_providers`, `deals.agent_paused_at`). Config `config/agent.php`; everything is off until `AGENT_ENABLED=true`.
- **Email:** `agent:run` (every 5 minutes, after `mail:fetch`) drafts a reply to new mail and enquiries from the last 3 days, at most `AGENT_BATCH` (5) of each per run. Drafts wait in Admin, Sales, **AI agent**: Check and send (editable), Drop. Nothing is ever sent without that button (`SendDraft` uses `BrokerMail::send`, so it is filed in Mail).
- **Hand-over** (`Guardrails`, `HandOff`): offer or price talk, contract or signing, deposit or payment, commission, visits, lawyers, complaints, any amount of money, or a deal at Offer/Contract/Closed is never sent to the AI. The AI can also hand over, and its reply is checked again (payments, promises, amounts not on the listing, email addresses, phone numbers, links to other sites). A hand-over pauses the deal (`agent_paused_at`), adds a task for today and emails `AGENT_ALERT_EMAIL` (else Site settings contact). "Let the agent reply on this deal again" un-pauses it.
- **AI providers** (Admin, System): any OpenAI-compatible service (OpenRouter, NVIDIA and others), tried top to bottom, next one on failure or 429; key encrypted (`encrypted` cast), shown only as its last four characters, Test button. Server env providers (`OPENROUTER_API_KEY` and so on) are a backup after the admin list. `AgentDraft.model` records which provider answered.
- **Privacy:** email addresses and phone numbers are replaced with [email]/[phone] before anything is sent to a provider (`AgentContext::scrub`). Free tiers may log or train on prompts.
- **Chat box** (`AGENT_CHAT_ENABLED`): bottom-left on every page, `POST /agent/chat` (10 a minute, 30 a day per IP, 12 messages per chat). Answers show at once, so it gives listing facts and general steps only; anything else is handed over and the visitor is asked for an email address. Texts are in all six languages (machine drafts).
- **Not verified here:** the tests were written without running them (no PHP 8.5 or packages on the build machine); a real provider was never called.

## Island outreach and lawyers (branch `feature/island-outreach`, on top of the agent; not deployed)
New migration `2027_02_04_100000_island_outreach` (`hosts.website`; on `providers`: email, jurisdiction, bar registration, source link, island experience, `invite_status`; `consented_on` now nullable for candidates).
- **Invitations:** `agent:outreach` (08:15 daily, only when the agent is on) drafts one invitation per broker still `not_contacted` and per unpublished lawyer with a business email. The AI writes the personal middle (from the broker's leads, matched by `hosts.website`); a plain text is used when no AI is set up or its text breaks a rule. The greeting, the private yes/no-thanks link and "we will not write again" are added in code.
- **Sending:** a person sends each one from AI agent. `Outreach::blocked` enforces `AGENT_OUTREACH_PER_DAY` (20) and never writes to a broker who refused or bounced or a lawyer who declined (`/directory/no-thanks/{provider}`, signed, no expiry).
- **Behaviour change:** `brokers:chase` no longer sends the 5-day follow-up itself. It drafts one follow-up after 7 days for a person to send. Monthly checks and reports to brokers who agreed still go automatically, as before.
- **Leads:** `LeadImporter` now also skips an island we already list, or one already found on another site (title without "island/cay/key" plus country).
- **Goal:** `ListingGoal` and the dashboard widget show live listings out of 1,000, by region, and the pipeline (found, contacted, replied, listing started, listed, declined); the weekly summary has the same line.
- **Lawyers:** only published directory lawyers (consent date required to publish) are given to the AI, for the island's country; it may name them and point to `/directory`, always saying the site gives no legal advice and the buyer chooses their own lawyer. Hand-over alerts list them too.

## AI agent settings screen (branch `feature/agent-settings`, not deployed)
New settings migration `2027_02_06_100000_create_agent_settings` (group `agent`, starting from the current `config/agent.php` values). Admin, System, **AI agent settings**: agent on/off, alert address, drafts per run, chat box on/off and its limits, outreach on/off and its daily limit. `AgentSettings::applyToConfig()` runs when the app boots and copies the saved values over `config('agent.*')`, so the code reads one place; before the settings table exists the config file stays in force.
## Buyer scoring and the listing writer (branch `feature/buyer-scoring`, not deployed)
New migration `2027_02_05_100000_buyer_scores` (`deals.buyer_score`, `buyer_signals`, `scored_at`).
- **Buyer scoring** (`BuyerScore`, `buyers:score` hourly, Deals sorted by it, "Score again" action): proof of funds or cash (3), budget (2), timeline (2), financing (1), lawyer appointed and visit done from the checklist (1 each). Only the buyer's own words count: quoted earlier messages are cut. Each signal keeps the buyer's words that showed it (tooltip). Hot 6+, Warm 3+.
- **Listing writer** (Admin, Islands, "Write a listing with AI"; `WriteListing`): paste a broker's details, get a DRAFT in en + es/fr/fil/zh/ar plus a task to check it. Every number in the text and the facts must be in the broker's details, or nothing is saved; a translation with a number the details lack is dropped; place names must appear in the details. Needs an AI provider.
