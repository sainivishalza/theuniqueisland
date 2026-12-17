# PRD: "IslandHub" – Island Marketplace (Buy + Rent) with Own API, Admin Panel, Dealer & User Login

Version 1.0 · No Node.js · Lightweight · Luxury animated UI

---

## 1. Goal
Build our own island-listing website that combines the best of: The Luxe Guide, Island Seeker, Private Islands Online, Vladi, PrivateIslandListings, OnePropertee, Mondinion, Islands Properties.

- Buy AND rent islands (Philippines first, near Manila focus, then worldwide)
- Own REST API (public + authenticated)
- Admin panel with FULL control of the website front end (pages, banners, text, menus, SEO, listings, users)
- Dealer login (post/manage own listings, get leads) and User login (save favourites, send enquiries, alerts)
- Fast, light, luxury, animated, mobile-first

## 2. IMPORTANT – Data sourcing & legal (read first)
"Scrape everything" is NOT recommended as the core plan:
1. **Copyright/ToS:** listing photos, descriptions and brand text belong to those sites/agents. Republishing them = takedown, legal risk, Google duplicate-content penalty.
2. **robots.txt (checked 17 Dec 2026):**
   - OnePropertee: blocks `/properties*`, `/inquiry/*`, and several bots → do NOT scrape.
   - Mondinion: Cloudflare human-verification wall → scraping blocked.
   - Private Islands Online: partly paywalled; blocks AI bots from images/maps.
   - Island Seeker: disallows `/go/` (agent redirect links).
   - Luxe Guide, PrivateIslandListings, Vladi, Islands Properties: robots allow crawling, but content is still copyrighted.
3. **Scam/accuracy:** copied listings go stale (e.g. "Cavinti Island ₱1.5M" had no live seller). Selling stale/fake listings damages trust.

**Recommended data strategy (legal + better):**
| Source | How |
|---|---|
| Dealers/agents post own listings | Dealer panel (main source) |
| Admin adds listings manually | Admin panel |
| Bulk import | CSV/Excel import in admin |
| Partner feeds | Ask sites/agents for permission or an XML/JSON feed; store `source_url` + credit |
| Light "lead scraper" (internal only) | Python script collects **facts only** (title, price, location, size, URL) from allowed sites into a *review queue*; admin contacts the owner for permission, then the dealer claims/uploads their own photos. Never auto-publish scraped photos/text. Respect robots.txt, 1 req/2s, identify user-agent. |

## 3. Tech stack (no Node.js, minimal code)
| Layer | Choice | Why |
|---|---|---|
| Language | **PHP 8.3** | Runs on any cheap host, no build step |
| Framework | **Laravel 13** (or Slim 4 if you want even lighter) | Auth, API, validation, queue built in = less code |
| Admin panel | **Filament 3** (Laravel plugin) | Full admin CRUD, roles, media, settings auto-generated; saves ~70% of code |
| DB | **MySQL/MariaDB** (SQLite for dev) | |
| Front end | Blade + **Alpine.js** + **Tailwind CSS (CDN/compiled once)** + **htmx** | Light, no Node runtime needed in production; animations via **AOS** + CSS |
| Gallery/Maps | **GLightbox**, **Leaflet** + OpenStreetMap (free) | Light; no Google Maps cost |
| Search | MySQL FULLTEXT (upgrade: **Meilisearch**, a single binary, not Node) | |
| Cache | File/Redis cache + page cache (`spatie/laravel-responsecache`) | Speed |
| Images | `spatie/laravel-medialibrary` → auto WebP + responsive sizes | Fast loads |
| API auth | **Laravel Sanctum** (tokens) | |
| API docs | **Scramble** (auto OpenAPI docs) | |
| Scraper (internal) | **Python 3** + requests + BeautifulSoup, runs by cron | Outside the web app |

> Tailwind note: compile CSS once on your PC (needs Node only at build time) or use the Tailwind standalone CLI binary, which needs **no Node**. Production server runs PHP only.

## 4. Plugins / packages to install
```
# (already scaffolded in this folder with Laravel 13 — skip create-project)
composer require filament/filament:"^3.3.54"                 # admin panel
composer require laravel/sanctum                          # API tokens
composer require spatie/laravel-permission                # roles: admin/dealer/user
composer require spatie/laravel-medialibrary              # image upload + WebP
composer require filament/spatie-laravel-media-library-plugin
composer require filament/spatie-laravel-settings-plugin  # editable site settings
composer require spatie/laravel-responsecache             # page cache
composer require spatie/laravel-sitemap                   # SEO sitemap
composer require spatie/laravel-activitylog               # audit log
composer require dedoc/scramble                           # API docs
composer require laravel/socialite                        # Google login (optional)
composer require maatwebsite/excel                        # CSV/Excel import/export
composer require spatie/laravel-honeypot                  # spam protection
composer require awcodes/filament-curator  (optional)     # media picker
composer require filament/spatie-laravel-translatable-plugin  # multi-language
```
Front-end libs (via CDN or vendored files): Tailwind, Alpine.js, htmx, AOS, GLightbox, Leaflet, Swiper (hero slider).

## 5. User roles
| Role | Can do |
|---|---|
| **Visitor** | Browse, search, filter, map view, view listing, compare |
| **User** | Register/login (email/Google), favourites, saved searches + email alerts, enquiries, reviews |
| **Dealer** | Register (KYC: ID + licence no.), create/edit/pause own listings, upload photos/docs, see leads & stats, subscription/featured plans |
| **Admin** | Everything + approve dealers/listings, edit front end, users, settings |
| **Super Admin** | Roles, API keys, system settings, backups |

## 6. Front-end pages
1. **Home:** full-screen video/parallax hero, search bar (Buy/Rent, country, price, size), featured islands slider, "Near Manila" strip, categories (lake, tropical, titled, rental), stats counters, dealer logos, testimonials, newsletter.
2. **Listings:** grid + map toggle, filters (price, size ha, title type, power/water, buy/rent, distance from Manila, sea/lake), sort, infinite load (htmx).
3. **Listing detail:** gallery + lightbox, price in PHP/USD/INR (live rate), key facts, **Title status badge** (Torrens / tax declaration / lease), map, distance/travel time, documents checklist, dealer card, enquiry form, WhatsApp button, similar islands, share, favourite, report listing.
4. **Rentals:** nightly price, guests, season calendar, booking enquiry (no payment at v1).
5. **Compare** (up to 3 islands).
6. **Buying guide / Blog:** foreigner ownership rules, taxes, due-diligence checklist (use our research).
7. **Dealer directory + dealer profile.**
8. **About, Contact, FAQ, Terms, Privacy, Cookie banner.**
9. **User dashboard / Dealer dashboard.**
All page blocks, text, images, menus, footer, colours, SEO fields editable from admin.

## 7. Design / UX ("advance luxury")
- Palette: deep navy `#0B1D2A`, ocean teal `#1AA6B7`, sand `#F4EBDD`, gold accent `#C9A24B`. Fonts: Playfair Display (headings) + Inter (body), self-hosted.
- Animations: fade/slide on scroll (AOS), parallax hero, image zoom on hover, smooth page transitions (htmx `hx-boost`), skeleton loaders, animated counters. Respect `prefers-reduced-motion`.
- Performance targets: Lighthouse ≥ 90 mobile, LCP < 2.5 s, page weight < 800 KB, WebP/AVIF images, lazy-load, HTTP/2, Brotli, CDN (Cloudflare free).
- Accessibility: WCAG AA contrast, keyboard navigation, alt text required on upload.

## 8. Database (main tables)
`users` (role, phone, avatar) · `dealers` (user_id, company, licence_no, verified_at, plan) · `islands` (id, slug, title, description, type[sale/rent/both], status[draft/pending/live/sold/expired], dealer_id, country, region, lat, lng, distance_manila_km, area_ha, title_type[torrens/tax_decl/lease/other], price, currency, rent_price_night, features JSON, amenities JSON, source_url, is_featured, views, published_at, expires_at) · `island_images` (via media library) · `island_documents` · `enquiries` (island_id, user_id, name, email, phone, message, status) · `favourites` · `saved_searches` · `reviews` · `pages` · `page_blocks` (JSON) · `menus` · `banners` · `settings` · `api_keys` · `scrape_queue` (source, url, facts JSON, status[new/contacted/permission/rejected]) · `activity_log`.

## 9. Own API (REST, JSON, versioned `/api/v1`)
Public (rate-limited, API key optional):
- `GET /islands` (filters: q, type, country, min_price, max_price, min_ha, max_ha, title_type, near_lat/lng/radius, sort, page)
- `GET /islands/{slug}` · `GET /islands/{slug}/similar`
- `GET /countries` · `GET /dealers` · `GET /dealers/{id}` · `GET /pages/{slug}` · `GET /settings/public`
- `POST /enquiries` (honeypot + throttle)
Auth (Sanctum):
- `POST /auth/register` · `/auth/login` · `/auth/logout` · `/auth/forgot` · `GET /me`
- User: `GET/POST/DELETE /me/favourites` · `/me/saved-searches` · `/me/enquiries`
- Dealer: `GET/POST/PUT/DELETE /dealer/islands` · `POST /dealer/islands/{id}/images` · `GET /dealer/leads` · `GET /dealer/stats`
- Admin: `/admin-api/*` (users, dealers approval, islands moderation, pages, banners, settings, scrape-queue) – same permissions as panel.
Standards: OpenAPI docs at `/docs/api` (Scramble), consistent error format, pagination, ETag/cache headers, CORS config, rate limit 60/min public, 120/min authed. Optional paid **Partner API key** for third parties.

## 10. Admin panel (Filament) – front-end control
- Dashboard: listings, leads, new users, traffic widgets.
- **Islands** (full CRUD, bulk approve/feature/expire, CSV import/export, duplicate detector).
- **Dealers** (approve/reject KYC, plans, commission), **Users**, **Roles & permissions**.
- **Enquiries/Leads** inbox + status + export.
- **Front-end CMS:** Pages with drag-and-drop **blocks** (hero, text, grid, FAQ, CTA, testimonials), menus, footer, banners/popups, home sections order, colours/logo/fonts, SEO (title/meta/OG per page and per listing), redirects, translations.
- **Scrape queue** review (internal lead tool, see §2).
- **Settings:** site name, currencies/rates, email/SMTP, WhatsApp number, analytics IDs, API keys, rate limits, maintenance mode.
- Activity log, backups (spatie/laravel-backup), cache clear button.

## 11. Security & compliance
HTTPS + HSTS; password hashing (bcrypt/argon); 2FA for admin/dealers (Filament plugin); CSRF, XSS escaping, SQL via Eloquent; honeypot + reCAPTCHA/Turnstile; file upload whitelist; rate limiting; daily DB + media backup; GDPR/Philippine **Data Privacy Act** consent + delete-my-data; dealer KYC; "Report listing" + scam warning banner; **never take payments/deposits for islands on-site** (v1).

## 12. Deployment
- Hosting: any PHP 8.3 host / VPS (2 GB RAM is enough), Nginx + PHP-FPM + MariaDB, **Cloudflare** free CDN, Let's Encrypt.
- Folder: `app/ routes/ resources/views/ public/ database/ storage/ scrapers/` (Python scripts + cron).
- Cron: `schedule:run` each minute (expiry, alerts, sitemap, backups); scraper weekly.
- CI: simple `git pull && composer install --no-dev && php artisan migrate --force && php artisan optimize`.

## 13. Files to create (MVP)
```
app/Models/{Island,Dealer,Enquiry,Favourite,SavedSearch,Page,Banner}.php
app/Filament/Resources/{IslandResource,DealerResource,UserResource,EnquiryResource,PageResource,BannerResource,ScrapeQueueResource}.php
app/Filament/Pages/SiteSettings.php
app/Http/Controllers/Api/V1/{Island,Auth,Enquiry,Favourite,Dealer}Controller.php
app/Http/Controllers/Web/{Home,Island,Page,Dealer,Account}Controller.php
app/Policies/*.php
routes/{web.php,api.php}
database/migrations/*  database/seeders/{Roles,Demo}Seeder.php
resources/views/{layouts/app,home,islands/index,islands/show,account/*,dealer/*,components/*}.blade.php
public/{css/app.css,js/app.js,fonts/}
scrapers/{fetch_lists.py,parse_facts.py,config.yaml}
.env.example  README.md  nginx.conf
```

## 14. Roadmap
| Phase | Weeks | Deliverable |
|---|---|---|
| 0 | 1 | Domain, hosting, brand, wireframes, legal pages |
| 1 | 2–3 | DB, auth + roles, island CRUD (admin), public listing + detail pages |
| 2 | 4 | Dealer panel, enquiries/leads, favourites, email |
| 3 | 5 | API v1 + docs, CMS blocks/menus/banners from admin |
| 4 | 6 | Animations/polish, SEO, caching, Lighthouse tuning |
| 5 | 7 | Lead-scraper + import tools, seed ~100 listings via permission/feeds |
| 6 | 8 | Security review, backups, launch |
Later: payments for featured plans, booking calendar, mobile app on same API, multi-language.

## 15. Success metrics
Lighthouse ≥ 90; listing page < 1 s TTFB cached; 100+ verified listings at launch; enquiry conversion ≥ 3%; zero unverified-title listings without a warning badge.

## 16. Risks
| Risk | Mitigation |
|---|---|
| Copyright / ToS from scraping | Facts-only queue + permission + own dealer uploads |
| Fake/scam listings | Dealer KYC, title badge, report button, admin moderation, no on-site deposits |
| Foreign-ownership confusion | Clear legal guide + lease/corporation info on every PH listing |
| Slow with big images | WebP/AVIF, CDN, lazy-load |
| Scope creep | Ship MVP (Phases 1–4) first |
