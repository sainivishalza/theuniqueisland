# Project: The Unique Island
# Stack: Laravel 13 + Filament 3 (^3.3.54) + Blade/Tailwind/Alpine/htmx · MySQL · PHP 8.3 · No Node on server

## Commands
- Dev: `php artisan serve` · Test: `php artisan test` · Format: `vendor/bin/pint`
- Build assets (local only): `npm run build` → commit `public/build/`

## Architecture (key paths)
- Admin: `app/Filament/Resources/` · Front controllers: `app/Http/Controllers/Web/`
- API: `app/Http/Controllers/Api/V1/` · Models: `app/Models/`
- Views: `resources/views/` · Migrations: `database/migrations/`
- Deploy docs: `DEPLOY.md`

## Conventions
- All queries must eager-load relations; no N+1
- Price/currency fields use decimal, never float
- Uploaded images go through medialibrary → WebP (thumb 400 / card 800 / hero 1600)
- API responses use a consistent `{ data, meta, links }` envelope
- Every new route needs a policy or middleware

## Never
- Never commit `.env`; never hardcode secrets
- Never run Node on the server
- Never auto-publish items from `scrape_queue`
- Never take payments or deposits on-site

## Session workflow
- Build spec lives in `PRD.md`; phase state lives in `HANDOFF.md`. Read `HANDOFF.md` at session start and update it after each accepted phase.
> For backend work, also read `.claude/skills/laravel-conventions.md`
