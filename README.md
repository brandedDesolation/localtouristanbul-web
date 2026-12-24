# localtouristanbul-web

Code for the new Local Tour Istanbul website (localtouristanbul.com).

Only custom code lives here: the `localtour-child` theme, the `localtour-core` plugin and must-use helpers. WordPress core, third-party plugins, uploads and secrets are not committed.

## Local setup

1. Create an empty WordPress site in LocalWP (PHP 8.2+).
2. Clone this repo and link or copy `wp-content/themes/localtour-child` and `wp-content/plugins/localtour-core` into the site's `wp-content`.
3. Install the plugins listed in `plugins.txt`.
4. Copy `.env.example` to `.env` and fill in local values.
5. Activate the child theme and `localtour-core`.
6. Run `wp ltist setup` once. It creates the pages and menus the theme expects and sets the Elementor colours; running it again only adds what is new.
7. Run `wp ltist import` once for the first content: 20 tours (as WooCommerce products), two guides, their photos and the home, tours, guides, terms, about and contact pages. It needs internet access for the photos, takes a few minutes, and skips anything that already exists.

Tour pages are edited on the product screen: overview = product description, photos = product image and gallery, everything else in the "Tour page" tab. Cancellation rules and the van are the same on every tour and live in Settings > Local Tour. The WooCommerce shop and category pages redirect to `/tours/`.

Contact and company details are edited in the admin under Settings > Local Tour. An empty KEP address is not shown.

The deposit in percent and the days for free cancellation are one field each. Texts use them as `{deposit}` and `{cancel_days}`, in the settings and in our Elementor widgets, so a change shows everywhere and in every language. The terms page and the legal pages are written by hand.

## Videos

Paste a YouTube link into the "Videos" widget, or into the video field on the product screen of the English tour. For a part of a video add `?t=260&end=390` (seconds). Embedding has to be allowed for the video in YouTube Studio.

## Updating a site

After deploying code that brings new pages, run these on the site. They add what is missing, bring unedited answers on the home page up to date (`data/updates.json`) and leave edited content alone:

```bash
wp ltist setup
wp ltist import
wp ltist languages
wp ltist seo
```

## Legal pages

Privacy, distance sales agreement, and cancellation and refund are drafts in five languages (`LTIST_Legal`). Edit one in Elementor (widget "Terms") and publish it. It then appears in the footer, at checkout and on the tour pages by itself. A language whose page is still a draft links to the English one, and before that to the section of the terms page. Do not change the address of the English pages; the code finds them by it.

## Test site

The test site runs on the host with `define( 'WP_ENVIRONMENT_TYPE', 'staging' );` in `wp-config.php`. Visitors need the password set under Settings > Local Tour; pages are never cached and search engines are kept out. Emails from it are real.

Deploy our code from a clean checkout:

```bash
rsync -rlptz --delete wp-content/themes/localtour-child/ USER@HOST:/html/wp-content/themes/localtour-child/
rsync -rlptz --delete wp-content/plugins/localtour-core/ USER@HOST:/html/wp-content/plugins/localtour-core/
```

## Languages

English is the source; Spanish, German, Portuguese (Brazil) and Japanese live under `/es/`, `/de/`, `/pt/` and `/ja/`. After `wp ltist import`:

```bash
wp language core install es_ES de_DE_formal pt_BR ja
wp language plugin install woocommerce es_ES de_DE_formal pt_BR ja
wp plugin install polylang --activate
wp ltist languages
```

`wp ltist languages` adds the languages and the first translations from `data/i18n/`. It can run again and leaves existing translations alone.

- Tours: change price, duration, guests, photos, categories and status on the English tour; the translations follow when it is saved. Texts are edited on each translation.
- A new tour appears in another language once its translation is added (the "+" in the product list).
- Texts from Settings > Local Tour are translated under Languages > Translations. If the English text changes, its translation has to be entered again.
- Buttons, labels and photo descriptions are in `languages/localtour-*.po`.
- Guests get emails in the language they booked in; the agency gets them in English.

## SEO

```bash
wp plugin install wordpress-seo --activate
wp ltist seo
```

- Yoast SEO handles titles, the sitemap (`/sitemap_index.xml`) and the descriptions of the home, tours, guides and terms pages. The first texts come from `data/seo.json`; edit them in the Yoast box.
- Tours and guides get their description from their own details, so the price in it is always the current one. A text in the Yoast box replaces it.
- Every site that is not `production` is closed to search engines, whatever Settings > Reading says.
- Old addresses (`/tour/...`, `/es/...`, `/de/...`, `/pt-br/...`) redirect to the new pages. This starts working for localtouristanbul1.com once that domain points to this host. The map is `data/redirects.json`.

## Speed

- The theme styles are printed inside the page, and pages built only from the Local Tour widgets load nothing from Elementor. Adding another widget, a background or an animation to a page brings Elementor's files back for that page.
- After an image size is added in `class-ltist-images.php`, run `wp media regenerate --only-missing --yes`.
- WooCommerce's order attribution is off, because it sets tracking cookies on every visitor.
- The live site needs the host's page cache. Cart, checkout and `wp-admin` must stay out of it.

## Booking and payment

Guests choose a date and the number of guests on the tour page and pay a deposit at checkout (25%, set in Settings > Local Tour). The rest is paid at the start of the tour; the amount is on the order, in the emails and in the order list. The WooCommerce total and refunds are the deposit only. Price basis (per person or per group), group size and the price of extra guests are set on the product screen; a tour whose basis is "Not confirmed" cannot be booked. The earliest day is in Settings > Local Tour. There is no limit on tours per day.

Payments go through iyzico's own payment page. Put these in `wp-config.php`, never in the repository:

```php
define( 'WP_ENVIRONMENT_TYPE', 'staging' ); // "production" only on the live site
define( 'IYZICO_API_KEY', '...' );
define( 'IYZICO_SECRET_KEY', '...' );
define( 'IYZICO_BASE_URL', 'https://api.iyzipay.com' ); // live site only
```

- Every site that is not production uses the iyzico sandbox, whatever the address says.
- The live site takes no payments until the live address is set.
- Without keys the tour page asks for a message instead. Local and test sites then offer a "Test payment" that takes no money.
- Orders marked "On hold" need a look in the iyzico panel before the tour is confirmed. Refunds can be made from the order screen.
- The host needs a working cron, which finds payments of guests who closed the page after paying.

## Emails

The host blocks SMTP, so FluentSMTP sends every email through Brevo's API as the address in Settings > Local Tour.

- The domain is authenticated in Brevo with three DNS records: `brevo-code` (TXT) and `brevo1._domainkey`, `brevo2._domainkey` (CNAME). SPF, DMARC (`p=reject`) and MX stay as they are.
- The key is `FLUENTMAIL_SENDINBLUE_API_KEY` in `wp-config.php`, never in the repository or the database. It only has the permission "Transactional email".
- Brevo's IP blocking for API keys must stay off, because the host's outgoing address changes.
- Email Logs in the FluentSMTP menu keep sent emails for 14 days; failed ones are tried again once and can be resent there.
- On the first day of each month the site emails the agency, so that the key stays in use (Brevo ends keys unused for 90 days) and an outage is noticed.

## Custom tour form

The custom tour form is above the footer on every page. Each request is stored under "Tour requests" in the admin (editors and administrators only) and emailed to the address in Settings > Local Tour. A request whose email failed is marked in the list. See Emails for how they are sent.

See `CLAUDE.md` for conventions and `docs/decisions.md` for decisions.
