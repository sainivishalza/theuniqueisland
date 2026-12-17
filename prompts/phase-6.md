# Phase 6 - Tools and launch (Hostinger)
1. **Import tools:** Filament CSV/Excel import + export for islands (maatwebsite/excel), duplicate detection (title+country+coords), validation report.
2. **Lead scraper** in `scrapers/` (Python 3, requests + BeautifulSoup, requirements.txt): sitemaps of theluxeguide.com, privateislandlistings.com, island-seeker.com, vladi-private-islands.de, islandsproperties.com ONLY. Check robots.txt in code, 1 req / 2 s, own User-Agent "TheUniqueIslandBot (contact: <email>)", facts only (title, country, price, size, source_url) -> `scrapers/out/leads.csv` -> import into `scrape_queue` via Filament. NEVER scrape onepropertee.com / mondinion.com / paywalled pages; never copy photos or descriptions. README explains outreach flow (contact owner -> invite to list).
3. **DEPLOY.md** for Hostinger (domain www.theuniqueisland.com, force HTTPS + www): 
   - Check plan has SSH + PHP 8.2/8.3 + MySQL; set PHP version and extensions in hPanel.
   - Layout: app at `~/domains/theuniqueisland.com/laravel`, public_html -> Laravel `public` (symlink or index.php edit) - document both.
   - Create MySQL DB/user; production `.env` template (APP_ENV=production, APP_DEBUG=false, APP_URL, CACHE/SESSION=file, QUEUE=database, MAIL via Hostinger SMTP).
   - Commands: `composer install --no-dev -o`, `php artisan key:generate migrate --force storage:link optimize filament:optimize`, permissions.
   - Cron every minute: `php /home/USER/domains/theuniqueisland.com/laravel/artisan schedule:run` (queue:work --stop-when-empty inside scheduler).
   - Cloudflare free CDN, Search Console + sitemap submit, email deliverability (SPF/DKIM).
4. `scripts/deploy.sh`: local build (npm run build), `composer install --no-dev` into a temp dir, zip, upload via SFTP/rsync (config via env), remote migrate + optimize.
5. **README.md**: setup, admin guide (how to edit pages/menus/banners/settings, approve hosts/listings, import CSV, run scraper), API quickstart, troubleshooting.
6. Final: `demo:purge` instructions, change admin password, remove is_demo data, run /review and /perf one last time, tag v1.0.
Done when: DEPLOY.md can be followed by a non-developer; site live checklist in README.
