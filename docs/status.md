# Project status

Last updated: 2026-12-24. Read this first when starting a new session, then `docs/decisions.md` and `README.md`. Keep it up to date at the end of each working day.

**Deadline: everything has to work by 5 January 2027.**

## Where things are

| What | State |
|---|---|
| Code | Latest work: branch `claude/inspiring-bohr-6uf912`, which continues `claude/eager-edison-cre9f0` (pull request 1 into `main`). `main` only holds the first scaffold. |
| Local site | LocalWP on İpek's Mac, `http://localtouristanbul.local`. Its checkout is at `522551d` and needs the later commits. They only matter for the test site and emails. |
| Test site | GoDaddy, temporary address, password-protected. Runs the code of `c653a4b` since 2026-12-24. Backups from before each update are in `backup-20261224/` in the home folder of the SSH user (database and our code). |
| Live domain | Untouched. Still shows the old GoDaddy page. Mail runs on Google Workspace. |
| Old site | localtouristanbul1.com (Duda + Bókun), still selling. |

## Done

- Design, home page, tour list, 20 tour pages, guides, custom tour form, terms page. The client edits texts in Elementor and on the product screen.
- Booking calendar and checkout. Prices per person, per group, by group size, and for children, as on the old site's calendar.
- iyzico payment method, tested only against a fake iyzico server. Local and test sites offer a "Test payment" without keys.
- English, Spanish, German, Portuguese and Japanese with Polylang.
- Yoast SEO titles and descriptions, sitemap, redirects from the old addresses (they work once the old domain points to the new host).
- Speed: mobile Lighthouse 93 home, 97 tour list, 97 tour page, measured on a test server with cache.
- Test site on GoDaddy: all pages checked in five languages, none opens without the password.
- Emails through Brevo and FluentSMTP: the guest's confirmation reached the inbox with SPF, DKIM and DMARC passing; the agency's notification arrived; a failed email was sent again by itself.
- Pages for the iyzico application in five languages, on the test site: contact, about, payment logos in the footer and under the pay button, and drafts for the three legal pages.
- 25% deposit online and the rest at the start of the tour, with the cancellation rule: tour page, checkout, order, emails, order list and FAQ, in five languages. On the test site; ordered only on a throwaway copy with the test payment, not with iyzico.
- Home page: guides with their short bios, TÜRSAB licence under the trip finder, own photos for cruise and layover, less empty space under the first screen. Sharper cover photo on tour pages.
- Full check on 2026-12-24 on a throwaway copy: all 187 pages in five languages, every tour field against Bókun, test orders in five languages, email subjects, accessibility, phone weight, and search engine settings in production mode. What it found is fixed; not checked with real iyzico payments.
- The privacy line at checkout, which was missing in every language but English.

## Next

1. Look at the test site in a browser: home, about, contact, a tour page and a test order. The pages were only checked on the server, not on screen there. Enter the KEP address under Settings > Local Tour when we have it. Paste the lawyer's texts into the three drafts and publish them, each language on its own. We do not write legal texts.
2. Deploy the new phone numbers, the reviews and the photos of 2026-12-25. First put `guests-blue-mosque.webp`, `guide-carpets.webp` and `guide-ruins.webp` into `wp-content/ltist-photos/` of the site (İpek has them), then run `wp ltist import` and `languages`. The client looks at the test site; İpek sends him the address and the password. Apply what he wants changed.
3. **Before launch:** sections 2 and 3 of the terms page still say a deposit of 25–50%, the rest 24 hours before the tour, and refunds from 7 days. The site now charges 25% and refunds until 7 days before. The lawyer's texts have to replace both sections in five languages.
4. iyzico: sandbox keys into `wp-config.php` of the test site, then a real test payment, a failed payment, a refund, and the return to the site through the test site's password page.
5. Test emails: cancelled, failed and refunded orders; Outlook, Yahoo and iCloud.
6. Google Workspace DKIM (`google._domainkey` has no record).
7. Launch, planned for 2–4 January, see below.

## Waiting for

From the client:

- iyzico: open the account, collect the documents, ask about approval time, sandbox access, US dollar payments, and whether they can review a site on a temporary address.
- Consent that iyzico pays out in Turkish lira.
- KEP address: the accountant is preparing it; it needs documents and a visit to the post office, so it may take a while. The iyzico application comes after it.
- Multi-day Türkiye tours: online or by message, and how many days ahead (see Open in `decisions.md`). For the 13-day tour: are museum tickets included?
- Which months do Golden Evenings (a summer tour) and the yacht day with swimming run? The calendar takes them all year.
- Not urgent: is lunch included in Highlights, Timeless, Exclusive Shopping and the 2-day tour? Reviews: one is in `docs/reviews.md`; İpek looks for its source and for the others. The client has open accounts on Airbnb, Viator and ToursByLocals or a similar site, and tours on GetYourGuide. They then go on the home page and the tour pages.
- TÜRSAB digital verification (DDS): the agency applies at https://www.tursab.org.tr/dijital-dogrulama-sistemi-dds and gets a logo that guests can click. It only works on the approved domain, so apply for localtouristanbul.com. Whether it is required by law is not checked. The client is looking into it (2026-12-24); the old site does not show the logo.
- Instagram: the site links to @ramsesezar, as the old site does. Is there an account in the name of the agency?
- Videos: start and end of the best part of the two long ones (Istanbul highlights, city arrival guide).
- A food tour that İpek is preparing.
- Keep localtouristanbul1.com registered, for the redirects.

From the lawyer, who already has the KVKK text: KVKK notice (Brevo and iyzico process guest data), distance sales agreement, cancellation and refund text.

If iyzico is not ready by the deadline, the site can open without online payment: tour pages then ask for a message by WhatsApp or email.

## Launch steps

1. Answers applied, legal pages published, plugins updated and tested on the test site.
2. Back up the database and files.
3. Connect the domain in the GoDaddy hosting panel. Only the website records may change (A and `www`). Never touch nameservers, MX, SPF, DMARC or the Brevo records.
4. In `wp-config.php`: `WP_ENVIRONMENT_TYPE` = `production`, live iyzico keys and `IYZICO_BASE_URL`. This removes the password page and opens the site to search engines.
5. "Launch My Site" in the GoDaddy panel, then "Flush Cache".
6. Check that cart, checkout and prices are not cached, then run `wp ltist seo` (Yoast's index is only built on production).
7. One real booking with a real card, then refund it.
8. Point localtouristanbul1.com to the new host and check the redirects.
9. Google Search Console, sitemap, GA4 and Meta Pixel with consent.

## Good to know

- GoDaddy's page cache ignores our no-store headers. The cookie `wordpress_no_cache` switches it off. WP-CLI could not clear it reliably; use "Flush Cache" in the admin bar.
- The host is slow at first activation and photo import, so run long commands there in the background with a log file. A command can sit for minutes after its "Success" line before the next one starts.
- GoDaddy's own draft at `/privacy/` became our privacy draft in English; its generic text is only in the backup.
- GoDaddy added its own privacy page. It is a draft on purpose, because its text does not fit.
- Outgoing SMTP is blocked on the host, and its outgoing address changes.
- Translations: edit `languages/localtour-*.po`, then run `wp i18n make-mo`. The files in `data/` fill a new site; changes to existing tours need a round in `data/updates.json`, which leaves edited content alone. Content is edited in the admin.
- Third-party plugins on the test site stay on tested versions. Do not update them without testing.
- Database backups of the local site are in LocalWP's site folder under `backups/`. The state of the test site before the setup is in the home folder of the SSH user.

## Rules

- Never commit anything from `/assets/` (official documents), secrets or passwords. Never ask for passwords or keys in chat; İpek enters them herself.
- Do not push to `main`.
- On İpek's Mac: fetch, show the commit id and the changed files, wait for a yes, then `git merge --ff-only`. Never `git pull`.
- Ask before anything that changes the host, the domain or an outside account.
- Never invent reviews, counts, stars or company facts. No stock or AI-generated photos.
