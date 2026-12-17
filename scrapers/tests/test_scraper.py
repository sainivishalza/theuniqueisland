"""Offline tests: everything runs against a tiny local web server, never the real sites."""
import csv
import http.server
import sys
import tempfile
import threading
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

import scrape_leads as sl  # noqa: E402
from sites import BLOCKED_DOMAINS, SITES, Site, is_blocked, site_for  # noqa: E402

LISTING = """<html><head><title>Coral Key Island | Example Island Brokers</title><meta property="og:title" content="Coral Key Island | Example Island Brokers"></head>
<body><h1>Coral Key Island</h1><p>A private island in Palawan, Philippines. Asking price US$ 2.5 million. Land area 30 acres.</p>
<p>SECRET-DESCRIPTION-TEXT: a long marketing paragraph that must never be copied. <img src="https://cdn.example/photo.jpg"></p></body></html>"""
MEMBERS = "<html><head><title>Hidden Cay</title></head><body><h1>Hidden Cay</h1><p>Members only: login to view the price.</p></body></html>"
PRIVATE = "<html><head><title>Secret Cay</title></head><body><h1>Secret Cay</h1><p>Fiji, $900,000</p></body></html>"


class Handler(http.server.BaseHTTPRequestHandler):
    hits: list[str] = []

    def log_message(self, *a):  # silence
        pass

    def do_GET(self):  # noqa: N802
        Handler.hits.append(self.path)
        base = f"http://127.0.0.1:{self.server.server_port}"
        routes = {
            "/robots.txt": ("text/plain", f"User-agent: *\nDisallow: /private/\nSitemap: {base}/sitemap.xml\n"),
            "/sitemap.xml": ("application/xml", f'<?xml version="1.0"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>{base}/sitemap-listings.xml</loc></sitemap></sitemapindex>'),
            "/sitemap-listings.xml": ("application/xml", f'<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>{base}/island/coral-key</loc></url><url><loc>{base}/island/members</loc></url><url><loc>{base}/private/island/secret</loc></url><url><loc>{base}/blog/news</loc></url></urlset>'),
            "/island/coral-key": ("text/html", LISTING),
            "/island/members": ("text/html", MEMBERS),
            "/private/island/secret": ("text/html", PRIVATE),
        }
        if self.path in routes:
            ctype, body = routes[self.path]
            self.send_response(200)
            self.send_header("Content-Type", ctype)
            self.end_headers()
            self.wfile.write(body.encode())
        else:
            self.send_response(404)
            self.end_headers()


class ScraperTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.server = http.server.HTTPServer(("127.0.0.1", 0), Handler)
        cls.base = f"http://127.0.0.1:{cls.server.server_port}"
        threading.Thread(target=cls.server.serve_forever, daemon=True).start()
        cls.site = Site("127.0.0.1", base=cls.base)

    @classmethod
    def tearDownClass(cls):
        cls.server.shutdown()

    def client(self, **kw):
        return sl.PoliteClient("owner@example.com", sites={"127.0.0.1": self.site}, min_interval=0, **kw)

    # -- hard rules ---------------------------------------------------------------------------------------------
    def test_blocked_sites_are_refused_even_with_subdomains(self):
        c = sl.PoliteClient("owner@example.com")
        for url in ("https://onepropertee.com/x", "https://www.onepropertee.com/x", "https://api.mondinion.com/listing/1", "http://MONDINION.com"):
            self.assertTrue(is_blocked(url), url)
            with self.assertRaises(sl.Refused):
                c.assert_allowed(url)

    def test_unapproved_sites_are_refused(self):
        with self.assertRaises(sl.Refused):
            sl.PoliteClient("owner@example.com").assert_allowed("https://example.org/island/1")

    def test_default_config_has_exactly_the_five_approved_sites_and_none_blocked(self):
        self.assertEqual(sorted(SITES), ["island-seeker.com", "islandsproperties.com", "privateislandlistings.com", "theluxeguide.com", "vladi-private-islands.de"])
        for d in SITES:
            self.assertFalse(is_blocked("https://" + d))
        self.assertEqual(sorted(BLOCKED_DOMAINS), ["mondinion.com", "onepropertee.com"])
        self.assertIsNone(site_for("https://onepropertee.com/a"))

    def test_contact_email_is_required_and_sent_in_user_agent(self):
        with self.assertRaises(ValueError):
            sl.PoliteClient("")
        self.assertEqual(sl.PoliteClient("me@x.org").user_agent, "TheUniqueIslandBot (contact: me@x.org)")

    def test_waits_two_seconds_between_requests_by_default(self):
        sleeps, now = [], [100.0]
        c = sl.PoliteClient("a@b.co", sites={"127.0.0.1": self.site}, sleep=sleeps.append, clock=lambda: now[0])
        self.assertEqual(c.min_interval, 2.0)
        c._raw_get(self.base + "/robots.txt")
        now[0] += 0.5  # only half a second later
        c._raw_get(self.base + "/robots.txt")
        self.assertEqual(len(sleeps), 1)
        self.assertAlmostEqual(sleeps[0], 1.5, places=2)

    # -- robots / paywalls ----------------------------------------------------------------------------------------
    def test_robots_disallow_is_respected(self):
        Handler.hits.clear()
        c = self.client()
        with self.assertRaises(sl.Refused):
            c.get(self.base + "/private/island/secret")
        self.assertNotIn("/private/island/secret", Handler.hits)
        self.assertEqual(c.get(self.base + "/island/coral-key").status_code, 200)

    def test_end_to_end_writes_facts_only(self):
        with tempfile.TemporaryDirectory() as d:
            out = Path(d) / "leads.csv"
            written = sl.run(self.client(), [self.site], out, max_pages=10, dry_run=False)
            self.assertEqual(written, 1)  # members-only page skipped, /private/ disallowed, /blog/ excluded
            raw = out.read_text(encoding="utf-8")
            self.assertNotIn("SECRET-DESCRIPTION-TEXT", raw)
            self.assertNotIn("photo.jpg", raw)
            self.assertNotIn("Secret Cay", raw)
            self.assertNotIn("Hidden Cay", raw)
            rows = list(csv.DictReader(raw.splitlines()))
            self.assertEqual(list(rows[0].keys()), sl.CSV_FIELDS)
            r = rows[0]
            self.assertEqual((r["title"], r["country"], r["price"], r["currency"]), ("Coral Key Island", "Philippines", "2500000", "USD"))
            self.assertEqual(r["size_ha"], "12.14")  # 30 acres
            # a second run does not duplicate it
            self.assertEqual(sl.run(self.client(), [self.site], out, max_pages=10, dry_run=False), 0)

    def test_dry_run_fetches_no_listing_pages(self):
        Handler.hits.clear()
        with tempfile.TemporaryDirectory() as d:
            sl.run(self.client(), [self.site], Path(d) / "x.csv", max_pages=10, dry_run=True)
            self.assertFalse((Path(d) / "x.csv").exists())
        self.assertNotIn("/island/coral-key", Handler.hits)
        self.assertNotIn("/private/island/secret", Handler.hits)

    # -- parsing --------------------------------------------------------------------------------------------------
    def test_extract_facts_units(self):
        html = "<h1>Isla Verde</h1><p>Panama. EUR 750,000. 15 hectares.</p>"
        lead = sl.extract_facts(html, "https://theluxeguide.com/island/isla-verde")
        self.assertEqual((lead.country, lead.price, lead.currency, lead.size_ha), ("Panama", "750000", "EUR", "15"))
        k = sl.extract_facts("<h1>Tiny</h1><p>Fiji $450k, 5,000 sq m</p>", "https://theluxeguide.com/island/tiny")
        self.assertEqual((k.price, k.size_ha), ("450000", "0.5"))
        self.assertIsNone(sl.extract_facts(MEMBERS, "https://theluxeguide.com/island/members"))

    def test_sitemap_parsing_and_safety(self):
        pages, kids = sl.parse_sitemap(b'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://a/1</loc></url></urlset>')
        self.assertEqual((pages, kids), (["https://a/1"], []))
        pages, kids = sl.parse_sitemap(b'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://a/s2.xml</loc></sitemap></sitemapindex>')
        self.assertEqual((pages, kids), ([], ["https://a/s2.xml"]))
        with self.assertRaises(ValueError):
            sl.parse_sitemap(b"x" * (sl.MAX_SITEMAP_BYTES + 1))
        bomb = b'<?xml version="1.0"?><!DOCTYPE l [<!ENTITY a "aaaa"><!ENTITY b "&a;&a;&a;&a;">]><urlset><url><loc>&b;</loc></url></urlset>'
        with self.assertRaises(Exception):
            sl.parse_sitemap(bomb)

    def test_cli_requires_contact(self):
        with self.assertRaises(SystemExit):
            sl.main(["--dry-run"])


if __name__ == "__main__":
    unittest.main()
