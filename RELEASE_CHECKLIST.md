# Release checklist

Tick a line only after doing it on the release being shipped. "Tests" means the Pest suite covers it; "Manual" means someone has to do it on the live site. A tick marked "local copy" was done on a local copy with dummy data, not on the live site.

## Automatic
- [x] `npm run build` succeeds and `public/build` is committed _(2026-12-23: built, no change to public/build)_
- [x] `php artisan test --compact` passes _(2026-12-23: 509 passed)_
- [ ] `php /c/Users/user/php85/composer.phar audit` reports no advisories _(open: one openspout advisory is ignored by owner decision)_
- [ ] On the server: `php artisan app:preflight` passes _(open: off-server backups need a bucket and keys)_
- [x] `/health` reports ok _(2026-12-23)_

## Public (Manual, desktop and phone)
- [x] Home search, Buy filters, map, compare, island page, passport, brochure _(2026-12-23: live at 375px and 1440px)_
- [ ] Enquiry form sends and the email arrives in the inbox _(open: saved and reached the host on a local copy; live send and inbox arrival need a person)_
- [ ] Newsletter, "Island wanted" and call request forms send _(open: saved on a local copy; live send needs a person)_
- [x] Cookie banner: accept, decline, change later _(2026-12-23: live)_
- [x] Arabic reads right to left _(2026-12-23: live Buy and island pages at 375px)_

## Host (Manual, test host account)
- [x] Apply, add an island through all wizard steps, upload photos and documents _(2026-12-23, local copy of the release only, dummy accounts)_
- [x] Reply to an enquiry, answer a question, block dates, request a plan _(2026-12-23, local copy of the release only, dummy accounts)_

## Admin (Manual)
- [x] Approve and publish a listing, verify a host, edit a page, read mail _(2026-12-23, local copy of the release only, dummy accounts)_

## Email and documents (Manual)
- [ ] Register, verify email, reset password _(open: register and reset passed on a local copy; the site has no email verification step)_
- [x] Private document request: approve, then open the link _(2026-12-23, local copy of the release only, dummy accounts)_
- [x] Broker and buyer private links open, and expired links are refused _(2026-12-23, local copy of the release only, dummy accounts; expired links refused)_

## Offline (Manual)
- [x] With the network off, a visited page or the offline page appears _(2026-12-23, local copy in Chrome: offline page appeared with the server stopped)_
