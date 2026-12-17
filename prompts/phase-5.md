# Phase 5 - Polish, performance, security
1. Animations: hero parallax, AOS everywhere consistent (duration/easing tokens), card hover lift + image zoom, animated counters, hx-boost page transitions, favourite heart micro-animation, header shrink, skeleton loaders. All off under prefers-reduced-motion.
2. Responsive QA at 360/390/768/1280/1920; sticky bottom CTA on mobile island page; touch targets >= 44px.
3. Performance (performance-engineer): eager loading audit, DB indexes, spatie responsecache for guest pages (invalidate on island save), `srcset` + lazy-load + preload hero, minify, `.htaccess` gzip/brotli + long cache + security headers, remove unused CSS/JS. Targets: Lighthouse mobile >= 90, < 800KB per page, TTFB < 600ms cached. Save report to docs/perf.md.
4. Accessibility: contrast AA, focus states, aria labels, alt text required on upload, keyboard nav for gallery/filters.
5. Security (security-auditor): policies everywhere, validation, upload whitelist/size, CSRF, XSS, rate limits, honeypot/Turnstile (env-gated), headers (CSP report-only first), admin 2FA, no debug in prod, secrets check. Fix findings.
6. Backups: spatie/laravel-backup scheduled daily (DB + storage), cleanup policy. Activity log for admin actions.
7. GDPR + Philippine Data Privacy Act: cookie consent, privacy page, export/delete my data.
8. SEO (seo-specialist): JSON-LD (RealEstateListing/Place), OG images, sitemap incl. islands/countries/guides, hreflang-ready.
Done when: perf.md shows targets met, tests pass, no critical security findings.
