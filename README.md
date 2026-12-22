# The Unique Island

A marketplace for private islands: visitors search, filter and map islands to **buy or rent**; hosts list their own island; admins run
everything from a control panel; partners can use a documented API. Production target: Hostinger shared hosting (PHP only, no Node, no Redis).

* Laravel 13 · PHP 8.5 · Filament 5 admin at `/admin` · Blade + Tailwind 4 + Alpine + htmx + Leaflet · Sanctum API at `/api/v1` (docs at `/docs/api`)
* MySQL in production, SQLite locally · file cache + database queue (run by one cron line)
* Deploying? Go straight to **[DEPLOY.md](DEPLOY.md)**.

## Contents

[Run it locally](#run-it-locally) · [Admin guide](#admin-guide) · [Host and visitor features](#host-and-visitor-features) · [Importing and exporting islands](#importing-and-exporting-islands) ·
[Lead scraper](#lead-scraper-and-outreach) · [API quickstart](#api-quickstart) · [Backups](#backups) · [Launch checklist](#launch-checklist) · [Troubleshooting](#troubleshooting) · [Project map](#project-map)

## Run it locally

You need PHP 8.5 (8.4 still works; with the `mbstring`, `intl`, `gd`, `exif`, `zip`, `pdo_sqlite` extensions), Composer 2, Node 20+ and Git. On Windows,
[Laravel Herd](https://herd.laravel.com) installs PHP, Composer and Node together.

```bash
composer install
npm install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
touch database/database.sqlite   # PowerShell: New-Item database/database.sqlite
php artisan migrate --seed       # prints the admin password ONCE: copy it
php artisan storage:link
npm run build                    # or `npm run dev` while editing front-end code
php artisan serve                # http://127.0.0.1:8000
```

* Admin: <http://127.0.0.1:8000/admin>, login `admin@theuniqueisland.com` with the printed password. You must change it at the first login.
* Demo data (30 islands, 3 hosts, 5 users) is created by `--seed`. Demo logins: `demo-host1@example.test` (and 2, 3) and `demo-user0@example.test`, password `password`. **Local use only.**
* Emails are written to `storage/logs/laravel.log` locally. To process queued mail run `php artisan queue:work --stop-when-empty`.
* Checks: `composer check` (style, all tests, dependency audit) or just `php artisan test --compact` (about 120 tests) and, for the scraper, `scrapers/.venv/Scripts/python -m unittest discover -s scrapers/tests` (see its README).
* Formatting: `vendor/bin/pint --dirty`.

## Admin guide

Everything below is in **/admin**. Changes show on the public site within seconds (the page cache clears itself when you save).

**Listings (Islands).** Tabs for Basics, Location, Pricing, Details, Media (photos, private ownership documents), SEO and Moderation.
Listings submitted by hosts arrive as **Pending**: use *Approve* or *Reject* on the row (or select several and use the bulk actions). The host is emailed.
*Feature* puts an island on the home page carousel. Filter by *Status* = Pending to see what needs review.

**Hosts.** New host applications appear in *Hosts* as **pending**. Open the *ID document* action to see the uploaded document, then *Approve* (gives the host role and emails them) or *Reject*.

**Enquiries and reviews.** *Enquiries* is the inbox of every enquiry; hosts see only their own. *Reviews* holds guest reviews waiting for moderation: *Approve* publishes them.

**Content (menu group "Content").**
* **Pages**: build pages from blocks (Hero, Text, Image + text, Island grid, Country tiles, FAQ, Call to action, Testimonials, Stats, Raw HTML). The slug becomes the address: slug `about` shows at `/about` and replaces the built-in About page.
  Create terms/privacy pages with slugs `terms` and `privacy` for your lawyer-approved text. A page with the slug `home` adds blocks to the home page (section *blocks*).
  Guides use the same editor with *Kind = Guide*.
* **Menus**: header and footer links; drag to reorder; leave a menu empty to use the default links.
* **Banners**: a top bar or a popup, with start/end dates and the exact pages it shows on (leave blank for all pages). Visitors can dismiss it.
* **FAQs, Testimonials, Redirects**: simple lists. A redirect sends an old address (for example `/old-page`) to a new URL when that old address would otherwise show "not found".
* **Site settings**: site name, logo and favicon (paste an image URL), the four brand colours, contact email, WhatsApp, social links, default currency and **exchange rates**,
  the order of home page sections (type the section names in order: `hero, featured, near_you, destinations, blocks, how_it_works, host_cta, testimonials, guides`;
  leave one out to hide it), footer text, cookie text, optional hero video URL and analytics ID (loaded only for visitors who accept cookies).

**Integrations.** *API keys* (create a key for a partner, copy it when shown: it is displayed once; *Rotate* issues a new one), *Leads* (see below), *Activity log* (who changed what).

**People.** *Users* lists accounts. Roles are `super_admin`, `admin`, `host`, `user`. Admins need two-factor login in production.

## Host and visitor features

* Visitors: search and filter, grid or map, compare up to 3, favourites, saved searches with email alerts, enquiries and booking requests, currency switcher, reviews after a completed enquiry, download or delete their data (*Account → Profile*).
* Hosts: apply at `/host/become` (ID document), then use `/host` for the six-step listing wizard (min. 5 photos with alt text), availability calendar, enquiry inbox and stats.
  A listing goes **live only after an admin approves it**. The site never takes payments or deposits.

## Importing and exporting islands

*Admin → Islands → Import / export*:

1. **Download CSV template** and fill it in (or *Export all* to get a file in the same format).
2. **Import CSV / Excel**, leave **Check only** ticked and upload. A report (downloadable CSV) lists every row as *valid*, *duplicate* or *error* with the reason.
3. Fix problems, upload again with *Check only* **unticked**. Rows are imported as **drafts** (never live), assigned to the host you pick (optional). Publish them after review.

Duplicates are the same title in the same country (ignoring words like "Island" and "Cay"), or the same country within about 1 km, whether already on the site or earlier in the file.
Only enter data you are entitled to use: write your own descriptions, upload your own photos.

## Lead scraper and outreach

`scrapers/` contains a small Python tool that finds **leads** (owners to invite) from the public sitemaps of five approved sites. It records **facts only**
(title, country, price, size, link). It never copies descriptions or photos, never visits `onepropertee.com` or `mondinion.com`, obeys `robots.txt`, identifies itself,
waits 2 seconds between requests and skips members-only pages. Full details and the setup commands are in [scrapers/README.md](scrapers/README.md).

Outreach flow: run the scraper → *Admin → Leads → Import leads.csv* → for each lead use **Outreach text** to get a polite invitation you send yourself →
mark the lead *Contacted* → when the owner agrees, mark *Got permission* and invite them to create a host account and list their island themselves.
**Never publish a lead as a listing.** Stop contacting anyone who asks you to.

## API quickstart

Interactive docs: `/docs/api` (open locally; admin-only in production). OpenAPI file: `docs/openapi.json` (import into Postman or Insomnia; regenerate with `php artisan scramble:export`).

```bash
# search (no login): same filters as the website
curl "https://www.theuniqueisland.com/api/v1/islands?listing=sale&country=PH&max_price=500000&per_page=5"

# sign in and call a protected endpoint
TOKEN=$(curl -s -X POST https://www.theuniqueisland.com/api/v1/auth/login \
  -H 'Content-Type: application/json' -d '{"email":"you@example.com","password":"your-password"}' | jq -r .token)
curl -H "Authorization: Bearer $TOKEN" https://www.theuniqueisland.com/api/v1/me
```

Limits: 60 requests/minute anonymous, 120 signed in, or the limit of the partner key sent as `X-API-Key`. Errors always look like `{"error": {"code": "...", "message": "...", "details": {...}}}`.

## Backups

Every night at 01:30 the scheduler saves the database and `storage/app` (photos and private documents) to `storage/app/<site name>/`, cleans old backups and checks their health.
Failures are emailed to `BACKUP_NOTIFY_EMAIL`. **These backups live on the same server.** Before launch either download them regularly from *File Manager* or configure an off-server disk in `config/backup.php`.
Run one now with `php artisan backup:run`. To restore: unzip the backup, import the `.sql` into the database (phpMyAdmin) and copy the `storage` files back.

## Launch checklist

Full version with explanations: [DEPLOY.md, section 13](DEPLOY.md#13-go-live-checklist).

- [ ] PHP 8.5, SSH, MySQL, cron available on the plan; site loads over `https://www.`
- [ ] `.env` set from `.env.production.example`; `php artisan app:preflight` shows no `[FAIL]`
- [ ] **Admin password changed** and two-factor login set up
- [ ] **Demo data removed**: `php artisan demo:purge`
- [ ] Site settings filled in; exchange rates updated (shipped rates are placeholders)
- [ ] Terms and Privacy replaced with lawyer-approved pages
- [ ] Cron job running; test email received; backup taken and copied off the server
- [ ] Test host journey done end to end (apply, approve, list, approve listing, enquiry email)
- [ ] Sitemap submitted in Google Search Console; Lighthouse run on the live site

## Troubleshooting

| Problem | Fix |
|---|---|
| `Class ... not found` / odd errors after pulling changes | `composer install` then `php artisan optimize:clear` |
| Page shows old content | `php artisan app:flush-page-cache` (saving in the admin does this automatically) |
| Styles missing | `npm run build` |
| Photos do not show | `php artisan storage:link` |
| No emails locally | They are logged; run `php artisan queue:work --stop-when-empty` |
| Tests run out of memory | Set `memory_limit = 512M` in php.ini |
| Can't log in to admin | Reset: `php artisan tinker --execute 'App\Models\User::where("email","admin@theuniqueisland.com")->first()->update(["password"=>"NewLongPassword123!","must_change_password"=>true]);'` |
| A command prints PHP version errors | Use PHP 8.5: `php -v` |

More detail for servers: [DEPLOY.md section 15](DEPLOY.md#15-if-something-goes-wrong). History of decisions and gotchas: [HANDOFF.md](HANDOFF.md). How the code is organised and what to improve next: [docs/architecture.md](docs/architecture.md), [docs/improvements.md](docs/improvements.md).
Reports: [docs/perf.md](docs/perf.md), [docs/security.md](docs/security.md).

## Project map

```
app/Actions/Islands      search + readiness logic shared by web and API
app/Filament             admin panel (resources, pages)
app/Http/Controllers     Web/, Host/, Account/, Api/V1/
app/Support              importers, page cache, currency, API errors
resources/views          Blade pages, components, CMS block partials
database/                migrations, seeders, settings
scrapers/                lead finder (Python) with its own README and tests
scripts/deploy.sh        one-command deploy over SSH
docs/                    perf.md, security.md, openapi.json
tests/Feature            Pest tests
```
