# Roadmap: 50 ideas after v1.0

Ideas only, grouped by what they give the business. `docs/improvements.md` is the engineering backlog (what is already built or planned);
this file is what to build **next** to grow the marketplace. Size: S = under a day, M = a few days, L = a week or more.
Status: **Done** (built and tested), Open.

## Trust and safety (the product lives or dies on this)

| # | Idea | Size | Status |
|---|---|---|---|
| 1 | Re-review a live listing when ownership details change | S | **Done** |
| 2 | Rejection reason sent to the host | S | **Done** |
| 3 | "Verified by us" badge with a checklist admins tick (documents seen, host call, site visit) and a public explanation | M | Open |
| 4 | Report a listing: a queue in the admin with reasons, reporter email and a resolve action | M | Open |
| 5 | Auto-flag suspicious listings (price far below the country median, same photos on two hosts, wire-transfer wording) for extra review | M | Open |
| 6 | Host identity check through a provider (Stripe Identity, Persona) | L | Open, needs a provider decision |
| 7 | Ownership document expiry reminders (titles, leases) | S | Open |
| 8 | Public "How we verify" page and a scam-prevention guide | S | Open |
| 9 | Block known scam phrases and links in enquiry messages | S | Open |
| 10 | Host two-factor login (same mechanism as the admin) | S | Open |

## Visitors: finding and trusting an island

| # | Idea | Size | Status |
|---|---|---|---|
| 11 | Saved-search alerts by instant email as well as daily | S | Open |
| 12 | Price history and "price dropped" badge | S | Open |
| 13 | Map clustering and a draw-an-area search | M | Open |
| 14 | Recently viewed islands | S | Open |
| 15 | Compare up to 4 with a printable PDF | S | Open |
| 16 | Share a shortlist with a link (partner, lawyer) | M | Open |
| 17 | Photo order and a cover-photo picker for hosts | S | Open |
| 18 | 360 degree or drone video embed on the island page | S | Open |
| 19 | Climate, nearest airport and boat access facts on each island page | M | Open |
| 20 | "Ask a question" answered publicly by the host (Q and A on the page) | M | Open |

## Hosts: more listings, better listings

| # | Idea | Size | Status |
|---|---|---|---|
| 21 | Listing quality score with tips ("add 3 more photos") | S | Open |
| 22 | Reply to enquiries from the dashboard, with the conversation stored | M | Open |
| 23 | Enquiry response-time badge ("replies within a day") | S | Open |
| 24 | Per-island statistics: views, saves, enquiries | M | Open |
| 25 | Calendar import and export (iCal) for rentals | M | Open |
| 26 | Paid plans and featured placement (needs a payment decision; the brief says no on-site deposits, subscriptions are different) | L | Open, decision |
| 27 | Bulk upload for agencies with many islands | M | Open |
| 28 | Translate a listing automatically, host approves | M | Open |
| 29 | Host onboarding checklist and a welcome email series | S | Open |
| 30 | Renewal reminders with one-click renew from the email | S | Open |

## Growth and content

| # | Idea | Size | Status |
|---|---|---|---|
| 31 | Newsletter signup with double opt-in | S | **Done** |
| 32 | Send the newsletter: a "new this week" digest built from live listings | M | Open |
| 33 | Country guides for the top ten countries (legal basics, taxes, access) | M | Open |
| 34 | Blog or news section with an author and category | M | Open |
| 35 | Referral link for hosts and agents | M | Open |
| 36 | Open Graph image generated per island (photo, name, price) | S | Open |
| 37 | More languages (Spanish, French, Filipino) with a translation workflow | L | Open |
| 38 | Landing pages per island type and per budget ("islands under 500k USD") | M | Open |
| 39 | Structured data for the FAQ and breadcrumbs everywhere | S | Open |
| 40 | Cookie-free analytics option (Plausible) as an alternative to the consent banner | S | Open, decision |

## Operations and reliability

| # | Idea | Size | Status |
|---|---|---|---|
| 41 | Health endpoint with cron heartbeat | S | **Done** |
| 42 | Admin dashboard with work queue and charts | M | **Done** |
| 43 | Off-server backups (S3 or Backblaze) and a restore drill | M | **Done** in code; needs your bucket |
| 44 | Error monitoring (Sentry or Flare) | S | Open, decision |
| 45 | Staging environment and a deploy that runs migrations with a maintenance window | M | Open |
| 46 | Browser end-to-end tests and automated accessibility checks | M | Open |
| 47 | Static analysis (Larastan) in CI | S | Open |
| 48 | Audit export: who approved, rejected or edited what, as CSV | S | Open |
| 49 | Admin roles with narrower rights (moderator who cannot touch settings) | M | Open |
| 50 | Data retention job: delete old enquiries, expired saved searches and unsubscribed addresses after a set time | S | Open |
