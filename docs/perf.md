# Performance report (Phase 5)

Measured 2026-12-17 with Lighthouse 12, mobile emulation with the default simulated slow-4G / 4x CPU throttling, headless Chrome,
against a production-style run (`APP_ENV=production`, `APP_DEBUG=false`, `php artisan optimize`, 4 PHP workers, 30 seeded demo islands with images).

## Result

| Page | Perf | A11y | Best practices | SEO | FCP | LCP | TBT | CLS | Transfer |
|---|---|---|---|---|---|---|---|---|---|
| Home | **99** | 100 | 100 | 100 | 1.4 s | 2.0 s | 50 ms | 0 | 173 KiB |
| Listing `/islands` | **100** | 100 | 100 | 100 | 1.3 s | 1.3 s | 40 ms | 0 | 179 KiB |
| Island detail | **98** | 100 | 100 | 100 | 1.8 s | 1.9 s | 40 ms | 0 | 168 KiB |

Targets: Lighthouse mobile >= 90 (met), < 800 KB per page (met, about 170 KB), TTFB < 600 ms cached (met, see below).

### How these numbers were obtained (read this)

* The PHP built-in server does not compress or set cache headers. In production, `public/.htaccess` does both (gzip/brotli, 1-year
  immutable cache for `/build` and fonts, 30 days for generated images). To measure that, a small local proxy added exactly those two
  behaviours in front of the PHP server. **The table above is therefore what to expect on Apache with `mod_deflate`/`mod_headers`
  enabled (Hostinger has both).** It has not been measured on Hostinger itself.
* The same pages straight from the PHP server, with no compression: home 82, listing 95, island 89 (LCP 2.4 to 3.5 s, 360 to 390 KiB).
  So if compression is ever turned off the home and island pages fall below 90.
* Lighthouse varies by a few points run to run; each page was run twice with the proxy (99/99, 100/100, 98/98).
* TTFB on cached public pages, measured with curl against the PHP dev server on a Windows laptop: median 0.35 s (listing),
  0.40 s (island), 0.43 s (home). Uncached first hits take 1.6 to 3.0 s on that setup, which is why pages are cached for guests.

## What was done

* **Guest page cache** (`spatie/laravel-responsecache`, profile `App\Support\GuestPageCache`, dedicated `pages` cache store):
  caches home, listings, island detail, hosts, guides, FAQ and CMS pages for anonymous visitors only.
  Never cached or served from cache: signed-in users, pages with a flash message or validation errors, partial (infinite-scroll)
  fragments, admin, API, account, host and auth pages. The key varies by display currency and language.
  CSRF tokens are replaced per visitor and the session cookie is added outside the cache, so visitors never share either (tested).
  Any save or delete of an island, page, menu, banner, FAQ, testimonial, country, host, review or redirect, or of site settings,
  flushes the page cache. Lifetime 1 hour as a safety net.
* **View counts** moved to a small `POST /island/{slug}/view` beacon so cached pages still count views.
* **Images**: `srcset` + `sizes` on cards and the gallery (400/800/1600 px WebP), `loading=lazy` below the fold, `fetchpriority=high`
  plus a matching `<link rel=preload imagesrcset>` for the first gallery image.
* **JavaScript**: Leaflet (about 150 KB), the lightbox and the date picker are loaded only when the map scrolls into view or on first
  click/focus. Island page transfer dropped from 658 KiB to 361 KiB uncompressed (168 KiB compressed).
* **LCP**: the home headline no longer waits for the AOS script (pure CSS fade) so it paints as soon as CSS and fonts arrive.
* **Database**: composite indexes for the listing filters (`status, published_at`; `status, listing_type, country_code`), enquiries
  and reviews by island/status, pages by kind. A test asserts the main pages run the same number of queries with 3 or 12 islands (no N+1).
* **Server**: `public/.htaccess` adds gzip/brotli, long caching, nosniff/frame/referrer headers and denies dotfiles.
* **Security headers and CSP (report-only)** are also set by the app (`SecurityHeaders` middleware) so they work on any host.

## Responsive and motion QA

Checked in a real browser at 360, 390, 768 and 1920 px: no horizontal scrolling on home, listing and island pages; the island page
shows a sticky bottom "Make enquiry" bar on mobile; the listing grid is 3 columns at 1920 px. Interactive controls are at least
44 px tall (buttons, compare buttons, footer links, menu toggle, filter checkboxes); plain inline text links (breadcrumbs) are smaller.
Animations: AOS with one duration, CSS easing token, hero parallax, counters, card lift, heart pop, header shrink, skeletons and
view transitions; all are switched off under `prefers-reduced-motion` (CSS and JS).

## Not done / caveats

* Not measured on the real host or a real network. Re-run Lighthouse against the staging URL after deployment (Phase 6).
* `unused-javascript` is still flagged (Alpine, htmx and AOS are loaded on every page). Splitting them further would save under 20 KiB compressed.
* Fonts: Inter (variable) and Playfair 600/700 are self-hosted; all unicode-range subsets are declared but only the latin files are downloaded.
* The 1280 px width was not checked separately (layout uses the same breakpoints as 1920).
