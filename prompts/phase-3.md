# Phase 3 - Host and user dashboards
1. "Become a Host" landing + application (display name, company, licence/ID upload) -> status pending -> admin approves in Filament (email notice).
2. **Listing wizard** for hosts (Blade + Alpine + htmx, one route per step, draft saved each step): 1 Basics (sale/rent/both, title, country, map pin via Leaflet) -> 2 Details (size, type, ownership, docs, amenities) -> 3 Media (drag-drop, min 5 photos, video URL, documents) -> 4 Pricing + availability -> 5 Description (+ template helper text) -> 6 Review + submit (status=pending). Show the scam/ownership checklist.
3. Host dashboard: my islands (edit, pause, mark sold), enquiries/leads inbox with status, availability calendar (block/unblock dates), stats (views, enquiries, favourites), plan badge.
4. User dashboard: favourites, saved searches (+ email alerts via scheduled command), my enquiries, profile (country, currency, locale), delete-my-data.
5. Reviews: guests who sent an enquiry can review after a host marks it completed; admin moderation in Filament.
6. Notifications (mail, queued): new enquiry, listing approved/rejected, saved-search match, host approved.
7. Policies: hosts can only touch own islands; test every route with Pest (authz tests).
Done when: a new user becomes host, lists an island with photos, admin approves, a visitor enquires, host sees the lead and gets an email.
