# Decisions

## Made

- 2026-12-21 Platform: WordPress + Elementor (client edits content).
- 2026-12-21 Languages: EN (default), ES, DE, PT, JA. Translations by Claude, no separate reviewer.
- 2026-12-21 Payments: iyzico (company is in Turkey). Prices visible on the site.
- 2026-12-21 Domain: localtouristanbul.com. Old localtouristanbul1.com tour URLs get 301 redirects.
- 2026-12-21 Hosting: client's existing hosting.
- 2026-12-21 Logo: client's own logo; vector cleanup if needed.
- 2026-12-21 Visual direction: warm stone + ink + brick, Spectral + Hanken Grotesk, inspired by contexttravel.com (pending client approval)
- 2026-12-22 Booking: our own booking system on the new site, paid through iyzico. No Bókun on localtouristanbul.com; Bókun stays with the old site (localtouristanbul1.com), which will be retired.
- 2026-12-22 Hosting: the GoDaddy account has the domain and e-mail but no hosting plan. localtouristanbul.com currently shows a GoDaddy Website Builder site, which cannot run WordPress, so a hosting plan has to be bought. Replaces "client's existing hosting" above.
- 2026-12-22 Booking is built on WooCommerce (orders, checkout, e-mails), with dates, group size and availability in `localtour-core`, and iyzico for payment.
- 2026-12-22 Payment: the full price online when booking. No deposits.
- 2026-12-22 No limit on tours per day. The agency arranges guides and vehicles itself, so the site does not check capacity.
- 2026-12-22 Prices are per person, except the seven tours where the old site states one group price: Highlights, Golden Evenings, Layover, Discover Istanbul in 2 Days (up to 8, extra guests US$50), Old City Walking (up to 8), Istanbul After Dark (up to 4, extra guests US$25), full-day yacht (up to 10). Extra guests pay during the tour, as the tour pages say.
- 2026-12-23 Prices follow the booking calendar of the old site, which states them per tour (replaces the line above). Per group: 15 tours. Per person: Hagia Sophia & Blue Mosque, Cultural Highlights, Complete Istanbul (US$174, children aged 3–17 US$150), the 11-day and 15-day tours. 3 Day VIP: US$990 up to 3 guests, US$1,290 up to 8.
- 2026-12-23 Viator, GetYourGuide and the other sales channels keep running as they are. The new site does not touch them and there is no calendar link.
- 2026-12-22 iyzico is connected by our own small payment method in `localtour-core` (guests pay on iyzico's page), so no third-party payment plugin is needed.
- 2026-12-22 Languages run on Polylang (free) instead of WPML. Tours are WooCommerce products, which the free version does not cover, so `localtour-core` does that part: price, duration, photos and status are copied from the English tour to its translations.
- 2026-12-22 SEO plugin: Yoast SEO (free) instead of Rank Math. Redirects from the old site are done in our own code.
- 2026-12-22 iyzico test keys and the application come later.
- 2026-12-23 Hosting: GoDaddy Managed WordPress Ultimate, data centre Europe, PHP 8.3 (replaces the Hostinger recommendation). The new site is built on the host's temporary address as a password-protected test site; the domain is connected last.
- 2026-12-23 Website emails go through Brevo (free plan, API) with FluentSMTP. Chosen over the Gmail API, which needs access to the whole mailbox and stops when its password changes. The mailbox stays at Google Workspace.
- 2026-12-23 iyzico pays out in Turkish lira, converted from dollars for a fee. Waiting for the client's consent.
- 2026-12-24 The privacy, distance sales and cancellation pages exist as drafts in five languages. Publishing one puts it into the footer and the checkout by itself; until then links go to the matching section of the terms page.
- 2026-12-24 "About us" is linked in the footer, because a seventh item does not fit the main menu at 1280 px in four of the five languages.
- 2026-12-24 One real test order may be made on the new site. Never through Bókun or the old site, which charge commission (client).

## Open

0. Deposit and cancellation, answered by the client on 2026-12-24 but not built yet: guests pay 25% when booking and the rest during the tour. Free cancellation with a full refund until 1 month before the tour; after that the 25% is kept. No extra rule for the last day. To be reviewed during the season. This would replace "full price online, no deposits" (2026-12-22) and the 7-day rule. Still to settle:
   - Is "1 month" 30 days?
   - How is the rest paid during the tour: cash, card, which currencies?
   - Does it also hold for the multi-day tours, and for the seven tours with 24-hour cancellation on the old calendar?
   - Does the lawyer use the same rule in the cancellation text and the distance sales agreement?

1. Private Shopping Tour has three group prices on the old site (small US$245, middle US$285, large US$335) without saying how many guests each covers. It cannot be booked online until the client says so.
2. Cancellation (see 0): the old calendar gives free cancellation up to 24 hours for seven tours (3 Day VIP, Private Shore Excursion, Private Shopping, Complete Istanbul, Cultural Highlights, Hagia Sophia, airport transfer), 7 days for the rest. The terms say 7 days for all.
3. Multi-day Türkiye tours: bookable online or inquiry-only.
