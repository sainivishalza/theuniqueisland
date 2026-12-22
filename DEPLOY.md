# Deploying The Unique Island to Hostinger

This guide is written for someone who is comfortable following steps but is not a developer. Every command can be copied as is.
Replace `USER` with your Hostinger username (shown in hPanel under *Hosting → Manage → SSH Access*).

> **Read this first: PHP version.** This application runs on **PHP 8.5** (Hostinger offers it; the code also works on 8.4, which is the minimum in `composer.json`). Older plans or
> shared hosting that only offers PHP 8.2/8.3 **cannot run it**. Step 1 checks this before you spend any time.
> hPanel menus change from time to time; if a label below is slightly different, look for the same word nearby.

## Contents

1. [Check the hosting plan](#1-check-the-hosting-plan)
2. [Domain, HTTPS and www](#2-domain-https-and-www)
3. [Create the database](#3-create-the-database)
4. [Folder layout](#4-folder-layout)
5. [Upload the site](#5-upload-the-site) (manual, or with the deploy script)
6. [Production settings (.env)](#6-production-settings-env)
7. [First-time commands](#7-first-time-commands)
8. [Make the public folder work](#8-make-the-public-folder-work)
9. [The scheduler (cron)](#9-the-scheduler-cron)
10. [Email](#10-email)
11. [Cloudflare (optional but recommended)](#11-cloudflare-optional-but-recommended)
12. [Google Search Console](#12-google-search-console)
13. [Go-live checklist](#13-go-live-checklist)
14. [Updating the site later](#14-updating-the-site-later)
15. [If something goes wrong](#15-if-something-goes-wrong)

---

## 1. Check the hosting plan

In hPanel open your hosting plan and confirm all of these. If any is missing, upgrade the plan or choose a VPS before continuing.

| Need | Where to check | Required |
|---|---|---|
| **SSH access** | *Advanced → SSH Access* (enable it, note host, port and username) | Yes |
| **PHP 8.5** | *Advanced → PHP Configuration* → choose **PHP 8.5** | Yes |
| **MySQL / MariaDB** | *Databases → Management* | Yes |
| **Cron jobs** | *Advanced → Cron Jobs* | Yes |
| Free SSL | *Security → SSL* | Yes |
| Git or File Manager | *Advanced → Git* / *Files → File Manager* | One of them |

**PHP extensions.** In *Advanced → PHP Configuration → PHP extensions* tick these (most are on by default):
`mbstring, openssl, pdo_mysql, curl, fileinfo, zip, intl, gd, exif, xml, ctype, tokenizer, bcmath`.
Under *PHP options* set `memory_limit` to **256M** or more, `upload_max_filesize` to **20M** and `post_max_size` to **25M**
(hosts upload photos up to 10 MB each).

Test it over SSH (Step 4 shows how to log in): `php -v` must print `PHP 8.5.x`. If it prints an older version, the *command line*
PHP may differ from the website PHP. Run `ls /opt/alt/` or ask Hostinger support how to select 8.5 for SSH
(often `alias php=/opt/alt/php85/usr/bin/php` in `~/.bashrc`, or `/usr/bin/php8.5`).

Composer: run `composer --version`. If it is missing, install it once in your home folder:
`curl -sS https://getcomposer.org/installer | php && mkdir -p ~/bin && mv composer.phar ~/bin/composer && echo 'export PATH=$HOME/bin:$PATH' >> ~/.bashrc && source ~/.bashrc`

## 2. Domain, HTTPS and www

1. Point `theuniqueisland.com` at this hosting plan (if the domain is registered at Hostinger it is automatic; otherwise change the nameservers or the A record as Hostinger shows under *Domains*).
2. *Security → SSL*: install the free SSL for `theuniqueisland.com` **and** `www.theuniqueisland.com`. Wait until it shows *Active*.
3. The file `public/.htaccess` already redirects `http://` to `https://` and `theuniqueisland.com` to `www.theuniqueisland.com`
   (only for that domain, so local testing is unaffected). Hostinger's own *Force HTTPS* switch can also be turned on; both together are fine.

## 3. Create the database

*Databases → Management → Create a new MySQL database and database user.* Choose a name, a user and a **long random password**.
Write down: database name, user, password. The host is `localhost`.

## 4. Folder layout

Log in over SSH (hPanel shows the exact command, usually `ssh -p 65002 USER@IP`).

```
/home/USER/domains/theuniqueisland.com/
├── laravel/       ← the application (NOT reachable from the internet)
└── public_html/   ← what visitors can reach (points at laravel/public)
```

Create the application folder:

```bash
mkdir -p ~/domains/theuniqueisland.com/laravel
```

**Why two folders?** Everything except `public/` (your code, `.env` with passwords, uploaded ownership documents) must stay out of the web root.

## 5. Upload the site

### Option A: with the deploy script (recommended)

On your own computer, in the project folder, in **Git Bash** (comes with Git for Windows) or a Mac/Linux terminal:

```bash
export DEPLOY_HOST=your-server-ip DEPLOY_PORT=65002 DEPLOY_USER=USER
export DEPLOY_PATH=/home/USER/domains/theuniqueisland.com/laravel
bash scripts/deploy.sh
```

It builds the site, packs it, uploads it and runs the update commands. (On Windows, if it says composer is missing, add `export COMPOSER_CMD="php /c/path/to/composer.phar"`.) Try `DRY_RUN=1 bash scripts/deploy.sh` first: it builds the
package and shows what it would upload without connecting. Set up SSH keys (`ssh-copy-id -p 65002 USER@IP`) so it does not ask for the password each time.
The first time, do Steps 6 to 9 once by hand; after that every update is one command (Step 14).

### Option B: manual upload

1. On your computer: `npm ci && npm run build`, then `composer install --no-dev --optimize-autoloader` in a **copy** of the project.
2. Zip the copy **without** `.env`, `node_modules`, `.git`, `storage/logs` and `storage/framework/cache`. Upload the zip with *File Manager* into `~/domains/theuniqueisland.com/laravel/` and extract it there.
3. Make sure the folders `storage` and `bootstrap/cache` exist (create them if missing).

## 6. Production settings (.env)

Copy the template and edit it:

```bash
cd ~/domains/theuniqueisland.com/laravel
cp .env.production.example .env
nano .env        # Ctrl+O then Enter saves, Ctrl+X exits
```

Fill in at least: `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (from Step 3) and the `MAIL_*` lines (Step 10). Keep these exactly:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://www.theuniqueisland.com
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
SESSION_DRIVER=file
QUEUE_CONNECTION=database
```

**Never** put `.env` in a zip you share, in an email or in Git. Anyone with it can read your database.

## 7. First-time commands

Still in `~/domains/theuniqueisland.com/laravel` over SSH:

```bash
composer install --no-dev --optimize-autoloader      # skip if you used the deploy script
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force     # roles, the admin account, countries, starter guides. Prints the admin password ONCE: copy it now
php artisan storage:link
php artisan optimize
php artisan filament:optimize
chmod -R ug+rwX storage bootstrap/cache
```

* **Do not** run plain `php artisan db:seed` on the live site: it would also add the 30 demo islands (`ProductionSeeder` above adds none). If that ever happens, run `php artisan demo:purge`.
* `ProductionSeeder` prints something like `admin@theuniqueisland.com / <random password>`. Copy it immediately. You are forced to change it at the first login to `/admin`.
  If you lose it: `php artisan tinker --execute 'App\Models\User::where("email","admin@theuniqueisland.com")->first()->update(["password"=>"NewLongPassword123!","must_change_password"=>true]);'`.
* Production requires **two-factor login for admins**: at the first login the admin panel asks you to scan a QR code with an authenticator app (Google Authenticator, Authy, 1Password...). Save the recovery codes it shows.

## 8. Make the public folder work

Visitors must reach `laravel/public`. Choose **one** option.

### Option A: symlink (simplest)

```bash
cd ~/domains/theuniqueisland.com
mv public_html public_html.backup          # keep Hostinger's placeholder page, just in case
ln -s laravel/public public_html
```

Then run `php artisan storage:link` again inside `laravel` if photos do not show. If Hostinger recreates `public_html` or the symlink is refused, use Option B.

### Option B: copy `public/` and point it at the app

```bash
cd ~/domains/theuniqueisland.com
cp -r laravel/public/. public_html/
cp laravel/scripts/public_html_index.php public_html/index.php     # the same file with the ../laravel paths
ln -s ../laravel/storage/app/public public_html/storage             # makes uploaded photos visible
```

With Option B you must copy `laravel/public/build` into `public_html/build` after **every** update (the deploy script does it when you set `DEPLOY_PUBLIC=/home/USER/domains/theuniqueisland.com/public_html`).

Check: open `https://www.theuniqueisland.com`. You should see the home page. `https://www.theuniqueisland.com/admin` shows the admin login.

## 9. The scheduler (cron)

One cron job runs everything: the sitemap, saved-search emails, backups and the **email queue** (shared hosting cannot run background workers).
*Advanced → Cron Jobs*, create a job that runs **every minute**:

```
* * * * * /usr/bin/php8.5 /home/USER/domains/theuniqueisland.com/laravel/artisan schedule:run >> /dev/null 2>&1
```

Use the PHP path Hostinger shows for 8.5 (it may be `/usr/bin/php`, `/opt/alt/php85/usr/bin/php` or similar; `which php` over SSH after selecting 8.5).
Test it by hand: `php artisan schedule:list` should list `queue:work`, `backup:run`, `sitemap:generate` and others.
**Watch it:** `https://www.theuniqueisland.com/health` answers 200 when the database, cache, storage, queue and this cron job are healthy, and 503 when something is wrong (for example, the cron job stopped ten minutes ago). Point a free uptime monitor (UptimeRobot, Better Stack) at it and have it email you on a 503.

**Without this cron job no emails are sent** (enquiries, approvals, alerts) and no backups run.

## 10. Email

Create a mailbox in hPanel (*Emails → Email Accounts*), for example `hello@theuniqueisland.com`, then in `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=hello@theuniqueisland.com
MAIL_PASSWORD=the-mailbox-password
MAIL_FROM_ADDRESS=hello@theuniqueisland.com
MAIL_FROM_NAME="The Unique Island"
BACKUP_NOTIFY_EMAIL=you@yourpersonalemail.com
```

Then `php artisan config:clear && php artisan optimize` and send a test:
`php artisan tinker --execute 'Mail::raw("Test", fn($m) => $m->to("you@yourpersonalemail.com")->subject("Test"));'` (it is queued, so wait one minute for the cron job).

**Deliverability (so emails do not land in spam).** In *Domains → DNS / Zone* make sure these exist (hPanel adds most automatically for Hostinger email; check them):

* **SPF**: a TXT record on the domain like `v=spf1 include:_spf.mail.hostinger.com ~all`.
* **DKIM**: the CNAME/TXT records shown in *Emails → Manage → DKIM*. Turn it on.
* **DMARC**: a TXT record on `_dmarc` such as `v=DMARC1; p=none; rua=mailto:you@yourpersonalemail.com`. Start with `p=none`, tighten later.

Check the result by sending a message to a free mail-tester service or to a Gmail address and viewing *Show original* (SPF, DKIM, DMARC should say PASS).

## 11. Cloudflare (optional but recommended)

A free Cloudflare account puts a cache and firewall in front of the site and speeds it up worldwide.

1. Add the domain at cloudflare.com (free plan), then change the domain's **nameservers** to the two Cloudflare gives you.
2. DNS: keep `theuniqueisland.com` and `www` pointing to the Hostinger IP, **proxied** (orange cloud).
3. *SSL/TLS*: set the mode to **Full (strict)** (Hostinger's SSL is already installed).
4. *Caching*: leave the defaults. Do **not** cache `/admin*`, `/api*`, `/login`, `/account*` or `/host*`: add a Cache Rule "Bypass cache" for those paths. The site already caches public pages itself.
5. Optional: *Security → Turnstile* gives you free bot-protection keys. Put them in `.env` as `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET`, then `php artisan optimize`. Forms then show a check automatically.

## 12. Google Search Console

1. Go to search.google.com/search-console, *Add property → Domain*, enter `theuniqueisland.com`, and add the TXT record Google shows in your DNS.
2. In *Sitemaps* submit `https://www.theuniqueisland.com/sitemap.xml`. The file is regenerated every day by the cron job. To create it now: `php artisan sitemap:generate`.
3. Use *URL inspection* on the home page and one island page and click *Request indexing*.

## 12a. Exchange rates, newsletter, moderators, data retention

* **Exchange rates** refresh every day at 04:00 from a free feed (`rates:update`). If the feed is down or looks wrong the old rates stay. The footer credits the feed, which its terms ask for. Check with `php artisan rates:update`.
* **Newsletter:** Admin, *Send newsletter*. Always press *Send me a test* first. A send is released 30 emails a minute (`NEWSLETTER_PER_MINUTE`) because shared hosting limits outgoing mail; ask Hostinger for your hourly limit and lower the number if it is smaller. Only confirmed subscribers get it, and each email carries their own unsubscribe link.
* **Moderators:** Admin, *Users*, open a person and pick the *moderator* role (only a super admin can). Moderators can review listings, hosts, reviews and enquiries; they cannot see users, settings, API keys, the activity log, pages or bulk import, and cannot delete.
* **Data retention:** `data:prune` runs daily at 04:30. Enquiries (and the replies to them) are deleted after 24 months (`RETENTION_ENQUIRIES_MONTHS`), signups that were never confirmed after a week, failed jobs after 30 days. Unsubscribed addresses are kept as the do-not-mail list.

## 12b. Backups: off-server copy and restore drill

A backup on the same server dies with the server, so the nightly backup (01:30, database + uploaded photos and ownership documents; **not** `.env`, code or `vendor/`) is also copied to an S3-compatible bucket. Any of these work: Backblaze B2 (cheap, has a free tier), Cloudflare R2, Wasabi, AWS S3.

1. Create a **private** bucket and a key that can only read and write that bucket.
2. Put this in the server's `.env` (template in `.env.example`):
   ```
   BACKUP_OFFSITE=true
   BACKUP_S3_KEY=...
   BACKUP_S3_SECRET=...
   BACKUP_S3_BUCKET=...
   BACKUP_S3_ENDPOINT=https://s3.<region>.backblazeb2.com   # leave empty for AWS S3
   BACKUP_S3_REGION=<region, or auto>
   BACKUP_ARCHIVE_PASSWORD=<long random password>
   ```
   The zip holds ownership documents and personal data, so **always set the password**. Store it in your password manager: without it a backup cannot be opened.
3. `php artisan config:clear && php artisan backup:run`, then `php artisan backup:list`. You should see one row for `local` and one for `offsite`, both healthy.
4. `php artisan app:preflight` now checks that backups leave the server and are encrypted. `/health` turns red (503) when the newest copy on **either** destination is older than 36 hours. Failures are also emailed to `BACKUP_NOTIFY_EMAIL`.
5. If the cloud is down on a given night, the local copy is still made and you get an email (`continue_on_failure`).

**Restore drill (do it once before launch, then every few months).** An untested backup is a hope, not a backup.
1. Download the newest zip from the bucket and open it with the password. It contains `db-dumps/*.sql` and `storage/app/...`.
2. On a spare folder or a staging site: create an empty database, import the SQL (`mysql -u USER -p DB < db-dumps/mysql-*.sql`), copy `storage/app/*` into the new `storage/app/`, point `.env` at the new database and run `php artisan storage:link`.
3. Open the site, log in to `/admin` and open one listing with photos and one ownership document.
4. Write down how long it took. That is your real recovery time.

Retention is set in `config/backup.php` (7 days of every backup, then thinner, capped at 5 GB). Set a lifecycle rule on the bucket as well if you want it to delete old files itself.

## 12c. 3D / immersive features
No new server needs. After `migrate --force`: check the `.glb` type with `curl -I https://www.theuniqueisland.com/storage/...glb` (should say `model/gltf-binary`; the `.htaccess` sets it), and that PHP allows uploads of 25 MB (`upload_max_filesize` 32M and `post_max_size` 40M in hPanel, PHP Configuration). Do not run `tours:demo` on production (it refuses). If the content security policy is ever switched from report-only to enforcing, allow `https://server.arcgisonline.com` for images (satellite map) and `https://www.gstatic.com` for connections (Draco-compressed 3D models). Esri's satellite tiles come with usage terms: keep the attribution, and review their terms for commercial use or choose a paid satellite provider before heavy traffic.

## 13. Go-live checklist

Tick every line before telling anyone about the site.

- [ ] `php -v` shows 8.5 and `https://www.theuniqueisland.com` loads (padlock shown).
- [ ] `http://theuniqueisland.com` redirects to `https://www.theuniqueisland.com`.
- [ ] `php artisan app:preflight` prints no `[FAIL]` lines (it checks debug off, secure cookies, https URL, real mail, queue, Turnstile, no default admin password).
- [ ] Logged in to `/admin`, changed the admin password and set up two-factor login.
- [ ] **Demo data removed**: `php artisan demo:purge` (nothing is left with *Demo data* ticked in Admin → Islands).
- [ ] Site settings filled in (Admin → Site settings): name, logo, contact email, WhatsApp, social links, currency rates (the shipped rates are **placeholders**, update them).
- [ ] Terms and Privacy pages replaced by text reviewed by a lawyer (Admin → Pages: create pages with the slugs `terms` and `privacy`, they override the drafts).
- [ ] Cron job added; after two minutes `php artisan schedule:list` shows recent runs and a test email arrived.
- [ ] A test host account applied, was approved, listed an island with 5 photos, and the admin approved it. An enquiry reached the host by email.
- [ ] Backups: `php artisan backup:run` works, `backup:list` shows `local` **and** `offsite` healthy, `BACKUP_ARCHIVE_PASSWORD` is set and saved in your password manager, and you did the restore drill (section 12b).
- [ ] Sitemap submitted in Search Console; `https://www.theuniqueisland.com/robots.txt` and `/sitemap.xml` open.
- [ ] Lighthouse (Chrome DevTools → Lighthouse, mobile) run on home and an island page; scores noted.

## 14. Updating the site later

With the deploy script (Step 5, Option A) run `bash scripts/deploy.sh` again. It puts the site in maintenance mode for a few seconds, replaces the code,
runs `php artisan migrate --force`, rebuilds caches, restarts the queue and clears the page cache. Your `.env`, uploaded photos and backups are never touched.

By hand: upload the new code, then
`php artisan down && php artisan migrate --force && php artisan optimize:clear && php artisan optimize && php artisan filament:optimize && php artisan app:flush-page-cache && php artisan queue:restart && php artisan up`.

## 15. If something goes wrong

| Symptom | Do this |
|---|---|
| White page or "500 Server Error" | Look at the last lines of `storage/logs/laravel.log` (`tail -50 storage/logs/laravel.log`). Common causes: wrong DB password in `.env`, `storage` not writable (`chmod -R ug+rwX storage bootstrap/cache`), wrong PHP version. |
| "No application encryption key" | `php artisan key:generate --force && php artisan optimize` |
| Photos missing | `php artisan storage:link`; with Option B check the `public_html/storage` symlink. |
| Changes do not show | `php artisan optimize:clear && php artisan app:flush-page-cache` then `php artisan optimize`. |
| No emails | Cron job missing or wrong PHP path; check `php artisan queue:work --stop-when-empty` by hand and the `failed_jobs` table. |
| CSS/JS missing (unstyled page) | The `public/build` folder was not uploaded (Option B: copy it into `public_html`). |
| Stuck in maintenance mode | `php artisan up` |
| Locked out of admin | Reset the password with the `tinker` command in Step 7. |
| A bad update | Restore the previous code upload, run `php artisan migrate:rollback` only if the update added a migration, then `php artisan optimize:clear`. |

Need to rebuild everything? Keep `.env` and `storage/`, replace the rest of `laravel/`, and run Step 7's `migrate`, `storage:link`, `optimize` lines again.
