# MASTER PROMPT FOR CLAUDE CODE – theuniqueisland.com

> HOW TO USE: Open an empty folder on your PC, run `claude`, and paste everything below the line.
> Paste the PRD (PRD.md) in the same folder first so Claude can read it. Build in the PHASES below; after each phase say "continue to next phase".

---

## ROLE
You are a senior full-stack engineer and luxury UI designer. Build a complete, production-ready, worldwide **island marketplace** called **The Unique Island** (domain: https://www.theuniqueisland.com). Work autonomously: create all files, install all packages, run migrations/seeders, test, and fix errors. Ask me only if something is truly blocking. Keep code minimal, clean and well-commented. Read `PRD.md` in this folder for the full product spec; this prompt overrides it where they differ.

## BUSINESS
A marketplace where:
- **Buyers** find islands for sale
- **Renters/guests** find islands to rent (nightly/weekly)
- **Hosts/Owners/Dealers** list their own island for sale or rent (worldwide)
- **Admin** controls everything, including the whole front end, from an admin panel
Worldwide, all countries. Launch focus: Philippines (near Manila), then Asia, Caribbean, Pacific, Europe.

## HARD CONSTRAINTS
1. **No Node.js on the server.** Hostinger shared hosting = PHP 8.2/8.3 + MySQL + Apache/LiteSpeed + SSH (on Business plans) + cron. Production must run with PHP only.
2. Build front-end assets **locally** (you may use Node/Vite or the Tailwind standalone CLI on my PC only) and **commit compiled files in `public/build`** so deployment needs no Node.
3. **Lightweight and fast:** target Lighthouse ≥ 90 on mobile, page weight < 800 KB, WebP images, lazy loading, response cache, no heavy SPA frameworks. Use Blade + Alpine.js + htmx.
4. **Less code:** prefer packages and Filament auto-generated resources over custom code.
5. No payments in v1 (enquiry/booking-request only). Never handle deposits on-site.
6. Must work on Hostinger shared hosting: no long-running daemons, no Redis requirement (use file/database cache + database queue run by cron), no Docker.

## STACK (install exactly)
- Laravel 13 (already scaffolded — do not run composer create-project), PHP 8.4, MySQL (SQLite for local dev)
- **Filament 5** admin panel at `/admin` (`filament/filament:^5.12`; Filament 3 plugins do not support Laravel 13)
- Front end: Blade, **Tailwind CSS**, **Alpine.js**, **htmx**, **AOS** (scroll animation), **Swiper** (sliders), **GLightbox** (gallery), **Leaflet + OpenStreetMap** (maps, free), **Flatpickr** (date range), self-hosted fonts **Playfair Display** + **Inter**

Composer packages:
```
laravel/sanctum  spatie/laravel-permission  spatie/laravel-medialibrary
filament/spatie-laravel-media-library-plugin  filament/spatie-laravel-settings-plugin
lara-zeus/spatie-translatable  spatie/laravel-translatable
spatie/laravel-responsecache  spatie/laravel-sitemap  spatie/laravel-activitylog
spatie/laravel-backup  spatie/laravel-honeypot  spatie/laravel-query-builder
dedoc/scramble  laravel/socialite  maatwebsite/excel  intervention/image
```
Optional: `laravel/breeze` (Blade stack) for user login/register/reset screens, restyled to our theme.

## ROLES (spatie/permission)
`super_admin`, `admin`, `host` (dealer/owner), `user`. A user can upgrade to host via "Become a Host" form (admin approves).

## DATA MODEL
- `users`: name, email, phone, avatar, country, locale, currency, role
- `hosts`: user_id, display_name, company, licence_no, bio, verified_at, status, plan
- `islands`: id, slug, host_id, title, tagline, description (translatable), listing_type (sale|rent|both), status (draft|pending|live|paused|sold|expired|rejected), country_code, region, lat, lng, nearest_city, distance_to_city_km, area_ha, island_type (ocean|lake|river|atoll|coastal), ownership_type (freehold|torrens_title|tax_declaration|leasehold|corporation|other), lease_years, sale_price, sale_currency, rent_price_night, rent_price_week, rent_currency, min_nights, max_guests, bedrooms, bathrooms, amenities (JSON: power, solar, water, wifi, dock, airstrip, villa, staff, boat…), rules, cancellation_policy, video_url, source_url, is_featured, is_verified, views, published_at, expires_at, meta_title, meta_description
- `island_availability` (island_id, date_from, date_to, status blocked|booked)
- `enquiries` (island_id, user_id nullable, type buy|rent|general, name, email, phone, message, check_in, check_out, guests, status new|contacted|closed)
- `favourites`, `saved_searches` (with email alerts), `reviews` (rating 1-5, moderated), `countries` (code, name, flag, currency, island_count)
- `pages` (slug, title, blocks JSON, seo), `menus`, `banners`, `faqs`, `testimonials`, `redirects`
- `settings` via spatie settings: site name, logo, favicon, colours, fonts, contact email, WhatsApp, social links, default currency, FX rates, analytics IDs, SMTP, home section order, footer text, cookie banner text
- `scrape_queue` (source, source_url, facts JSON, status new|contacted|permission|rejected, notes) – internal lead tool only
- Media (photos/docs) through medialibrary with auto WebP conversions (thumb 400, card 800, hero 1600)

## FRONT END PAGES (all editable from admin)
1. **Home** – full-screen hero (video or parallax image) with animated headline, glass-style search bar (Buy / Rent tabs, destination, price range, size, dates + guests for rent), featured islands carousel, "Trending destinations" tiles by country, "Near you" strip, category chips (Tropical, Lake, Private Retreat, Under $100k, Luxury, Rent for a week), animated stat counters, "How it works" (3 steps), host CTA ("List your island"), testimonials, latest guides, newsletter, dealer/host logos.
2. **Islands** (`/islands`, `/buy`, `/rent`) – grid + map toggle, sticky filters (country, price, area, type, ownership, amenities, dates, guests), sort, htmx infinite load, skeleton loaders, URL-based filters (SEO friendly), saved search + alert button.
3. **Island detail** (`/island/{slug}`) – gallery with lightbox, sticky price/enquiry card, **Buy** card (price, "Make enquiry") and **Rent** card (date picker, guests, price estimate, "Request to book"), key facts, **ownership/title badge with plain-English warning for foreigners**, amenities icons, Leaflet map, distance to nearest city/airport, availability calendar, host card, reviews, similar islands, share, favourite, report listing, WhatsApp button, JSON-LD structured data.
4. **Compare** (up to 3 islands).
5. **Hosts** directory + host profile.
6. **Become a Host** landing + multi-step listing wizard (see below).
7. **Guides/Blog** (buying an island, foreigner ownership rules by country, due-diligence checklist, rental tips). Seed with the Philippines guide.
8. **About, Contact, FAQ, Terms, Privacy, Cookie banner, 404.**
9. **User dashboard:** favourites, saved searches, enquiries, profile. **Host dashboard:** my islands, add/edit wizard, enquiries/leads, calendar blocking, stats (views, enquiries), plan.
10. **Multi-currency** switcher (USD, EUR, GBP, PHP, INR, AED, AUD…) and **multi-language** (English first; structure ready for others).

## HOST LISTING WIZARD (the key host feature)
Step 1 Basics (sale/rent/both, title, country, map pin) → 2 Details (size, type, ownership docs, amenities) → 3 Photos/video/documents (drag-drop, min 5 photos) → 4 Pricing & availability → 5 Description (+ optional AI-style helper text templates) → 6 Review & submit. Saves draft each step. Goes to **pending**; admin approves. Show clear scam/ownership checklist to the host.

## DESIGN SYSTEM ("advance luxury", animated, light)
- Colours: navy `#0B1D2A`, teal `#1AA6B7`, sand `#F4EBDD`, gold `#C9A24B`, white; dark-navy footer; all configurable in admin settings via CSS variables.
- Typography: Playfair Display headings, Inter body, large whitespace, thin gold dividers, rounded-2xl cards, soft shadows, glassmorphism search bar.
- Motion: hero parallax + slow zoom, AOS fade/slide-up on scroll, card hover lift + image zoom, animated counters, smooth `hx-boost` page transitions, skeleton loaders, sticky header that shrinks on scroll, micro-interactions on buttons/favourite heart. Honour `prefers-reduced-motion`.
- Mobile-first, thumb-friendly, bottom sticky CTA on island pages, dark-mode optional.
- Accessibility WCAG AA; alt text required on photo upload.
- Use inline SVG icons (Heroicons/Lucide) – no icon font bloat.

## ADMIN PANEL (Filament at /admin) – full control
- Dashboard widgets: listings by status, new enquiries, new users/hosts, top countries, views chart.
- Resources: Islands (approve/reject/feature/expire, bulk actions, duplicate check, CSV import/export), Hosts (KYC approve), Users, Enquiries (inbox + status + export), Reviews moderation, Countries, Guides/Blog, FAQs, Testimonials, Redirects, Scrape Queue.
- **Front-end CMS:** Pages with block builder (Hero, Text, Image+Text, Island Grid, Country Tiles, FAQ, CTA, Testimonials, Stats, HTML), Menus (header/footer drag-sort), Banners/popups, Home section order & visibility, per-page + per-listing SEO fields, theme colours/logo/fonts, footer, cookie text.
- Settings page (spatie settings): everything global listed in the data model.
- Roles & permissions UI, activity log viewer, backup button, cache-clear button, maintenance toggle.
- 2FA for admin/hosts (Filament MFA or `filament-breezy`).

## API (`/api/v1`, Sanctum, auto docs at `/docs/api` via Scramble)
Public: `GET /islands` (filters via spatie query-builder: q, listing_type, country, min/max price, min/max ha, island_type, ownership_type, amenities, near lat/lng radius, available_from/to, guests, sort, page), `GET /islands/{slug}`, `/islands/{slug}/similar`, `/islands/{slug}/availability`, `/countries`, `/hosts`, `/hosts/{id}`, `/pages/{slug}`, `/settings/public`, `/guides`, `POST /enquiries` (throttle + honeypot).
Auth: register, login, logout, forgot/reset password, social login, `GET /me`, `PUT /me`.
User: favourites, saved-searches, my enquiries, reviews.
Host: CRUD `/host/islands`, `POST /host/islands/{id}/media`, `/host/availability`, `/host/enquiries`, `/host/stats`.
Admin: moderation, users, pages, banners, settings (same permissions as panel).
Consistent JSON error format, pagination, rate limit 60/min public & 120/min authed, API Resource classes, Feature tests for every endpoint. The website's own front end should consume the same query logic (shared Action/Service classes) so web and API never diverge.

## SEO / PERFORMANCE / SECURITY
- Clean URLs, sitemap (auto), robots.txt, canonical, OpenGraph/Twitter cards, JSON-LD (`RealEstateListing`/`Product`/`Place`), breadcrumbs, hreflang-ready.
- Response cache for guests, eager loading (no N+1), DB indexes on filters, image `srcset` + lazy loading, preload hero, minified assets, `.htaccess` with gzip/brotli + long cache headers.
- Security: HTTPS redirect, CSRF, XSS escaping, upload whitelist + size limits, rate limits, honeypot, Turnstile/reCAPTCHA option, policies on every model, no secrets in repo, `.env.example`, daily backups, GDPR + Philippine Data Privacy Act consent + "delete my data".
- Anti-scam: dealer verification badge, ownership badge, "Report listing", warning banner "Never pay a deposit before verifying title".

## INTERNAL LEAD SCRAPER (separate, legal-safe)
Folder `scrapers/` with Python 3 (requests + BeautifulSoup): reads sitemaps of sites whose robots.txt allows it (theluxeguide.com, privateislandlistings.com, island-seeker.com, vladi-private-islands.de, islandsproperties.com), respects robots.txt, 1 request / 2 s, own User-Agent, **collects facts only** (title, country, price, size, URL; no photos, no copied descriptions) and writes to `scrape_queue` (via CSV import or API). **Do NOT scrape** onepropertee.com or mondinion.com (blocked) or paywalled content. Admin uses the queue to contact owners and invite them to list directly. Never auto-publish scraped data.

## SEED DATA
Seed 30 demo islands across 10 countries (Philippines incl. Laguna/Batangas/Palawan/Mindoro, Fiji, Bahamas, Belize, Maldives, Greece, Croatia, Panama, Canada, Honduras) with placeholder royalty-free images (generate gradients or use Unsplash source URLs flagged as demo), 3 hosts, 5 users, 1 admin (`admin@theuniqueisland.com`, force password change), FAQs, 3 guides, testimonials, menus, home page blocks. All demo data must be clearly flagged and deletable in one click.

## DEPLOYMENT TO HOSTINGER (write `DEPLOY.md` and scripts)
1. Domain `www.theuniqueisland.com` (redirect non-www → www, force HTTPS, free SSL from hPanel).
2. Hostinger layout: app outside `public_html`, with `public_html` pointing to Laravel `public/` (use symlink or an `index.php` that references `../laravel`, plus `.htaccess`). Document both options.
3. MySQL DB creation in hPanel + `.env` production values (`APP_URL=https://www.theuniqueisland.com`, `APP_ENV=production`, `APP_DEBUG=false`, cache/session `file`, queue `database`).
4. Cron: `* * * * * php /home/USER/domains/theuniqueisland.com/laravel/artisan schedule:run` (queue worker `--stop-when-empty` inside the scheduler).
5. Steps: upload zip/git pull, `composer install --no-dev -o` (or upload vendor/), `php artisan key:generate migrate --force storage:link optimize filament:optimize`, set permissions.
6. Provide a **GitHub Actions or local `deploy.sh`** that builds assets, zips and rsyncs/FTPs.
7. Cloudflare free CDN guide, email (Hostinger SMTP) setup, backups to storage, Google Search Console + sitemap submit steps.

## PHASES (stop after each phase, run tests, show me a summary, wait for "continue")
- **Phase 1 – Foundation:** Laravel + Filament + auth/roles + DB + island model/resource + media + seeders + base layout & design system.
- **Phase 2 – Public site:** Home, listing grid/map, detail page (buy + rent cards), filters, favourites, enquiries, compare, multi-currency, SEO.
- **Phase 3 – Host & user dashboards:** become-host flow, listing wizard, leads, availability calendar, reviews.
- **Phase 4 – CMS & API:** page blocks, menus, banners, settings, full `/api/v1` + docs + tests.
- **Phase 5 – Polish:** animations, performance tuning, accessibility, caching, Lighthouse report, security review, backup.
- **Phase 6 – Tools & launch:** scraper/lead queue, CSV import, `DEPLOY.md`, Hostinger checklist, README with admin guide.

## DEFINITION OF DONE
- `php artisan test` passes; no N+1 on main pages; Lighthouse mobile ≥ 90 (report saved in `docs/`)
- Admin can change homepage text/images/menus/colours without code
- A host can register, list an island with photos, get approved, and receive an enquiry email
- A visitor can search, filter, view on map, favourite, enquire/request-to-book
- API docs live at `/docs/api`; Postman/Insomnia collection exported to `docs/`
- `README.md` (setup + admin guide) and `DEPLOY.md` (Hostinger step-by-step) complete
- Every first-run command documented; no TODO placeholders left

## START NOW
Begin Phase 1: the Laravel 13 project is already scaffolded in this folder — skip `composer create-project`, install all packages above (Filament 5), configure Filament + roles + media library, create migrations/models/factories/seeders from the data model, build the base layout and design system, and then show me the file tree and run `php artisan serve` instructions. Ask me nothing unless blocked.
