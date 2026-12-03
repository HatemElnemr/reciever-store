# Task: Redesign and polish the SignalTech OpenCart storefront (fully responsive, Arabic RTL first)

## Context
This repo is an OpenCart 4.x store ("SignalTech / سيجنال تيك") that sells satellite receivers, original remotes, and IR/RF accessories in Egypt. It is deployed to Railway via the root `Dockerfile` and `deployment/docker-entrypoint.sh` (see `README_RAILWAY.md`). The default language is Arabic (RTL) with an English (LTR) toggle, and the currency is EGP. Most visitors will be on phones.

Relevant existing files (read them BEFORE changing anything):
- `catalog/view/stylesheet/signaltech.css` (existing custom theme CSS: extend and refactor it, do not blindly replace it)
- `catalog/view/stylesheet/stylesheet.css`, `stylesheet-rtl.css`, `bootstrap.css`, `bootstrap-rtl.css`, `bootstrap-icons.css`
- `catalog/view/template/**` (Twig templates: `common/header.twig`, `common/home.twig`, `common/footer.twig`, `product/*.twig`, etc.)
- `extension/opencart/catalog/**` (modules and their Twig templates, e.g. category/featured modules used on the homepage)
- `tools/seed_demo_receivers.php` (creates the demo products and categories)
- `image/catalog/signaltech/` (product and hero images)

## Hard rules
1. Work on a new branch `feat/storefront-redesign`. NEVER commit to `main` and never push to `main` (Railway deploys from it). Open a PR at the end if you can, otherwise leave the branch ready.
2. Do NOT edit OpenCart core: `system/`, `admin/`, and core controllers or models under `catalog/controller|model` unless a change is truly unavoidable, and if so explain why. Do not touch `config.php`, `php.ini`, `.htaccess.txt`, the `Dockerfile`, or deployment files, and never print or commit secrets or DB credentials.
3. Keep changes in the theme layer: CSS, Twig templates, small vanilla JS, and images/fonts. Prefer one cohesive stylesheet with CSS variables over scattered overrides. Avoid `!important` unless overriding Bootstrap is the only option.
4. Do not run seed or migration scripts against any production database. Anything that needs DB or admin changes must be written up as exact manual steps or as an idempotent script I can run myself.
5. Do not add heavy frameworks. Bootstrap 5 (already included) plus vanilla JS only. No jQuery additions beyond what OpenCart already ships.
6. Preserve all OpenCart functionality: add to cart, wishlist, compare, search, login, checkout, language and currency switch. Keep all Twig variables, form field names, element IDs, and `data-*` attributes that OpenCart's JS depends on.

## Step 0: Discover and plan (no edits yet)
- Get the store running locally (Docker or PHP + MySQL, whichever the repo supports). If you can't, say so and continue by reading the code.
- Read the files listed above and summarize: how the theme loads CSS, how the header, home, category-tile and product-card templates are structured, and how the icons are loaded. The live page output contains icon names such as `search`, `favorite`, `shopping_bag`, `person`, `arrow_forward` and `add_shopping_cart`, which suggests a Material icon font. Confirm how it loads and make sure raw icon text can never show if the font is slow or fails (self-host it, set `font-display`, and reserve the icon size).
- Write a short plan (files to change, order of work), then proceed.

## Step 1: Design system
- Define CSS variables on `:root` for colors (one primary, one accent, neutrals, success/warning/danger), radius, shadows, spacing scale, and a fluid type scale using `clamp()`.
- Use a good Arabic web font (Cairo or Tajawal, or IBM Plex Sans Arabic), self-hosted in `catalog/view/stylesheet/fonts/` with `font-display: swap` and subsetted weights (400/600/700 only). Provide a sensible fallback stack.
- Use CSS logical properties (`margin-inline-start`, `padding-inline`, `text-align: start`, `inset-inline-*`) so RTL and LTR both work from the same rules. Do not duplicate everything into `-rtl` files unless unavoidable.
- Visual direction: modern, clean, trustworthy electronics store. Dark-navy or deep-blue primary with a vivid accent, lots of whitespace, rounded cards, subtle shadows, and strong contrast (WCAG AA minimum).

## Step 2: Components and pages to enhance
1. **Header:** sticky and compact; logo; prominent search; language switcher; wishlist; cart with item count and total. On mobile: hamburger or slide-in menu, an icon row, and a full-width search that expands cleanly.
2. **Hero + model-number search (the main selling point):** make the "search by device model / receiver model / old remote code" box the visual centerpiece. Add brand quick-links or chips under it. Fix the duplicated label text in the brand field (it currently reads "البحث باسم العلامة التجارية العلامة التجارية"). Keep the existing form and its field names working.
3. **Trust strip under the hero:** 3 to 4 items (technical inspection before shipping, warranty, fast delivery in Egypt, support). Use icons and short Arabic text, and keep the wording from the current site. Do NOT add new guarantees or claims that aren't already in the content.
4. **Category tiles:** icon or image tiles in a responsive grid. Hide categories that have 0 products on the homepage. Remove the stray standalone "7" that appears above the category list.
5. **Product cards:** consistent image aspect ratio (e.g. 1:1 with `object-fit: contain`), model number as a small muted line, two-line title clamp, clear price (and old price if on special), availability badge, a clear add-to-cart button, a wishlist/compare icon with an accessible label, and hover/focus states. Lazy-load images with explicit width/height to avoid layout shift.
6. **Product page:** larger gallery with thumbnails that work on touch, a clear price and stock block, a spec/compatibility table section, and a sticky add-to-cart bar on mobile.
7. **Footer:** clean 3 to 4 column layout that collapses to accordions or stacked on mobile. Remove the duplicate "Contact us" links so it appears once in the footer.
8. **Floating WhatsApp button:** bottom corner (inline-end side), not overlapping the sticky add-to-cart bar. Use a placeholder `https://wa.me/` number via a single clearly-marked config variable or Twig setting, and tell me where to put the real number.
9. **Cart, checkout and account pages:** at minimum make them consistent with the new design and fully usable on mobile (inputs at least 16px so iOS doesn't zoom, full-width buttons, readable tables, or tables turned into stacked cards on narrow screens).
10. **States:** polished empty cart, empty category, 404, and search-no-results.

## Responsive requirements (must be verified, not assumed)
- Mobile-first. Test at 360, 390, 414, 768, 1024, 1280 and 1440 px widths, in both Arabic (RTL) and English (LTR).
- No horizontal scrolling at any width (`document.documentElement.scrollWidth <= window.innerWidth`).
- Touch targets at least 44x44 px, with comfortable spacing between tappable elements.
- Product grid: 2 columns on phones, 3 on tablets, 4 on desktop (or whatever reads best). Images scale without distortion.
- Header, menu, and search work with touch and keyboard. Visible `:focus-visible` states everywhere.
- Respect `prefers-reduced-motion`. Keep animations subtle (transform/opacity only).
- Check long Arabic strings, long product names, and large numbers (prices like 12,890.00 جنيه) for wrapping or overflow.

## Verification (do this and show results)
Use Playwright (install it as a dev tool outside the repo's runtime path, or in `/tmp`) to:
1. Load the home, a category, a product, cart, login, and contact page at each width above, in `ar` and `en`.
2. Save screenshots to `./.design-review/` (add that folder to `.gitignore`).
3. Assert: no horizontal overflow, no console errors, no failed network requests, no raw icon-ligature text visible, and all images have dimensions.
4. Run a quick Lighthouse (mobile) on the home and a product page and report Performance, Accessibility, and Best Practices scores before vs after. Aim for Accessibility >= 90.
5. Functionally test: add to cart, update quantity, remove, wishlist, compare, search by model number, language switch, and currency switch. Confirm none regressed.

## Content and data issues (report; fix only what is safe)
- The homepage shows 4 of 5 categories with 0 products, while remote and accessory products appear to sit in "Satellite receivers". Check `tools/seed_demo_receivers.php` for how categories are assigned. Fix the seed script so a fresh install assigns products to the right categories, and give me exact admin steps or an idempotent SQL snippet to fix the live data. Do not run it against production.
- All SKUs and model numbers start with `ST-DEMO-`, and some image filenames don't match the product (e.g. the RF remote uses `rf-cloner`). List these but don't rename anything that is referenced elsewhere without updating the references.
- SEO URLs are disabled (links look like `index.php?route=product/product&product_id=56`). Tell me how to enable them in admin, and what `.htaccess` change is needed in the Docker/Apache setup. Don't change infrastructure files yourself.

## Deliverables
1. The changes on the `feat/storefront-redesign` branch, in small logical commits (e.g. "design tokens + fonts", "header", "home hero", "product card", "product page", "footer", "responsive fixes").
2. A `DESIGN_NOTES.md` in the repo root covering: design tokens and where they live, which templates were changed, how to rebuild or clear the theme cache, and how to deploy on Railway.
3. A final report listing: what changed, before/after screenshots paths, Lighthouse before/after, anything you could not verify, anything that needs manual admin or DB steps, and any risks.

Work step by step. After finishing each major area (header, home, product card, product page, footer), run the responsive checks before moving to the next. If something is ambiguous, make a reasonable choice, note it in the report, and keep going. Don't stop to ask unless a requirement conflicts with a hard rule.