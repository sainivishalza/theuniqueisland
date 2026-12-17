# Phase 1 - Foundation
Goal: working Laravel + Filament + auth/roles + database + island model + media + seed + base layout.
Do:
1. Confirm setup (`/install-check` passed). Configure Filament panel `admin` at /admin, brand colours from CLAUDE.md, login restricted to roles super_admin|admin.
2. Spatie permission: seed roles super_admin, admin, host, user + permissions. Admin user admin@theuniqueisland.com (random password printed once, force change).
3. Migrations + models + factories + policies from the DATA MODEL in CLAUDE_CODE_MASTER_PROMPT.md: users(extra cols), hosts, islands, island_availability, enquiries, favourites, saved_searches, reviews, countries, pages, menus, banners, faqs, testimonials, redirects, scrape_queue. Index filter columns (country_code, listing_type, status, sale_price, rent_price_night, area_ha, lat/lng).
4. Islands use medialibrary collections (photos, documents) with WebP conversions thumb 400 / card 800 / hero 1600. Translatable title/description/tagline.
5. Filament resources (generated, minimal custom code): Island, Host, User, Enquiry, Country. Island: tabs (Basics, Location with lat/lng, Pricing, Details, Media, SEO, Moderation actions approve/reject/feature).
6. Spatie settings class SiteSettings (name, logo, colours, contact, WhatsApp, socials, default currency, FX rates, analytics IDs, home section order) + Filament settings page.
7. Seeders: 10 countries, 30 demo islands (flag `is_demo`, one-click delete command `php artisan demo:purge`), 3 hosts, 5 users, FAQs, testimonials.
8. Base Blade layout `layouts/app.blade.php`: Tailwind config with brand colours as CSS variables, self-hosted fonts, sticky shrinking header, footer, Alpine + htmx + AOS init in `resources/js/app.js`, cookie banner, skeleton loader component, button/card/badge Blade components. Vite build -> commit public/build.
9. Tests (Pest): roles/policies, island CRUD via Filament, factory seeding.
Done when: `php artisan serve` shows a styled home placeholder; /admin works; tests pass.
