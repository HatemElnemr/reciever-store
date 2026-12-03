# SignalTech storefront redesign — design notes

This document describes the theme implemented on `feat/storefront-redesign`. It is
written so another developer can pick the work up without re-reading the whole
diff.

## 1. Start here

- Branch: `feat/storefront-redesign` (never commit or push to `main`; Railway
  deploys from `main`).
- Local store: XAMPP + MySQL, `http://localhost/opencart/reciever-store/`.
  Staging table prefix in this install is `oc_`, but the scripts read `DB_PREFIX`
  from `config.php`, so they are portable.
- Default language is Arabic (RTL) with an English (LTR) toggle; currency is EGP.
- The theme is Arabic-first. Every layout rule uses CSS logical properties
  (`padding-inline`, `margin-inline`, `inset-inline`, `text-align: start`) so the
  same stylesheet serves RTL and LTR without a second RTL copy.

## 2. Where the design tokens live

All tokens are in the first `:root` block of
`catalog/view/stylesheet/signaltech.css`:

| Group | Examples |
| --- | --- |
| Colours | `--color-bg-base` (`#0b0d12`), `--color-surface-card` (`#111827`), `--color-accent-primary` (`#b6ff5c`), `--color-text-primary`, `--color-text-secondary`, `--color-alert-danger`, `--color-alert-warning`, `--color-info` |
| Radii | `--radius-sm`, `--radius-md`, `--radius-lg` |
| Spacing | `--space-1` … `--space-8` |
| Fluid type | `--text-xs` … `--text-hero` (all larger sizes use `clamp()`) |
| Shadows | `--shadow-sm`, `--shadow-md`, `--shadow-lg` |
| Aliases | `--ui-page`, `--ui-surface`, `--ui-ink`, `--ui-muted`, `--ui-line`, `--ui-accent`, `--ui-focus`, … |

Components use the `--ui-*` aliases so a palette change only touches one block.
Bootstrap variables (`--bs-body-bg`, `--bs-link-color`, …) are mapped to the same
tokens at the end of the file so untouched core templates stay on-brand.

The file is one cohesive stylesheet rather than a set of scattered overrides.
It keeps the original custom theme and adds a v2 component layer at the end;
newer rules are intentionally grouped after the legacy rules.

## 3. Fonts and icons

- `catalog/view/stylesheet/fonts/fonts.css` declares the self-hosted families.
- Families: **IBM Plex Sans Arabic** (Arabic 400/600/700 + Latin 400/600/700) and
  **IBM Plex Sans** (Latin 400/600/700). All use `font-display: swap`.
- The icon font is a self-hosted **Material Symbols Outlined** subset
  (`material-symbols-outlined.woff2`, 32 KB). It uses `font-display: block`,
  fixed `1em × 1em` size, `overflow: hidden`, and `speak: never`, so the raw
  ligature name can never flash if the font is slow.
- `.material-symbols-outlined` is the only icon class used by the new templates;
  Font Awesome is still loaded because core OpenCart templates use it.
- Arabic and English body text uses the same `font-family` stack; the language
  switch changes only `dir`/`lang`, not the token names.

## 4. Templates and files changed

### Twig templates
- `catalog/view/template/common/header.twig` — sticky compact header, skip link,
  logo, full-width search, language/currency/wishlist/cart/account row,
  accessible mobile menu toggle.
- `catalog/view/template/common/home.twig` — hero, model-number compatibility
  search, quick-search chips, trust strip, filtered category tiles, product grid,
  AJAX result cards. The chips use terms that exist in both the Arabic and
  English demo product names (`4K`, `HD`, `USB`, `RF`) because the demo products
  do not have manufacturer records; the `brand_chips` view variable name is kept
  for the existing integration point.
- `catalog/view/template/common/footer.twig` — three-column footer, single
  "Contact us", WhatsApp button, mobile-menu and sticky-cart JS.
- `catalog/view/template/common/menu.twig` — store navigation using
  `active_route`.
- `catalog/view/template/common/language.twig`, `common/currency.twig` — semantic
  dropdowns, no inline styles.
- `catalog/view/template/common/cart.twig` — header cart panel and totals.
- `catalog/view/template/product/thumb.twig` — shared product card.
- `catalog/view/template/product/category.twig` — listing, refine chips,
  toolbar, empty state.
- `catalog/view/template/product/search.twig` — search panel, toolbar,
  no-results state.
- `catalog/view/template/product/special.twig` — specials listing.
- `catalog/view/template/product/product.twig` — gallery, buy box, options,
  visible specifications/compatibility table, attribute tab, sticky mobile
  add-to-cart. The visible table always has the model, brand (when set), product
  codes and availability, so demo products without attributes still show a
  spec/compatibility section.
- `catalog/view/template/error/not_found.twig` — polished 404.
- `catalog/view/template/checkout/cart_list.twig` — polished empty-cart state.
- `extension/opencart/catalog/view/template/module/banner.twig` — explicit
  `width`/`height` on banner images (CLS).

### Controllers / language (kept intentionally small)
- `catalog/controller/common/home.php` — adds `brand_chips` plus the wishlist and
  compare `formaction` links used by the homepage cards. The compatibility
  endpoint and `tech_specs` already existed in the baseline. This is a small
  view-model addition; no schema change.
- `catalog/controller/common/footer.php` — adds `telephone` and `home` to the
  footer view model.
- These two view-model additions are the only controller changes; everything else
  is template, language, CSS, font or image work.
- `catalog/language/ar|en-gb/...` — new copy for header, footer, home, product
  cards. Language files contain strings only (OpenCart 4 cannot store arrays in
  language files).
- `catalog/language/ar|en-gb/default.php` — breadcrumb home link now has an
  accessible visually-hidden label next to the house icon.

### Tools
- `tools/seed_demo_receivers.php` — demo seeder now assigns products to logical
  buckets (`receiver`, `remote`, `ir`, `accessory`) resolved by category name,
  instead of putting every product under "Satellite receivers".
- `tools/fix_demo_categories.php` — idempotent repair for stores already seeded
  with the old script. Preview by default; `--apply` to write. See §8.

## 5. Interactions (vanilla JS)

- Mobile menu: `data-st-menu-toggle` / `#st-header-nav`, Escape closes it and
  returns focus, clicking a link closes it on mobile.
- Sticky product add-to-cart: `[data-sticky-cart]` becomes visible after the buy
  box scrolls out of view; its button clicks the real `#button-cart` so options,
  validation and OpenCart's cart AJAX are preserved.
- Compatibility search: posts to `common/home.compatibility`, renders up to 3
  matches with model, price and product link.
- No new framework or jQuery plugin. OpenCart's jQuery and Bootstrap bundle are
  used as before.

## 6. Responsive rules

- Product grids: 2 columns on phones, 3 from 768 px, 4 from 1200 px.
- Category grid: aimed at 2/3/4 columns; tiles with zero products are hidden by
  the home template (`category.total > 0`).
- Touch targets: header controls, chips, add-to-cart, wishlist/compare and
  pager controls are at least 44 px. Mobile menu links are 48 px tall.
- Form controls are forced to 16 px below 768 px to stop iOS zoom.
- `:focus-visible` outlines are defined for links, buttons, `[role=button]` and
  `summary`; `prefers-reduced-motion` disables animation/transition durations.
- Long Arabic names and prices use `overflow-wrap: anywhere` and `min-width: 0`
  on grid/flex children.

## 7. Clearing caches after a deploy

OpenCart 4 renders Twig at request time, so template edits need no compile step.
After pulling a deploy:

1. In admin, **Dashboard → Developer → Theme** does not exist in every build;
   the reliable route is to clear the file caches.
2. Delete the contents of `system/storage/cache/` (keep the directory).
3. If you replaced a product/hero image, delete the matching files in
   `image/cache/` so OpenCart regenerates the resized versions.
4. Hard-refresh the storefront (Ctrl/Cmd + Shift + R) because the stylesheet is
   cached by the browser.

No database migration is required by the theme.

## 8. Data fixes (manual / idempotent, never run on production)

### 8.1 Demo categories
The original seeder put all seven `ST-DEMO-*` products in one category. The
fixed seeder assigns by SKU, and this script repairs an existing database:

```powershell
C:\xampp\php\php.exe tools\fix_demo_categories.php           # preview
C:\xampp\php\php.exe tools\fix_demo_categories.php --apply   # write
```

It is idempotent and only touches SKUs beginning with `ST-DEMO-`.

Manual admin alternative: **Catalog → Products**, edit each demo product →
**Links → Categories**, then move remotes to the remote category, IR/RF to the
accessories category, and receivers to the receiver category.

Equivalent SQL (review names before running; back up first):

```sql
-- Example only. Replace the category IDs with the IDs shown in
-- Catalog → Categories on your install.
UPDATE oc_product_to_category pc
JOIN oc_product_code code ON code.product_id = pc.product_id AND code.code = 'sku'
SET pc.category_id = 59
WHERE code.value IN ('ST-DEMO-MAGIC-003', 'ST-DEMO-RF-006');

UPDATE oc_product_to_category pc
JOIN oc_product_code code ON code.product_id = pc.product_id AND code.code = 'sku'
SET pc.category_id = 61
WHERE code.value IN ('ST-DEMO-IR-004', 'ST-DEMO-WIFI-005');
```

### 8.2 SKU / image mismatches (report only)
- Every demo SKU/model starts with `ST-DEMO-`. Replace them before launch.
- `ST-DEMO-RF-006` (RF remote) uses `catalog/signaltech/rf-cloner.jpg`, which is
  an RF cloner image. Replace with a real RF remote photo or rename/update both
  the image and the product record.
- `ST-DEMO-SAT-007` uses `slider-accessories.jpg`, a banner crop rather than a
  clean product shot.

### 8.3 Enable SEO URLs (manual, no infra edit)
1. Admin → **System → Settings → Store** → **Server** tab.
2. Set **Use SEO URLs** to **Yes**.
3. Ensure **Rewrite Base** is correct (usually `/` behind Railway's proxy).
4. Save and clear caches.
5. For Apache, `mod_rewrite` must be enabled and the docroot must allow
   `.htaccess`. A minimal rule is:

```apache
RewriteEngine On
RewriteBase /
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([^?]*) index.php?_route_=$1 [L,QSA]
```

Do not change `Dockerfile`, `deployment/` or `.htaccess.txt` from this branch;
the platform owner should confirm the Apache/proxy configuration.

## 9. WhatsApp number

Edit `catalog/view/template/common/footer.twig`, near the bottom:

```twig
{% set whatsapp_number = '' %}
```

Put the real number in international format, digits only, for example
`'201234567890'`. The link is `https://wa.me/{{ whatsapp_number }}`. While the
value is empty the button still renders (and is labelled) but points at
`https://wa.me/`; set a number before launch.

## 10. Deploying on Railway

1. Push `feat/storefront-redesign` and open a PR into `main`.
2. Review the diff and the checks in the final report.
3. Railway deploys `main` automatically; merging the PR is the deploy step.
4. No new environment variables are required. The fonts and images are committed
   to the repository.
5. After deploy, clear `system/storage/cache/` if the platform does not do it,
   and confirm `image/cache/` was regenerated for the new hero image.

## 11. Rollback

Revert the merge commit on `main` or deploy the previous image. The change is
theme-only apart from two small view-model additions in
`catalog/controller/common/home.php` and `footer.php`; there is no schema
change, so rollback is a plain code revert.
