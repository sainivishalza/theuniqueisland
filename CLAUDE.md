# The Unique Island (theuniqueisland.com)
# Stack: Laravel 13 + Filament 3 (^3.3.54) + Blade/Tailwind/Alpine/htmx · MySQL (SQLite dev) · PHP 8.3 · No Node on server

Worldwide island marketplace: buy, rent, hosts list their own island. Spec: `PRD.md` + `CLAUDE_CODE_MASTER_PROMPT.md`. Phase briefs: `prompts/phase-N.md` (run with `/phase N`). State: `HANDOFF.md` — read at session start, update after every accepted phase.
Laravel is already scaffolded in this folder; never run `composer create-project`.

## Stack
Filament 3 at /admin · Blade + Tailwind + Alpine.js + htmx + AOS + Swiper + GLightbox + Leaflet · Sanctum API at /api/v1 (docs: Scramble) · Roles via spatie/permission: super_admin, admin, host, user.

## Commands
- Dev: `composer dev` or `php artisan serve` (+ `npm run dev`, local only) · Test: `php artisan test --compact` · Format: `vendor/bin/pint --dirty`
- Build assets (local only): `npm run build` → commit `public/build/`
- PHP/Composer live in `C:\Users\user\php` (on user PATH)

## Architecture (key paths)
- Admin: `app/Filament/Resources/` · Web controllers: `app/Http/Controllers/Web/` · API: `app/Http/Controllers/Api/V1/`
- Shared logic (web + API): `app/Actions/*` · Models: `app/Models/` · Views: `resources/views/` · Migrations: `database/migrations/`
- Deploy docs: `DEPLOY.md`

## Hard rules
- Production = PHP only (Hostinger shared). NO Node/Redis/Docker on server. Cache/session = file, queue = database (cron `schedule:run`).
- LESS CODE: Filament resources + Spatie packages before custom code. No new package without a reason.
- Controllers thin; web and API share `app/Actions/*`. Every model has a Policy; validate with FormRequests; every new route needs a policy or middleware.
- Eager-load relations (no N+1). Price/currency = decimal, never float.
- Images go through medialibrary → WebP (thumb 400 / card 800 / hero 1600).
- API responses use `{ data, meta, links }`.
- No on-site payments/deposits. Show ownership/title badge + scam warning on listings.
- Scraper = facts only, respects robots.txt; never scrape onepropertee.com or mondinion.com; never publish scraped photos/text; never auto-publish from `scrape_queue`.
- Never commit `.env`; never hardcode secrets.
- Design: navy #0B1D2A, teal #1AA6B7, sand #F4EBDD, gold #C9A24B; Playfair Display + Inter; honour prefers-reduced-motion. Colours via CSS variables (admin-editable).
- Perf: Lighthouse mobile >= 90, page < 800KB, WebP, lazy-load.

## Token discipline
- Read only files you need; use Boost `search-docs`/`database-schema` instead of guessing or reading vendor/.
- Reply short: no recaps or code echo — "done + what changed + next". Don't re-read files you just wrote; pipe long output through `tail -20`.
- Batch independent tool calls. Delegate focused work to subagents in `.claude/agents`.
- One phase at a time. After a phase: run tests, update HANDOFF.md, stop.

## Subagents
laravel-specialist · php-pro · ui-designer + frontend-developer · api-designer · database-optimizer · performance-engineer · security-auditor · code-reviewer · seo-specialist

> For backend work, also read `.claude/skills/laravel-conventions.md`
