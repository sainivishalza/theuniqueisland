#!/usr/bin/env python3
"""Lead finder for The Unique Island.

Reads the public sitemaps of a few island-listing sites, and for each listing page records FACTS ONLY
(title, country, price, size, link) into a CSV that is imported into the admin "Leads" screen.
It never stores descriptions or photos, never visits the blocked sites, honours robots.txt, and waits at least 2 seconds
between requests. See README.md for the outreach flow.
"""
from __future__ import annotations

import argparse
import csv
import os
import re
import sys
import time
from dataclasses import dataclass
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import urljoin, urlparse
from urllib.robotparser import RobotFileParser

import requests
from bs4 import BeautifulSoup
from defusedxml import ElementTree as SafeET

from sites import PAYWALL_MARKERS, SITES, Site, host_of, is_blocked, site_for

MIN_INTERVAL = 2.0  # seconds between ANY two requests
MAX_SITEMAP_BYTES = 5_000_000
CSV_FIELDS = ["source", "source_url", "title", "country", "price", "currency", "size_ha", "scraped_at"]

COUNTRIES = [
    "Australia", "Bahamas", "Belize", "Brazil", "British Virgin Islands", "Canada", "Cayman Islands", "Chile", "Colombia", "Costa Rica", "Croatia",
    "Cuba", "Dominican Republic", "Ecuador", "Fiji", "Finland", "France", "French Polynesia", "Greece", "Grenada", "Honduras", "Indonesia", "Ireland",
    "Italy", "Jamaica", "Kiribati", "Madagascar", "Malaysia", "Maldives", "Mexico", "Micronesia", "Montenegro", "New Zealand", "Nicaragua", "Norway",
    "Palau", "Panama", "Papua New Guinea", "Philippines", "Portugal", "Saint Lucia", "Samoa", "Scotland", "Seychelles", "Solomon Islands", "Spain",
    "Sweden", "Thailand", "Tonga", "Turks and Caicos", "United Kingdom", "United States", "Vanuatu", "Venezuela", "Vietnam",
]
CURRENCY_SYMBOLS = {"$": "USD", "US$": "USD", "USD": "USD", "€": "EUR", "EUR": "EUR", "£": "GBP", "GBP": "GBP", "AUD": "AUD", "A$": "AUD", "CAD": "CAD", "C$": "CAD", "PHP": "PHP", "₱": "PHP"}


class Refused(Exception):
    """A URL we must not fetch (blocked site, not approved, or disallowed by robots.txt)."""


@dataclass
class Lead:
    source: str
    source_url: str
    title: str = ""
    country: str = ""
    price: str = ""
    currency: str = ""
    size_ha: str = ""

    def row(self) -> dict[str, str]:
        return {**self.__dict__, "scraped_at": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")}


class PoliteClient:
    """HTTP client that identifies itself, obeys robots.txt and never goes faster than one request per MIN_INTERVAL."""

    def __init__(self, contact: str, sites: dict[str, Site] | None = None, min_interval: float = MIN_INTERVAL, sleep=time.sleep, clock=time.monotonic):
        if "@" not in contact:
            raise ValueError("A contact email is required so site owners can reach you (--contact or SCRAPER_CONTACT).")
        self.user_agent = f"TheUniqueIslandBot (contact: {contact})"
        self.sites = SITES if sites is None else sites
        self.min_interval = max(min_interval, 0)
        self._sleep, self._clock = sleep, clock
        self._last = None
        self._robots: dict[str, RobotFileParser | None] = {}
        self.session = requests.Session()
        self.session.headers["User-Agent"] = self.user_agent
        self.session.max_redirects = 3

    # -- rules -------------------------------------------------------------------------------------------------
    def assert_allowed(self, url: str) -> None:
        if is_blocked(url):
            raise Refused(f"{host_of(url)} is on the never-scrape list")
        if site_for(url, self.sites) is None:
            raise Refused(f"{host_of(url)} is not an approved source")
        if urlparse(url).scheme not in ("http", "https"):
            raise Refused("only http(s) URLs are allowed")
        if not self._robots_allows(url):
            raise Refused("disallowed by robots.txt")

    def _robots_allows(self, url: str) -> bool:
        parts = urlparse(url)
        origin = f"{parts.scheme}://{parts.netloc}"
        if origin not in self._robots:
            parser = RobotFileParser()
            try:
                resp = self._raw_get(origin + "/robots.txt")
                if resp.status_code in (401, 403):
                    parser.parse(["User-agent: *", "Disallow: /"])  # locked down: assume nothing is allowed
                elif resp.status_code >= 400:
                    parser.parse([])  # no robots.txt: nothing is disallowed
                else:
                    parser.parse(resp.text.splitlines())
            except requests.RequestException:
                parser.parse(["User-agent: *", "Disallow: /"])  # cannot tell: be safe
            self._robots[origin] = parser
            delay = parser.crawl_delay(self.user_agent) or parser.crawl_delay("*")
            if delay:
                self.min_interval = max(self.min_interval, float(delay))
        return self._robots[origin].can_fetch(self.user_agent, url)

    def allowed(self, url: str) -> bool:
        """True if the URL is on an approved site and robots.txt allows it (no request is made for the page itself)."""
        try:
            self.assert_allowed(url)
        except Refused:
            return False
        return True

    def sitemaps_from_robots(self, origin: str) -> list[str]:
        self._robots_allows(origin + "/")
        return list(self._robots[origin].site_maps() or [])

    # -- fetching ----------------------------------------------------------------------------------------------
    def _raw_get(self, url: str) -> requests.Response:
        if self._last is not None:
            wait = self.min_interval - (self._clock() - self._last)
            if wait > 0:
                self._sleep(wait)
        try:
            return self.session.get(url, timeout=20)
        finally:
            self._last = self._clock()

    def get(self, url: str) -> requests.Response:
        self.assert_allowed(url)
        return self._raw_get(url)


def parse_sitemap(xml_bytes: bytes) -> tuple[list[str], list[str]]:
    """Returns (page urls, child sitemap urls)."""
    if len(xml_bytes) > MAX_SITEMAP_BYTES:
        raise ValueError("sitemap too large")
    root = SafeET.fromstring(xml_bytes)
    ns_strip = lambda tag: tag.rsplit("}", 1)[-1]
    locs = [(ns_strip(el.tag), (el.text or "").strip()) for el in root.iter() if ns_strip(el.tag) == "loc"]
    pages, children = [], []
    is_index = ns_strip(root.tag) == "sitemapindex"
    for _, loc in locs:
        (children if is_index else pages).append(loc)
    return pages, children


def discover_listing_urls(client: PoliteClient, site: Site, limit: int) -> list[str]:
    origin = site.base or f"https://www.{site.domain}"
    queue = list(client.sitemaps_from_robots(origin)) or list(site.sitemaps)
    seen, found = set(), []
    depth_budget = 25  # max sitemap files fetched per site
    while queue and depth_budget and len(found) < limit:
        sm = queue.pop(0)
        if sm in seen:
            continue
        seen.add(sm)
        depth_budget -= 1
        try:
            resp = client.get(sm)
            resp.raise_for_status()
            pages, children = parse_sitemap(resp.content)
        except (Refused, requests.RequestException, ValueError, Exception) as exc:  # noqa: BLE001 - keep going, report below
            print(f"  skip sitemap {sm}: {exc}", file=sys.stderr)
            continue
        queue.extend(c for c in children if site_for(c, client.sites) is not None)
        for url in pages:
            if site_for(url, client.sites) and site.is_listing(url) and url not in found and client.allowed(url):
                found.append(url)
                if len(found) >= limit:
                    break
    return found


# ---- facts only --------------------------------------------------------------------------------------------------
PRICE_RE = re.compile(r"(US\$|A\$|C\$|USD|EUR|GBP|AUD|CAD|PHP|[$€£₱])\s?([0-9][0-9,\.]*)\s*(million|mil|m\b|k\b)?", re.I)
SIZE_RE = re.compile(r"([0-9][0-9,\.]*)\s*(hectares?|ha\b|acres?|sq\.?\s?m(?:eters|etres)?|m²)", re.I)


def extract_facts(html: str, url: str) -> Lead | None:
    """Pulls title, country, price and size from a listing page. Returns None for pages behind a login/paywall."""
    soup = BeautifulSoup(html, "html.parser")
    text = soup.get_text(" ", strip=True)
    lowered = text.lower()
    if any(marker in lowered for marker in PAYWALL_MARKERS):
        return None

    title = ""
    og = soup.find("meta", property="og:title")
    if og and og.get("content"):
        title = og["content"]
    elif soup.find("h1"):
        title = soup.find("h1").get_text(" ", strip=True)
    elif soup.title:
        title = soup.title.get_text(" ", strip=True)
    title = re.split(r"\s[|–—-]\s", title)[0].strip()[:160]

    haystack = f"{title} {urlparse(url).path.replace('-', ' ')} {text[:3000]}"
    country = next((c for c in COUNTRIES if re.search(rf"\b{re.escape(c)}\b", haystack, re.I)), "")

    price, currency = "", ""
    # Only look at the first part of the page, where the asking price is. Ignore tiny numbers (fees, bedrooms).
    for m in PRICE_RE.finditer(text[:4000]):
        value = float(m.group(2).replace(",", "").rstrip(".") or 0)
        unit = (m.group(3) or "").lower()
        value *= 1_000_000 if unit in ("million", "mil", "m") else 1_000 if unit == "k" else 1
        if value >= 1000:
            price, currency = str(int(value)), CURRENCY_SYMBOLS.get(m.group(1).upper(), CURRENCY_SYMBOLS.get(m.group(1), ""))
            break

    size_ha = ""
    if (m := SIZE_RE.search(text[:6000])):
        n = float(m.group(1).replace(",", "").rstrip(".") or 0)
        unit = m.group(2).lower()
        ha = n * 0.404686 if unit.startswith("acre") else n / 10000 if unit.startswith(("sq", "m²")) else n
        size_ha = f"{ha:.2f}".rstrip("0").rstrip(".")

    if not title:
        return None
    return Lead(source=host_of(url), source_url=url, title=title, country=country, price=price, currency=currency, size_ha=size_ha)


def load_done(path: Path) -> set[str]:
    if not path.exists():
        return set()
    with path.open(newline="", encoding="utf-8") as fh:
        return {row["source_url"] for row in csv.DictReader(fh)}


def run(client: PoliteClient, sites: list[Site], out: Path, max_pages: int, dry_run: bool) -> int:
    out.parent.mkdir(parents=True, exist_ok=True)
    done = load_done(out)
    new_file = not out.exists()
    written = 0
    fh = None if dry_run else out.open("a", newline="", encoding="utf-8")
    try:
        writer = None
        if fh:
            writer = csv.DictWriter(fh, fieldnames=CSV_FIELDS)
            if new_file:
                writer.writeheader()
        for site in sites:
            print(f"== {site.domain}")
            try:
                urls = [u for u in discover_listing_urls(client, site, max_pages * 3) if u not in done][:max_pages]
            except Refused as exc:
                print(f"  refused: {exc}")
                continue
            print(f"  {len(urls)} listing pages to read" + (" (dry run, not fetching)" if dry_run else ""))
            for url in urls:
                if dry_run:
                    print("   ", url)
                    continue
                try:
                    resp = client.get(url)
                except Refused as exc:
                    print(f"  skip {url}: {exc}")
                    continue
                except requests.RequestException as exc:
                    print(f"  skip {url}: {exc}")
                    continue
                if resp.status_code in (401, 402, 403) or resp.status_code >= 400:
                    print(f"  skip {url}: HTTP {resp.status_code}")
                    continue
                lead = extract_facts(resp.text, url)
                if lead is None:
                    print(f"  skip {url}: members-only or no title")
                    continue
                writer.writerow(lead.row())
                fh.flush()
                written += 1
    finally:
        if fh:
            fh.close()
    return written


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--site", action="append", choices=sorted(SITES), help="only this site (repeatable). Default: all approved sites")
    ap.add_argument("--max-pages", type=int, default=25, help="listing pages to read per site (default 25)")
    ap.add_argument("--out", type=Path, default=Path(__file__).parent / "out" / "leads.csv")
    ap.add_argument("--contact", default=os.environ.get("SCRAPER_CONTACT", ""), help="your contact email, sent in the User-Agent (or set SCRAPER_CONTACT)")
    ap.add_argument("--dry-run", action="store_true", help="list the pages that would be read, without fetching them")
    args = ap.parse_args(argv)

    try:
        client = PoliteClient(args.contact)
    except ValueError as exc:
        ap.error(str(exc))
    chosen = [SITES[d] for d in (args.site or sorted(SITES))]
    written = run(client, chosen, args.out, args.max_pages, args.dry_run)
    print(f"Done. {written} new leads written to {args.out}" if not args.dry_run else "Dry run finished.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
