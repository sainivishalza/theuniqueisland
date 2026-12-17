"""The ONLY sites this tool may visit, and the two it must never touch.

Adding a site here is a legal/ethical decision, not a technical one: read the site's terms and robots.txt first, and get the
project owner's agreement. The scraper checks robots.txt on every run regardless of what is configured here.
"""
from __future__ import annotations

import re
from dataclasses import dataclass, field

# Never scraped, under any option. Checked before every request, and again when loading a config.
BLOCKED_DOMAINS = ("onepropertee.com", "mondinion.com")


@dataclass(frozen=True)
class Site:
    domain: str
    # Test hook: base URL when the site is not served from https://www.<domain>.
    base: str = ""
    # Sitemaps to read if robots.txt does not list any.
    sitemaps: tuple[str, ...] = ()
    # A URL must match one of these to be treated as a listing page (heuristic; check against the real site map).
    include: tuple[str, ...] = (r"/(island|islands|listing|listings|property|properties|private-island|for-sale)[-/]",)
    # ...and none of these.
    exclude: tuple[str, ...] = (r"/(tag|category|blog|news|about|contact|privacy|terms|login|register|account|search|feed)(/|$)", r"\.(jpg|jpeg|png|gif|webp|pdf)$")

    def is_listing(self, url: str) -> bool:
        return any(re.search(p, url, re.I) for p in self.include) and not any(re.search(p, url, re.I) for p in self.exclude)


SITES: dict[str, Site] = {
    s.domain: s
    for s in (
        Site("theluxeguide.com", sitemaps=("https://www.theluxeguide.com/sitemap.xml",)),
        Site("privateislandlistings.com", sitemaps=("https://www.privateislandlistings.com/sitemap.xml",)),
        Site("island-seeker.com", sitemaps=("https://www.island-seeker.com/sitemap.xml",)),
        Site("vladi-private-islands.de", sitemaps=("https://www.vladi-private-islands.de/sitemap.xml",)),
        Site("islandsproperties.com", sitemaps=("https://www.islandsproperties.com/sitemap.xml",)),
    )
}

# Words that mean the page is behind a login or paywall: we skip it rather than read it.
PAYWALL_MARKERS = ("members only", "login to view", "log in to view", "sign in to view", "subscribe to view", "subscribers only", "premium members", "paywall")


def host_of(url: str) -> str:
    from urllib.parse import urlparse

    host = (urlparse(url).hostname or "").lower()
    return host[4:] if host.startswith("www.") else host


def is_blocked(url: str) -> bool:
    host = host_of(url)
    return any(host == d or host.endswith("." + d) for d in BLOCKED_DOMAINS)


def site_for(url: str, sites: dict[str, Site] | None = None) -> Site | None:
    sites = SITES if sites is None else sites
    host = host_of(url)
    for domain, site in sites.items():
        if host == domain or host.endswith("." + domain):
            return site
    return None


def _guard_config() -> None:
    for domain in SITES:
        if any(domain == d or domain.endswith("." + d) for d in BLOCKED_DOMAINS):
            raise RuntimeError(f"{domain} is on the never-scrape list and cannot be configured")


_guard_config()
