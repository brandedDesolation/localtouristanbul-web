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
- 2026-12-24 Deposit: guests pay 25% online when booking and the rest in cash during the tour. Replaces "full price online, no deposits" (2026-12-22). The percentage is in Settings > Local Tour; 100 brings the full price online back. The client wants to review it during the season.
- 2026-12-24 Cancellation: the deposit is refunded in full until 30 days before the tour, and kept after that. No extra rule for the last day. It holds for every tour, including the seven that had 24 hours on the old calendar.
- 2026-12-24 Hakan also guides but is not listed among the guides (his wish). His name stays in the guest review.
- 2026-12-24 The lawyer writes in Turkish or English; we translate the texts into the other languages.
- 2026-12-24 Tour addresses stay as long as they are: they are the old slugs, and shortening them would add redirects without helping search.
- 2026-12-24 No currency switcher for now: iyzico charges in US dollars, and converted prices would not match the bill.
- 2026-12-24 Logo: the wordmark with the tea glass, the bridge and the ferry, chosen by İpek. Redrawn as SVG in our ink and sea colours (`assets/img/` of the theme); one light colour in the footer. The tea glass is the browser icon.
- 2026-12-24 We do not call ourselves "small". Texts say "licensed travel agency" and "one team".
- 2026-12-24 Home page: "How it works" and a row of photos of real guests, from the client's own Bókun photos. No photos with children.
- 2026-12-24 The rest of the price is paid in Istanbul at the start of the tour. The site does not name a payment method; guests ask and get the answer by message (client). Replaces "in cash during the tour".
- 2026-12-24 Cancellation, final: the deposit is refunded in full until 7 days before the tour and kept after that (replaces 30 days).
- 2026-12-24 The large word at the very bottom of the page, behind the skyline, stays the text "localtouristanbul", not the logo.
- 2026-12-24 No links from our site to our listings on Viator, GetYourGuide or Airbnb: the site exists to avoid their commission. Naming them in a sentence is fine (client).
- 2026-12-24 If iyzico does not work out, payment is connected through a bank instead (client).
- 2026-12-24 Videos stay on the client's YouTube channel (@localtouristanbul) and are only linked. YouTube is loaded after the visitor presses play, not before. The privacy text has to name YouTube.
- 2026-12-24 Stops and times of seven tours come from the client's own Tripadvisor listings (PDFs from İpek, 2026-12-24). Ticket prices are left out, because the listings name different prices for Hagia Sophia (US$29 and US$31).
- 2026-12-24 Private Shopping: US$245 for up to 4 guests is the only price we know for certain; larger groups send a message. The US$285 and US$335 of the old site are dropped.
- 2026-12-24 No price for the Hagia Sophia ticket on the site: it is about EUR 25 and changes often.
- 2026-12-24 The guest photos may be used on the site (İpek).
- 2026-12-24 Programmes, start times and meeting points also come from the public Bókun data of the old site's booking window (no login needed). A time per stop is only shown where the client's own listings give one.
- 2026-12-24 The Two-Week Adventure takes 13 days, as in its programme (client). The old site and Bókun still say 15.
- 2026-12-24 Private Shopping: US$245 up to 4 guests, US$285 up to 8 (Mercedes Sprinter), US$335 up to 15 (minibus), from the client's own Tripadvisor listing. All three can be booked online; larger groups send a message. Replaces the entry above that drops US$285 and US$335.
- 2026-12-24 A tour can name its own languages on the product screen. Cultural Highlights is in English only, as in the client's listings; all others show the languages of our guides.
- 2026-12-25 Phone and WhatsApp: main number +90 532 325 15 57, second number +90 534 556 28 07 (client). +90 536 450 30 19 is no longer on the site.
- 2026-12-25 Reviews: word for word from the client's two Viator listings (texts from İpek), on the layover and the cruise tour page and together on the home page. Name, month and "Viator", no link, no stars, no count or average, because it is a selection made by the client. No Review schema: Google does not accept reviews copied from other sites.
- 2026-12-25 The opening of the cover takes three seconds and starts when the photo has loaded. The cruise and layover section shows six photos from the client's Drive.
- 2026-12-25 Photos from the client's Drive are not committed, because this repository is public. They go into `wp-content/ltist-photos/` of the site before `wp ltist import`.
- 2026-12-25 Home page hero: a cover photo across the first screen (İpek, after the client asked for a cover photo). The layout with the photo beside the text stays available under "Layout" in the hero widget.
- 2026-12-25 The tour details stay as they are for the launch. The client edits the tours himself afterwards and starts selling step by step (client, by phone). Open questions about single tours do not hold up the launch.
- 2026-12-25 The cover photo is approved, and Nihal may be named in the reviews (client).
- 2026-12-25 Guests can leave a review: the button "Would you like to leave a review?" below the reviews on the home page and on every tour page opens a window with the form (İpek: the form should not take space on the page). It asks for the tour, text, tour date, name and email; no booking number (İpek) and no stars. Nothing appears by itself: the agency gets an email, checks by email address, name and date that there is a booking, and presses Publish in the menu Reviews. The reason is article 28/B of the Turkish regulation on commercial advertising, in force in its new form since 2026-08-01: only buyers may review, the purchase has to be verified, and good and bad reviews are treated alike and stay for at least a year. We know the article from summaries, not from the official text; the lawyer should confirm it, also for the reviews copied from Viator.
- 2026-12-25 The cover opens with the photo, then the text arrives by itself, not on scroll, so that visitors see at once what is sold. No further animations on the site.

## Open

1. Multi-day Türkiye tours (11 and 13 days): bookable online or inquiry-only, and how many days ahead? Today the calendar takes them from tomorrow on, with a 25% deposit.
