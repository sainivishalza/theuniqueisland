# Improvement backlog (50 items)

Written after a design review of the whole codebase using the deep-module lens: look for logic that is **repeated in several callers**
(shallow, spread-out modules) and gaps against the original brief. Status as of this commit.

* **Done** = implemented, tested and committed in this round (23 items; two after-the-fact corrections from the code review are noted in rows 2 and 4).
* **Open** = not done. Priority: **High** = do before or soon after launch, **Med** = worth doing, **Low** = nice to have.
* Nothing below marked Done is "perfect": it is done to the standard of the rest of the project, with tests where the item is code.
  Items needing a decision from you (money, vendors, legal) are marked *decision*.

## A. Deepening the code (one place per rule)

| # | Item | Status | Notes |
|---|---|---|---|
| 1 | `SubmitEnquiry`: one module saves an enquiry and sends every email | **Done** | Website and API both call it. |
| 2 | Enquiry receipt email to the visitor | **Done** | Receipt only for a signed-in person, at the address on their own account, and it no longer quotes their message. Anonymous visitors cannot make the site mail a stranger (found in the code review). |
| 3 | `SubmitReview` + `ReviewEligibility`: who may review | **Done** | The same rule was written three times (website, API, island page). |
| 4 | `ChangeIslandStatus`: every allowed status change | **Done** | **Fixed a bug:** admin *bulk approve* used to publish drafts, sold and rejected listings. The admin edit form's free Status field also bypassed approval and expiry; it is now read-only and an admin uses Approve, Reject or Change status (same rules as hosts). |
| 5 | `SubmitForReview`: readiness check, slug, status, one path | **Done** | Website and API now share it. A live listing can no longer be sent back to pending by the website (the API already refused). |
| 6 | Admins are emailed when a listing is submitted | **Done** | Queued notification with a link to the pending list. |
| 7 | `ReviewHostApplication`: approve/reject a host | **Done** | Approving twice sends one email. |
| 8 | `SearchIslands::rules()`: one set of filter rules | **Done** | Website and API cannot disagree any more (tested). |
| 9 | `IslandVocab`: one list of island types, ownership types, amenities, statuses | **Done** | Used by validation, the admin form and the public filters. |
| 10 | One `IslandRules` module for the host wizard and the host API | Open (Med) | The wizard validates per step, the API validates everything: the rules and the attribute mapping are still written twice. |
| 11 | `AttachIslandMedia` module (alt text, limits, conversions) | **Done** | One module for the wizard and the API; caps an island at 40 photos and 15 documents in total. Tested at the module and through the API. |
| 12 | `DeleteAccount` and `ExportAccount` modules, plus API endpoints | **Done** | `ExportAccountData` and `DeleteAccount`; API endpoints `GET /me/export` (never cached) and `DELETE /me`. Needs the password: accounts made with Google sign-in must first set one with forgot-password. Tested. |
| 13 | Make `Currency` and `SiteSettings` injectable instead of static calls | Open (Low) | Easier to test and swap; no user-visible change. |

## B. Product features and gaps against the brief

| # | Item | Status | Notes |
|---|---|---|---|
| 14 | Re-review when a host changes a live listing in a material way | **Done** | `UpdateIslandDetails`: price, text and amenities stay editable on a live listing; changing ownership type, lease years, country, coordinates, area or sale/rent sends it back to review (hidden, admins emailed, host told). Drafts and rejected listings are never affected. |
| 15 | Admin dashboard widgets (listings by status, new enquiries, top countries, views) | **Done** | Admin home shows live/pending/applications/enquiries/subscribers, an enquiries-per-day chart, listings by status, and the oldest listings waiting for review with a Review button. (Top countries and page views are not included: views are not tracked.) |
| 16 | Reject a listing **with a reason** that is emailed to the host | **Done** | Rejecting needs a reason (admin row, admin bulk, API). It is emailed to the host and shown on their dashboard; approval clears it. |
| 17 | Automatically expire listings (`expires_at`) and warn hosts | **Done** | Expiry date on approval (365 days, configurable), daily job warns 14 days before and takes listings offline (in batches, tested with 400+ rows), hosts renew with one click. Renew only inside the last 28 days or after expiry; a paused listing past its date cannot be resumed, only renewed. |
| 18 | Host can reply to an enquiry from the dashboard | Open (Med) | Today the host answers by email outside the site. |
| 19 | Newsletter signup and admin export | Open (Med) | In the original plan; never built (no section is shown). |
| 20 | Soft-delete islands with restore | Open (Med) | An admin delete is permanent today. |
| 21 | "Duplicate this island" in the admin | **Done** | Admin row action creates a draft copy without photos, reviews or flags. |
| 22 | Photo order and cover photo for hosts | Open (Med) | |
| 23 | Average rating on cards and `aggregateRating` in the structured data | **Done** | Stars and review count on cards everywhere (search, home, similar, host profile, favourites, island-grid blocks); `aggregateRating` in the structured data; approved reviews only, no extra queries. |
| 24 | Saved-search alert frequency (instant, daily, weekly) | Open (Low) | Daily only today. |
| 25 | Real translations (language files, translatable fields in the admin) | Open (Low, *decision*) | Only English is enabled; the switcher is ready. |
| 26 | Exchange rates updated automatically | Open (Med, *decision*) | Rates are placeholders you edit by hand. Needs a data provider. |
| 27 | Upload the logo and favicon in Site settings (instead of pasting a URL) | Open (Low) | |
| 28 | Host calendar overview across all their islands | Open (Low) | |

## C. Security, SEO, performance

| # | Item | Status | Notes |
|---|---|---|---|
| 29 | Private and utility pages are `noindex` | **Done** | Header and meta tag for admin, account, host, login, API, compare and similar. |
| 30 | Branded error pages (403, 419, 429, 500, 503) that work with the database down | **Done** | Standalone HTML, no scripts or database. |
| 31 | Favicon, web manifest and theme colour | **Done** | |
| 32 | Enforce the Content Security Policy (it only reports today) | Open (Med) | Needs Alpine's CSP build first, then a week of reports. |
| 33 | Two-factor login for hosts | Open (Med) | Admins have it. |
| 34 | Off-server backups (S3 or Backblaze, from `.env`) | **Done** (code and tests; the upload itself needs your bucket) | `BACKUP_OFFSITE=true` adds an S3-compatible `offsite` disk to the nightly run and the monitor; one failing target does not lose the other; `/health` and `app:preflight` check both copies and the archive password. Restore drill in `DEPLOY.md` 12b. Not verified: an actual upload (no bucket credentials here) and `mysqldump` on Hostinger. |
| 35 | Lock out an account after repeated failed logins and alert the admin | Open (Med) | Only per-address throttling today. |
| 36 | Export the activity log to CSV | Open (Low) | |
| 37 | Image entries in the sitemap and accurate `lastmod` | Open (Low) | |
| 38 | Canonical and paging links for filtered listing pages | Open (Low) | |
| 39 | Modern image formats (AVIF) | Open (Low) | WebP only today. |
| 40 | Cache menu and banner lookups for signed-in pages | Open (Low) | Guests are already served from the page cache. |

## D. Quality and operations

| # | Item | Status | Notes |
|---|---|---|---|
| 41 | `composer lint`, `composer fix`, `composer check` scripts | **Done** | |
| 42 | Continuous integration workflow (style, tests, audits, reproducible build, scraper tests) | **Done** | **Written but never run**: the project has no remote yet. Expect to adjust it on its first run. |
| 43 | Removed three unused packages (image library, query builder, translatable plugin) | **Done** | Smaller attack surface; audits still clean. |
| 44 | `ProductionSeeder` (no demo data) and daily log files in the production env template | **Done** | One command for a fresh live database. |
| 45 | `docs/architecture.md`: the module map, interfaces and seams | **Done** | |
| 46 | Static analysis (Larastan) in CI | Open (Med) | Will report real findings that need fixing first. |
| 47 | Health endpoint that checks database, queue and cron freshness | **Done** | `GET /health` returns 200 or 503 with checks for database, cache, storage, cron heartbeat and stuck queue. A heartbeat is written every minute by the scheduler; a missing heartbeat is a failure in production. Point an uptime monitor at it. |
| 48 | Error monitoring (Sentry or Flare), off unless configured | Open (Med, *decision*) | |
| 49 | Browser end-to-end tests (Playwright) and automated accessibility checks | Open (Med) | Today only the checks in the test suite plus manual browser checks. |
| 50 | Alert when queued jobs fail repeatedly | **Done** | Daily email to admins summarising jobs that failed in the last 24 hours, by type (never the job data). It is not a repeat-failure alert. |

## Suggested order

1. **Before launch:** all done in code (14, 15, 16, 34, 47). What is left is your side: create the bucket, set the `.env` values and do the restore drill.
2. **Soon after:** 17, 18, 20, 32, 33, 35, 46, 49, 50.
3. **When there is time:** the rest.
