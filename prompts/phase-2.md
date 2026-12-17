# Phase 2 - Public site
Use ui-designer + frontend-developer for design, laravel-specialist for logic. Put search/filter logic in `app/Actions/Islands/SearchIslands.php` (reused by the API in Phase 4).
1. **Home** (sections reorderable from settings): full-screen hero (video/parallax + slow zoom), animated headline, glass search bar with Buy/Rent tabs (destination, price, size, dates+guests for rent), featured carousel (Swiper), trending destinations by country, "Near you" strip (geo, optional), category chips, animated counters, How it works, Become-a-Host CTA, testimonials, guides, newsletter.
2. **Listing pages** `/islands`, `/buy`, `/rent`: grid + Leaflet map toggle, sticky filters (country, price, area, island type, ownership, amenities, dates, guests), sort, htmx infinite scroll, skeletons, SEO-friendly URL filters, "Save search + alert".
3. **Detail** `/island/{slug}`: gallery + GLightbox, sticky Buy card (price + enquiry form) and Rent card (Flatpickr range, guests, price estimate, request-to-book), ownership/title badge with plain-English foreigner warning, amenities icons, map, distance to city/airport, availability calendar, host card, reviews, similar islands, share, favourite heart (htmx), report listing, WhatsApp button, JSON-LD.
4. Compare page (max 3), Hosts directory/profile, Guides (seed Philippines buying guide from PRD.md research), About, Contact, FAQ, Terms, Privacy, 404.
5. Multi-currency switcher (session/cookie, FX from settings) and locale switch structure.
6. Enquiry/booking-request: honeypot, throttle, email to host + admin (queue), saved in `enquiries`.
7. Auth screens (Breeze-style Blade, restyled): register/login/reset, Google login via Socialite (env-gated).
8. SEO: meta/OG per page, sitemap (spatie, scheduled), robots.txt, canonical, breadcrumbs.
9. Pest feature tests for search filters, enquiry, favourites. Build assets, commit public/build.
Done when: a visitor can search, filter, view map, open an island, favourite, send an enquiry; mobile looks luxury and smooth.
