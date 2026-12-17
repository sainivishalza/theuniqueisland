# Phase 4 - CMS and API
Use api-designer + laravel-specialist.
1. **Front-end CMS from admin**: `pages` with Filament Builder blocks (Hero, Text, Image+Text, Island Grid, Country Tiles, FAQ, CTA, Testimonials, Stats, Raw HTML) rendered by Blade partials; menus (header/footer, drag-sort); banners/popups (schedule + page targeting); home section order/visibility; per-page and per-island SEO; redirects; theme colours/logo/fonts (CSS variables from SiteSettings). Admin can change the whole site without code.
2. **API v1** `/api/v1` (Sanctum, API Resources, spatie query-builder filters, shared Actions from Phase 2):
   - Public: islands (all filters), islands/{slug}, similar, availability, countries, hosts, hosts/{id}, pages/{slug}, settings/public, guides, POST enquiries.
   - Auth: register, login, logout, forgot/reset, social, GET/PUT /me.
   - User: favourites, saved-searches, enquiries, reviews.
   - Host: CRUD host/islands, POST host/islands/{id}/media, availability, enquiries, stats.
   - Admin: moderation, users, pages, banners, settings.
   Rate limits 60/min public, 120/min authed; uniform error JSON; pagination; ETag/cache headers; CORS config.
3. Scramble docs at /docs/api (restrict in production to admins or keep public read-only). Export Postman/OpenAPI to docs/openapi.json.
4. Pest API tests for every endpoint group (happy path + authz + validation).
5. API keys for partners (table + middleware + Filament resource, per-key rate limit).
Done when: admin edits home page blocks/menus/colours live; API docs render; `php artisan test --compact` green.
