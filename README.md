# localtouristanbul-web

Code for the new Local Tour Istanbul website (localtouristanbul.com).

Only custom code lives here: the `localtour-child` theme, the `localtour-core` plugin and must-use helpers. WordPress core, third-party plugins, uploads and secrets are not committed.

## Local setup

1. Create an empty WordPress site in LocalWP (PHP 8.2+).
2. Clone this repo and link or copy `wp-content/themes/localtour-child` and `wp-content/plugins/localtour-core` into the site's `wp-content`.
3. Install the plugins listed in `plugins.txt`.
4. Copy `.env.example` to `.env` and fill in local values.
5. Activate the child theme and `localtour-core`.
6. Run `wp ltist setup` once. It creates the pages and menus the theme expects and sets the Elementor colours; running it again changes nothing that exists.
7. Run `wp ltist import` once for the first content: 20 tours (as WooCommerce products), two guides, their photos and the home page. It needs internet access for the photos, takes a few minutes, and skips anything that already exists.

Tour pages are edited on the product screen: overview = product description, photos = product image and gallery, everything else in the "Tour page" tab. Cancellation rules and the van are the same on every tour and live in Settings > Local Tour. The WooCommerce shop and category pages redirect to `/tours/`.

Contact and company details are edited in the admin under Settings > Local Tour.

See `CLAUDE.md` for conventions and `docs/decisions.md` for decisions.
