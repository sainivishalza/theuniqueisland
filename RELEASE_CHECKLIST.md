# Release checklist

Tick a line only after doing it on the release being shipped. "Tests" means the Pest suite covers it; "Manual" means someone has to do it on the live site.

## Automatic
- [x] `npm run build` succeeds and `public/build` is committed _(2026-12-23: built, no change to public/build)_
- [x] `php artisan test --compact` passes _(2026-12-23: 509 passed)_
- [ ] `php /c/Users/user/php85/composer.phar audit` reports no advisories _(open: one openspout advisory is ignored by owner decision)_
- [ ] On the server: `php artisan app:preflight` passes _(open: off-server backups need a bucket and keys)_
- [x] `/health` reports ok _(2026-12-23)_

## Public (Manual, desktop and phone)
- [x] Home search, Buy filters, map, compare, island page, passport, brochure _(2026-12-23: live at 375px and 1440px)_
- [ ] Enquiry form sends and the email arrives in the inbox _(open: bot check, needs a person to send one)_
- [ ] Newsletter, "Island wanted" and call request forms send _(open: needs a person to send them)_
- [x] Cookie banner: accept, decline, change later _(2026-12-23: live)_
- [x] Arabic reads right to left _(2026-12-23: live Buy and island pages at 375px)_

## Host (Manual, test host account)
- [ ] Apply, add an island through all wizard steps, upload photos and documents _(open: needs an approved host account on the live site)_
- [ ] Reply to an enquiry, answer a question, block dates, request a plan _(open: needs an approved host account on the live site)_

## Admin (Manual)
- [ ] Approve and publish a listing, verify a host, edit a page, read mail _(open: changes live data, needs the owner)_

## Email and documents (Manual)
- [ ] Register, verify email, reset password _(open: needs a real mailbox)_
- [ ] Private document request: approve, then open the link _(open: needs a person)_
- [ ] Broker and buyer private links open, and expired links are refused _(open: needs a real private link)_

## Offline (Manual)
- [ ] With the network off, a visited page or the offline page appears _(open: service worker active and offline page cached in Chrome; network-off not tried)_
