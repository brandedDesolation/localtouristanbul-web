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

## Open

1. Booking, how to build it: proposed WooCommerce (orders, checkout, e-mails) + iyzico's plugin + dates, group size and availability in `localtour-core`. Also open: do Viator / GetYourGuide bookings keep running through Bókun? If so, dates must be blocked in both systems to avoid double bookings.
2. Prices: per person or per group, per tour. Currency USD only, or multi-currency. The old site states one group price for: Old City Walking (up to 8), Highlights (up to 8, +$50 per extra guest), Golden Evenings (up to 8, +$50 per extra guest), Layover (up to 8). The rest: check in Bókun.
3. Multi-day Türkiye tours: bookable online or inquiry-only.
