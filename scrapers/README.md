# Lead finder

Finds island owners to **invite** to list on The Unique Island. It is a research aid, not a content source.

## The rules it follows (enforced in code and tested)

* Visits **only** the sitemaps and listing pages of: `theluxeguide.com`, `privateislandlistings.com`, `island-seeker.com`, `vladi-private-islands.de`, `islandsproperties.com`.
* **Never** `onepropertee.com` or `mondinion.com` (blocked, including sub-domains). Any other site is refused too.
* Reads `robots.txt` before every site and skips every disallowed page; honours `Crawl-delay` if it is larger than our own delay.
* Waits **at least 2 seconds between any two requests**.
* Identifies itself: `TheUniqueIslandBot (contact: <your email>)`. You must supply the email.
* Skips pages that look members-only, paywalled or login-protected, and anything that answers 401/402/403.
* Stores **facts only**: title, country, price, currency, size (hectares) and the link. **No descriptions, no photos, no contact details.**
* Output is for outreach. Leads are never published on the website.

If a site owner asks you to stop, remove that site from `sites.py` and delete its leads.

## Setup (once)

Needs Python 3.10+.

```bash
cd scrapers
python -m venv .venv
.venv/Scripts/pip install -r requirements.txt      # Mac/Linux: .venv/bin/pip install -r requirements.txt
```

## Run

```bash
# see what it would read, without fetching any listing page
.venv/Scripts/python scrape_leads.py --contact you@yourdomain.com --dry-run

# read up to 25 listings from each site (about 1 minute per 30 pages because of the 2-second delay)
.venv/Scripts/python scrape_leads.py --contact you@yourdomain.com

# one site, more pages
.venv/Scripts/python scrape_leads.py --contact you@yourdomain.com --site island-seeker.com --max-pages 100
```

You can also set `SCRAPER_CONTACT=you@yourdomain.com` instead of `--contact`. Results are appended to `out/leads.csv`; running again skips links it already has.

**Before the first real run:** open each site's `robots.txt` and terms in your browser and confirm that automated reading of public listing pages is allowed.
Do a `--dry-run` first and check that the listed URLs really are listing pages. The URL patterns in `sites.py` are best guesses; adjust `include`/`exclude`
per site if needed. The tool has been tested only against a local test server, not against the real sites.

## Then

1. Admin → **Leads → Import leads.csv**. The report shows what was added, already queued, or refused.
2. For each lead: **Outreach text** (a polite invitation you send yourself) → mark **Contacted** → when the owner agrees, **Got permission**.
3. Ask the owner to create a host account and list the island themselves, with their own text and photos.

## Tests

```bash
.venv/Scripts/python -m unittest discover -s tests -v
```

They run against a tiny local web server and check: blocked and unapproved sites are refused, robots.txt is obeyed, the 2-second delay is applied, the contact email is required,
paywalled pages are skipped, and that no description or photo link ever reaches the CSV.
