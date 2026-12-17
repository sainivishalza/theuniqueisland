# Roadmap: 50 ideas after v1.0

Ideas only, grouped by what they give the business. `docs/improvements.md` is the engineering backlog (what is already built or planned);
this file is what to build **next** to grow the marketplace. Size: S = under a day, M = a few days, L = a week or more.


## Trust and safety (the product lives or dies on this)

| # | Idea | Size | Status |
|---|---|---|---|
| 1 | Re-review a live listing when ownership details change | S | **Done** |
| 2 | Rejection reason sent to the host | S | **Done** |
| 3 | "Verified by us" badge with a checklist admins tick (documents seen, host call, site visit) and a public explanation | M | **Done** Admin checklist; badge only when documents seen and host spoken to. |
| 4 | Report a listing: a queue in the admin with reasons, reporter email and a resolve action | M | **Done** Reports go to the admin only, filterable in Enquiries. |
| 5 | Auto-flag suspicious listings (price far below the country median, same photos on two hosts, wire-transfer wording) for extra review | M | **Done** Risk flags (no documents, price far below the median, scam wording) shown to reviewers. Duplicate-photo check not built. |
| 6 | Host identity check through a provider (Stripe Identity, Persona) | L | Open, needs a provider decision |
| 7 | Ownership document expiry reminders (titles, leases) | S | **Done** `documents:remind` daily; host enters the lease or permit date; expired dates flag the listing for reviewers. |
| 8 | Public "How we verify" page and a scam-prevention guide | S | **Done** `/how-we-verify`. |
| 9 | Block known scam phrases and links in enquiry messages | S | **Done** Scam screen holds suspicious enquiries for admin release. |
| 10 | Host two-factor login (same mechanism as the admin) | S | **Done** Authenticator app and recovery codes at `/account/security`; also asked after Google sign-in. Optional for hosts (not forced). |

## Visitors: finding and trusting an island

| # | Idea | Size | Status |
|---|---|---|---|
| 11 | Saved-search alerts by instant email as well as daily | S | **Done** Per saved search: daily or instant. |
| 12 | Price history and "price dropped" badge | S | **Done** History plus "Price reduced" for 60 days. |
| 13 | Map clustering and a draw-an-area search | M | **Done** Clustering without a library (numbered circles that zoom in on click). Draw-an-area search not built. |
| 14 | Recently viewed islands | S | **Done** Browser only. |
| 15 | Compare up to 4 with a printable PDF | S | **Done** Up to four, plus "Print or save as PDF" (print styles). |
| 16 | Share a shortlist with a link (partner, lawyer) | M | **Done** `Get a link to share this comparison`: short code, up to four islands, deleted after a year. |
| 17 | Photo order and a cover-photo picker for hosts | S | **Done** Move earlier or later, make cover. |
| 18 | 360 degree or drone video embed on the island page | S | **Done** Click-to-play YouTube or Vimeo embed; other links shown as a plain link. |
| 19 | Climate, nearest airport and boat access facts on each island page | M | **Done** Nearest airport, how you get there and climate, in the wizard, admin, API and island page. |
| 20 | "Ask a question" answered publicly by the host (Q and A on the page) | M | **Done** Visitors ask; only questions the host answers are shown. Links and scam wording are silently hidden. |

## Hosts: more listings, better listings

| # | Idea | Size | Status |
|---|---|---|---|
| 21 | Listing quality score with tips ("add 3 more photos") | S | **Done** Score and tips on the host dashboard. |
| 22 | Reply to enquiries from the dashboard, with the conversation stored | M | **Done** Conversation stored; templates; host email shared only if ticked. |
| 23 | Enquiry response-time badge ("replies within a day") | S | **Done** Needs 3 answered enquiries. |
| 24 | Per-island statistics: views, saves, enquiries | M | **Done** Totals only (views, saves, enquiries); no per-day history. |
| 25 | Calendar import and export (iCal) for rentals | M | **Done** Export feed and import of Airbnb/Booking/Google calendars (hourly, public addresses only). |
| 26 | Paid plans and featured placement (needs a payment decision; the brief says no on-site deposits, subscriptions are different) | L | Open, decision |
| 27 | Bulk upload for agencies with many islands | M | **Done** Hosts upload a CSV or Excel file (50 rows) as drafts of their own account. |
| 28 | Translate a listing automatically, host approves | M | Open |
| 29 | Host onboarding checklist and a welcome email series | S | **Done** Getting-started checklist. |
| 30 | Renewal reminders with one-click renew from the email | S | **Done** One-click signed renew link in the reminder email. |

## Growth and content

| # | Idea | Size | Status |
|---|---|---|---|
| 31 | Newsletter signup with double opt-in | S | **Done** |
| 32 | Send the newsletter: a "new this week" digest built from live listings | M | **Done** Admin page with test send and a new-this-week block. |
| 33 | Country guides for the top ten countries (legal basics, taxes, access) | M | Open |
| 34 | Blog or news section with an author and category | M | **Done** News posts: a page of kind News post appears at `/news`; footer link and sitemap entry appear once one is published. |
| 35 | Referral link for hosts and agents | M | **Done** Referral link on the host dashboard; applicants are tagged; counts shown. No rewards. |
| 36 | Open Graph image generated per island (photo, name, price) | S | Open |
| 37 | More languages (Spanish, French, Filipino) with a translation workflow | L | Open |
| 38 | Landing pages per island type and per budget ("islands under 500k USD") | M | **Done** Pages per island type and per budget, in the sitemap. |
| 39 | Structured data for the FAQ and breadcrumbs everywhere | S | **Done** FAQPage and BreadcrumbList data. |
| 40 | Cookie-free analytics option (Plausible) as an alternative to the consent banner | S | **Done** Optional Plausible domain in Site settings: loads without a consent banner. Google Analytics stays behind the banner. |

## Operations and reliability

| # | Idea | Size | Status |
|---|---|---|---|
| 41 | Health endpoint with cron heartbeat | S | **Done** |
| 42 | Admin dashboard with work queue and charts | M | **Done** |
| 43 | Off-server backups (S3 or Backblaze) and a restore drill | M | **Done** In code; needs your bucket. |
| 44 | Error monitoring (Sentry or Flare) | S | Open, decision |
| 45 | Staging environment and a deploy that runs migrations with a maintenance window | M | Open |
| 46 | Browser end-to-end tests and automated accessibility checks | M | Open |
| 47 | Static analysis (Larastan) in CI | S | **Done** Larastan at level 1 (0 findings), in `composer check` and CI. Higher levels report generic-typing noise (about 110 at level 2) that needs typed relations first. |
| 48 | Audit export: who approved, rejected or edited what, as CSV | S | **Done** CSV of the last 90 days. |
| 49 | Admin roles with narrower rights (moderator who cannot touch settings) | M | **Done** Moderator role; roles set by a super admin on the user screen. |
| 50 | Data retention job: delete old enquiries, expired saved searches and unsubscribed addresses after a set time | S | **Done** `data:prune`. |
