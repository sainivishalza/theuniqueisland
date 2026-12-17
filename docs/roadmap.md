# Roadmap: 50 ideas after v1.0

Ideas only, grouped by what they give the business. `docs/improvements.md` is the engineering backlog (what is already built or planned);
this file is what to build **next** to grow the marketplace. Size: S = under a day, M = a few days, L = a week or more.
Status: **Done** (built and tested), Open.

## Trust and safety (the product lives or dies on this)

| # | Idea | Size | Status |
|---|---|---|---|
| 1 | Re-review a live listing when ownership details change | S | **Done** |
| 2 | Rejection reason sent to the host | S | **Done** |
| 3 | "Verified by us" badge with a checklist admins tick (documents seen, host call, site visit) and a public explanation | M | **Done** | Earned Verified badge: admin checklist, auto-awarded only when documents were seen and the host was spoken to; "How we verify" page. |
| 4 | Report a listing: a queue in the admin with reasons, reporter email and a resolve action | M | **Done** | Reports about a listing go to the admin only (filterable queue); hosts never see them. |
| 5 | Auto-flag suspicious listings (price far below the country median, same photos on two hosts, wire-transfer wording) for extra review | M | **Done** | Listing risk flags (no documents, price far below the median, scam wording) shown to the reviewer. |
| 6 | Host identity check through a provider (Stripe Identity, Persona) | L | Open, needs a provider decision |
| 7 | Ownership document expiry reminders (titles, leases) | S | Open |
| 8 | Public "How we verify" page and a scam-prevention guide | S | **Done** | `/how-we-verify` page. |
| 9 | Block known scam phrases and links in enquiry messages | S | **Done** | Scam screen holds suspicious enquiries for admin release. |
| 10 | Host two-factor login (same mechanism as the admin) | S | **Done** | Same screen (scored); held messages are visible to admins only. |

## Visitors: finding and trusting an island

| # | Idea | Size | Status |
|---|---|---|---|
| 11 | Saved-search alerts by instant email as well as daily | S | **Done** | Instant saved-search alerts (switch per search). |
| 12 | Price history and "price dropped" badge | S | **Done** | Price history and "price reduced" badge (60 days). |
| 13 | Map clustering and a draw-an-area search | M | Open |
| 14 | Recently viewed islands | S | **Done** | Recently viewed (browser only). |
| 15 | Compare up to 4 with a printable PDF | S | **Done** | Compare now takes up to four. |
| 16 | Share a shortlist with a link (partner, lawyer) | M | Open |
| 17 | Photo order and a cover-photo picker for hosts | S | **Done** | Photo order and cover picker. |
| 18 | 360 degree or drone video embed on the island page | S | Open |
| 19 | Climate, nearest airport and boat access facts on each island page | M | Open |
| 20 | "Ask a question" answered publicly by the host (Q and A on the page) | M | **Done** | Price per hectare on the island page, plus a sort. |

## Hosts: more listings, better listings

| # | Idea | Size | Status |
|---|---|---|---|
| 21 | Listing quality score with tips ("add 3 more photos") | S | Open |
| 22 | Reply to enquiries from the dashboard, with the conversation stored | M | Open |
| 23 | Enquiry response-time badge ("replies within a day") | S | Open |
| 24 | Per-island statistics: views, saves, enquiries | M | Open |
| 25 | Calendar import and export (iCal) for rentals | M | Open |
| 26 | Paid plans and featured placement (needs a payment decision; the brief says no on-site deposits, subscriptions are different) | L | **Done** | Listing quality score with tips on the host dashboard. |
| 27 | Bulk upload for agencies with many islands | M | **Done** | Reply from the dashboard; conversation stored; visitor emailed. |
| 28 | Translate a listing automatically, host approves | M | **Done** | Reply templates. |
| 29 | Host onboarding checklist and a welcome email series | S | **Done** | Response-time badge (needs 3 answered enquiries). |
| 30 | Renewal reminders with one-click renew from the email | S | **Done** | Totals (views, saves, enquiries) were already on the dashboard. |

## Growth and content

| # | Idea | Size | Status |
|---|---|---|---|
| 31 | Newsletter signup with double opt-in | S | **Done** |
| 32 | Send the newsletter: a "new this week" digest built from live listings | M | Open |
| 33 | Country guides for the top ten countries (legal basics, taxes, access) | M | Open |
| 34 | Blog or news section with an author and category | M | Open |
| 35 | Referral link for hosts and agents | M | **Done** | Getting-started checklist. |
| 36 | Open Graph image generated per island (photo, name, price) | S | **Done** | One-click renew link in the reminder email. |
| 37 | More languages (Spanish, French, Filipino) with a translation workflow | L | Open |
| 38 | Landing pages per island type and per budget ("islands under 500k USD") | M | **Done** | Newsletter sending from the admin, with a "new this week" block. |
| 39 | Structured data for the FAQ and breadcrumbs everywhere | S | Open |
| 40 | Cookie-free analytics option (Plausible) as an alternative to the consent banner | S | Open, decision |

## Operations and reliability

| # | Idea | Size | Status |
|---|---|---|---|
| 41 | Health endpoint with cron heartbeat | S | **Done** |
| 42 | Admin dashboard with work queue and charts | M | **Done** |
| 43 | Off-server backups (S3 or Backblaze) and a restore drill | M | **Done** in code; needs your bucket |
| 44 | Error monitoring (Sentry or Flare) | S | **Done** | Pages per island type and per budget, in the sitemap. |
| 45 | Staging environment and a deploy that runs migrations with a maintenance window | M | Open |
| 46 | Browser end-to-end tests and automated accessibility checks | M | Open |
| 47 | Static analysis (Larastan) in CI | S | Open |
| 48 | Audit export: who approved, rejected or edited what, as CSV | S | **Done** | Audit log CSV export (last 90 days). |
| 49 | Admin roles with narrower rights (moderator who cannot touch settings) | M | **Done** | Moderator role (reviews, no settings, users, API keys, bulk import, deletes). |
| 50 | Data retention job: delete old enquiries, expired saved searches and unsubscribed addresses after a set time | S | **Done** | `data:prune`: enquiries after 24 months, unconfirmed signups after a week, old failed jobs. |
