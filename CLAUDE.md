# CLAUDE.md – Local Tour Istanbul website

Start with `docs/status.md`: what is done, what is next and what we are waiting for.

## Project

New multilingual booking website for Local Tour Istanbul, a small Istanbul travel agency selling private tours to foreign tourists. Goal: direct online sales to reduce OTA commissions (Viator, GetYourGuide), later a marketplace for other agencies' tours.

- Developer / SEO / maintenance: İpek. She writes in Turkish; all code, comments, commit messages and docs in this repo are in English.
- Client edits page content himself in Elementor. Never hardcode content that belongs in the editor.
- New site domain: localtouristanbul.com, on GoDaddy Managed WordPress (Ultimate).
- Old site: https://www.localtouristanbul1.com (Duda + Bókun widget, extra domain). Tour data: `docs/tours.csv`. Tour photos are hosted in Bókun.

## Stack

- WordPress (latest), PHP 8.2+, MySQL/MariaDB
- Page builder: Elementor (client-editable)
- Theme: lightweight parent theme + child theme `localtour-child`
- Custom code: plugin `localtour-core` (all custom functionality lives here, not in the theme)
- Booking and payment: WooCommerce with our own booking code and our own iyzico payment method in `localtour-core`. Bókun stays with the old site.
- Multilingual: Polylang, free version (EN default; ES, DE, PT, JA)
- SEO: Yoast SEO, free version
- Emails: Brevo through FluentSMTP
- Cache/performance: the host's page cache, WebP images
- Analytics: GA4, Search Console, Meta Pixel / Conversions API

## Repo layout

```
/
├─ CLAUDE.md
├─ README.md
├─ docs/                     # status.md, decisions.md, tours.csv, content notes
├─ wp-content/
│  ├─ themes/localtour-child/
│  ├─ plugins/localtour-core/
│  └─ mu-plugins/            # only small must-use helpers
├─ plugins.txt               # third-party plugins + versions (not committed as code)
├─ .env.example
└─ .gitignore
```

WordPress core, third-party plugins, uploads and secrets are NOT committed.

## Environments

- local: LocalWP (or wp-env), URL in `.env`
- staging: on the host, password-protected, `noindex`
- production: live site

Flow: local → commit → deploy to staging → test → deploy to production. Never edit production files directly. Database/content changes made by the client in production are the source of truth; pull production DB to local/staging, never push a DB to production.

## Commands

```
wp plugin list
wp theme list
wp cache flush
wp search-replace 'https://prod-url' 'https://local-url' --skip-columns=guid --dry-run
wp i18n make-pot wp-content/plugins/localtour-core
```

## Coding rules

- Follow WordPress Coding Standards. Prefix all functions, hooks, options and CSS classes with `ltist_`. Text domain: `localtour`.
- Every user-facing string translatable (`__()`, `esc_html__()`), so it can be translated.
- Escape all output, sanitize all input, use nonces and capability checks.
- No secrets in code. Read keys (iyzico, APIs) from `wp-config.php` constants or `.env`; keep `.env.example` updated.
- Payments: use iyzico sandbox everywhere except production. Never log card data.
- Keep plugins minimal. Before adding a third-party plugin, explain why and add it to `plugins.txt`.
- Performance matters (mobile tourists): no heavy libraries, lazy-load images, test with PageSpeed.

## SEO rules

- One URL per language (`/es/`, `/de/`, `/pt/`, `/ja/`) with hreflang (Polylang).
- Keep old tour slugs; add 301 redirects from `/tour/<slug>` on the old domain/structure to the new tour URLs.
- Schema: TravelAgency, Product/Offer for tours, FAQPage, Review.

## Working with İpek

- Explain decisions briefly; ask before large refactors or adding dependencies.
- When something depends on an open decision in `docs/decisions.md`, stop and ask.
- Update `docs/decisions.md` when a decision is made.
