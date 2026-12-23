# Release checklist

Tick a line only after doing it on the release being shipped. "Tests" means the Pest suite covers it; "Manual" means someone has to do it on the live site.

## Automatic
- [ ] `npm run build` succeeds and `public/build` is committed
- [ ] `php artisan test --compact` passes
- [ ] `php /c/Users/user/php85/composer.phar audit` reports no advisories
- [ ] On the server: `php artisan app:preflight` passes
- [ ] `/health` reports ok

## Public (Manual, desktop and phone)
- [ ] Home search, Buy filters, map, compare, island page, passport, brochure
- [ ] Enquiry form sends and the email arrives in the inbox
- [ ] Newsletter, "Island wanted" and call request forms send
- [ ] Cookie banner: accept, decline, change later
- [ ] Arabic reads right to left

## Host (Manual, test host account)
- [ ] Apply, add an island through all wizard steps, upload photos and documents
- [ ] Reply to an enquiry, answer a question, block dates, request a plan

## Admin (Manual)
- [ ] Approve and publish a listing, verify a host, edit a page, read mail

## Email and documents (Manual)
- [ ] Register, verify email, reset password
- [ ] Private document request: approve, then open the link
- [ ] Broker and buyer private links open, and expired links are refused

## Offline (Manual)
- [ ] With the network off, a visited page or the offline page appears
