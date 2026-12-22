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
- 2026-12-22 iyzico is connected by our own small payment method in `localtour-core` (guests pay on iyzico's page), so no third-party payment plugin is needed.
- 2026-12-22 Languages run on Polylang (free) instead of WPML. Tours are WooCommerce products, which the free version does not cover, so `localtour-core` does that part: price, duration, photos and status are copied from the English tour to its translations.
- 2026-12-22 SEO plugin: Yoast SEO (free) instead of Rank Math. Redirects from the old site are done in our own code.
- 2026-12-22 iyzico test keys and the application come later.

## Open

1. Do Viator / GetYourGuide bookings keep running through Bókun? If so, dates must be blocked in both systems to avoid double bookings.
2. Confirm per person or per group with the client before going live: both shore excursions, 2-hour yacht, Exclusive Shopping, Private Shopping, Timeless Istanbul, 3 Day VIP, airport transfer.
3. Multi-day Türkiye tours: bookable online or inquiry-only.
