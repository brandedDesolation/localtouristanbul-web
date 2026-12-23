# Feature ideas for the new site

Short research note, 2026-12-21. Goal: more direct bookings from foreign private-tour guests (cruise, layover, families) without becoming a marketplace. Ideas are grouped by what they depend on. Nothing here is decided; items that touch booking wait for `docs/decisions.md` #1 and #2.

## Already in the prototype

- Guide pages: list of guides, one page per guide with languages and the tours they lead, "Request this guide".
- Custom tour request above the footer on every page (dates, group size, trip type, guide, language), sent by WhatsApp or email.
- Tour PDF download (printed from the tour page).
- Language switcher (EN, ES, DE, PT, JA) with prototype translations.

## Can be built now (no open decision)

1. **Cruise day details in the request form.** Ship name, port (Galataport), arrival and all-aboard times. Cruise guests plan around these, and the agency needs them anyway. Shore-excursion sellers lead with "back to the ship in time" ([Shore Excursions Group](https://www.shoreexcursionsgroup.com/worry-free-travel)); ToursByLocals goes further with a written return-to-ship guarantee that covers reaching the next port ([ToursByLocals](https://www.toursbylocals.com/travel-blog/shore-excursions-and-our-return-to-ship-guarantee)). We only state what the client actually promises: ask Hakan Bey.
2. **Layover fit check.** Guest enters flight arrival and departure; the page says which layover tours fit. Needs the client's rule (minimum layover hours, visa note).
3. **Trust row.** TÜRSAB licence no. 1384, own guides and vehicles, secure payment (once live), and real review counts with a link to the source. No invented numbers.
4. **Real reviews.** TripAdvisor / Viator widget or import with source links (placeholder already on the home page).
5. **Visitor info pages.** Mosque dress code, Friday prayer and closing days, Hagia Sophia ticket rules, cruise port and airport transfer times. Useful to guests and good for SEO; the old site had a travel blog to migrate with 301s.
6. **Tour facts per tour.** Walking level ("Easy" on the old site), child and wheelchair suitability, max group size, languages. Shown in the tour meta row and filterable.
7. **Featured tours by season**, editable by the client in Elementor (e.g. yacht tours in summer).
8. **Analytics events.** GA4 and Meta events for WhatsApp clicks, custom tour requests, PDF downloads and "Check availability", so we can see what brings bookings.

## Depends on the booking decision

9. **Simple mobile checkout.** Most travel traffic is mobile but converts worse than desktop; guest checkout without an account and a short, step-marked flow are the usual fixes ([WeTravel](https://academy.wetravel.com/increase-direct-bookings)).
10. **Deposit option.** The current terms already allow a 25–50% deposit; the booking system has to support it.
11. **Abandoned booking reminder email** for guests who start but do not finish ([Xola](https://www.xola.com/articles/how-to-get-more-direct-bookings-for-your-attraction/)).
12. **Direct-booking benefit** (e.g. a small online-only discount or a free extra) to give a reason not to book through Viator or GetYourGuide ([Arival](https://arival.travel/?p=168313)).
13. **Currency display** (USD plus approximate EUR/GBP), linked to decision #2.

## Not recommended

- "Only 2 spots left" style urgency banners: they do not fit a private-tour agency and the brand rules ("never salesy").
- Live chat widget: WhatsApp already covers this for this audience and is lighter.

Vendor sources (FareHarbor, Xola, WeTravel, Bókun) sell booking software; treat their conversion numbers as their own claims.
