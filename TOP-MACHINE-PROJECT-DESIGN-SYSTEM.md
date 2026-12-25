# Top Machine — Project & Design System Documentation

> **Document Purpose:** Permanent technical and design-system reference extracted directly from the **Top Machine (`top-machine`)** standalone WordPress theme source code, structured specifically to guide future development—especially the design and implementation of the **WooCommerce Single Product Page**—without guessing or breaking existing conventions.
>
> **Verification Scope:** Static inspection of all 46 theme files in the workspace (33 PHP files, 3 CSS files, 2 JS files, 7 JPEG images, 1 `README.md`). No PHP CLI, live WordPress instance, or live WooCommerce database is installed in the inspection environment; any runtime-dependent behavior is explicitly labeled as unverified.

---

## Table of Contents

1. [Project Identity & Architecture](#1-project-identity--architecture)
2. [Actual Technology Stack and Dependencies](#2-actual-technology-stack-and-dependencies)
3. [Complete Design System](#3-complete-design-system)
4. [Existing UI/UX Patterns](#4-existing-uiux-patterns)
5. [WooCommerce Product Architecture](#5-woocommerce-product-architecture)
6. [Product Templates, Hooks, Classes and Functions](#6-product-templates-hooks-classes-and-functions)
7. [Relevant File Paths and Their Responsibilities](#7-relevant-file-paths-and-their-responsibilities)
8. [Responsive Design Behavior](#8-responsive-design-behavior)
9. [SEO, Accessibility and Performance Considerations](#9-seo-accessibility-and-performance-considerations)
10. [Technical Constraints, Risks and Compatibility Requirements](#10-technical-constraints-risks-and-compatibility-requirements)
11. [Recommendations for the Single Product Page](#11-recommendations-for-the-single-product-page)
12. [Confirmed Facts vs. Assumptions vs. Recommendations](#12-confirmed-facts-vs-assumptions-vs-recommendations)

---

## 1. Project Identity & Architecture

### 1.1 Theme Identity (`style.css` & `functions.php`)

| Property | Exact Source Value |
|---|---|
| **Theme Name** | `Top Machine` |
| **Brand Name (FA)** | `گروه فنی تاپ ماشین` (Legal / historical entity: `تجهیز اوژن پرهون`, founded Spring 1390 / 2011) |
| **Brand Name (EN)** | `Top Machine` |
| **Brand Slogan** | `تخصص متعهدانه` |
| **Theme URI / Author URI** | `https://topmachine.ir/` |
| **Version (`TM_VERSION`)** | `1.0.0` |
| **Text Domain** | `top-machine` |
| **WordPress Minimum / Tested** | Requires at least `6.4` · Tested up to `6.7` |
| **PHP Minimum** | `8.1` (`declare(strict_types=1);` enforced in every PHP file; PHP 8 `match` expressions, `str_starts_with()`, union/mixed types used throughout) |
| **License** | GNU General Public License v2 or later |
| **Direction / Locale** | Persian RTL (`direction: rtl`, `fa_IR` target) |
| **Theme Type** | 100% standalone classic WordPress theme (no parent theme, no theme framework, no page builder) |

### 1.2 Global Constants (`functions.php`)

```php
define('TM_VERSION', '1.0.0');
define('TM_DIR', get_template_directory());
define('TM_URI', get_template_directory_uri());
```

### 1.3 Architectural Pattern

Top Machine uses a **modular, service-registered PHP architecture** loaded deterministically via an explicit `$tmModules` array in `functions.php` (no Composer autoloader required). Every service class uses a `final class` with a static `register(): void` entry point attached to WordPress hooks:

1. `TopMachine\Performance\VersionedCache::register()`
2. `TopMachine\Homepage\HomepageRepository::register()`
3. `TopMachine\Homepage\HomepageMigrator::register()`
4. `TopMachine\Setup\ThemeSetup::register()`
5. `TopMachine\Setup\Assets::register()`
6. `TopMachine\WooCommerce\CatalogService::register()`
7. `TopMachine\Integrations\InquiryHandler::register()`
8. `TopMachine\Admin\HomepageMetaBox::register()`
9. `TopMachine\Admin\SettingsPage::register()`
10. `TopMachine\SEO\SeoManager::register()`

### 1.4 Three-Layer Content Ownership ("Native WordPress First")

The theme strictly separates data ownership across three layers:

1. **Layer A — Native WordPress & WooCommerce Entities:**
   - Static Front Page (`page_on_front`) owns Hero H1 (`post_title`), Hero description (`post_excerpt`), and Hero primary image (`_thumbnail_id`).
   - WordPress Customizer (`custom_logo`) owns the site logo.
   - WordPress Menus own `primary` (both desktop and mobile drawer), `footer_quick`, and `footer_products`.
   - Native WooCommerce owns `product_cat` taxonomy terms and `WC_Product` objects (simple and variable).
   - Native WordPress `post` records own Industrial Articles and the Blog Archive (`page_for_posts`).
   - Private Custom Post Type `tm_inquiry` stores consultation and price inquiry submissions (zero custom DB tables).
2. **Layer B — Structured Static Front Page Post Metadata (`_tm_home_*`):**
   - 11 registered post meta keys on `page` (`_tm_home_sections`, `_tm_home_hero`, `_tm_home_advantages`, `_tm_home_categories`, `_tm_home_products`, `_tm_home_engineering`, `_tm_home_process`, `_tm_home_about`, `_tm_home_clients`, `_tm_home_articles`, `_tm_home_final_cta`) managed by `HomepageRepository` and edited via `HomepageMetaBox`.
3. **Layer C — Global Theme Options (`tm_theme_options`):**
   - Site-wide Brand Identity, Contact Details (`contact_phone`, `contact_email`, `contact_hours`, `contact_location_short`, `contact_address`), Social URLs (`whatsapp_url`, `telegram_url`, `instagram_url`), Global Header CTA (`header_cta_label`), Footer Copy (`footer_intro`, `footer_copyright`), and Fallback Navigation URLs managed in **Appearance → تنظیمات تاپ ماشین** (`SettingsPage`).
   - Legacy homepage keys inside `tm_theme_options` are preserved read-only as backward-compatible fallbacks and are never wiped on save (`SettingsPage::handleSave()` merges onto existing saved options).

---

## 2. Actual Technology Stack and Dependencies

### 2.1 Confirmed Runtime Stack

| Layer | Implementation | Notes |
|---|---|---|
| **Server / CMS** | WordPress `6.4+`, PHP `8.1+` (`strict_types=1`) | Classic PHP templates (`front-page.php`, `index.php`, `single.php`, `page.php`, `archive.php`, `search.php`, `404.php`) |
| **Markup** | Semantic HTML5 (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<figure>`, `<figcaption>`, `<footer>`) | Valid ARIA roles and landmarks |
| **Styling** | Pure handcrafted CSS3 with CSS Custom Properties (`:root`) and CSS Logical Properties (`margin-block`, `padding-inline`, `inset-inline`, `border-inline-start`) | Frontend: `assets/css/top-machine.css` (2,071 lines). Admin: `assets/css/admin-homepage.css` (342 lines). Zero preprocessors, zero CSS frameworks |
| **JavaScript** | Pure Vanilla ES5/ES6 IIFE JavaScript — **zero jQuery on frontend**, zero React/Vue/TypeScript | Frontend: `assets/js/top-machine.js` (250 lines, loaded with `strategy: 'defer'`, `in_footer: true`). Admin: `assets/js/admin-media.js` (261 lines, uses native WordPress `wp.media` API only) |
| **E-Commerce (Optional)** | Native WooCommerce (`class_exists('WooCommerce') && function_exists('wc_get_products')`) | HPOS (`custom_order_tables`) declared compatible; theme works error-free without WooCommerce |
| **Fonts** | `Vazirmatn` (Persian) + `Plus Jakarta Sans` (Latin/tabular numerals) | Loaded from Google Fonts CDN by default (`Assets::FONTS_URL`), or automatically switched to local self-hosted `/assets/fonts/vazirmatn.css` if present |
| **Icons** | Custom inline SVG helper `tm_icon(string $name, int $size = 20)` | 18 industrial line icons (`stroke-width="1.75"`, `currentColor`), zero icon-font libraries |
| **Caching** | `VersionedCache` (WP Object Cache + Transient fallback + O(1) `tm_cache_version` bump) | Zero third-party cache dependencies |

### 2.2 Explicitly Absent / Prohibited Dependencies

Confirmed absent from repository root and codebase:
- No `package.json`, `node_modules/`, `tsconfig.json`, Vite, Webpack, or Node.js tooling.
- No React, TypeScript, Tailwind CSS, Bootstrap, Alpine.js, jQuery frontend dependency, or FontAwesome/Lucide npm packages.
- No Elementor, Divi, WPBakery, Bricks, ACF, or third-party framework plugins.
- No `composer.json` or `vendor/` directory.

---

## 3. Complete Design System

All frontend visual tokens are defined in `assets/css/top-machine.css` (lines 15–43). Admin styles live separately in `assets/css/admin-homepage.css`.

### 3.1 Exact Colors & HEX / RGBA Values

#### Core Brand & Surface Tokens (`:root` in `assets/css/top-machine.css`)

| CSS Variable | Exact Value | Role / Usage |
|---|---|---|
| `--tm-orange` | `#F15A24` | Primary brand accent, primary CTA buttons, active links/underlines, kickers, icons, top CTA border, step numerals, focus outline |
| `--tm-orange-hover` | `#D94B18` | Hover state for primary buttons and orange links |
| `--tm-orange-soft` | `rgba(241, 90, 36, 0.1)` | Soft tinted background for `.tm-advantage__icon` |
| `--tm-navy` | `#142B3B` | Primary industrial dark authority color: headings, topbar background, secondary buttons, Engineering section background, Final CTA banner background, brand mark |
| `--tm-navy-deep` | `#0E202D` | Deeper navy: Footer background, dark media frame/caption background |
| `--tm-navy-surface` | `#1B374B` | Hover surface for `.tm-btn--secondary` |
| `--tm-slate` | `#536B7A` | Secondary industrial slate: hero description, authenticity notes, brand EN label, price-inquiry text, subtle accents |
| `--tm-bg` | `#F7F8FA` | Primary page canvas background, light section alternating background, form input default background, ghost button background |
| `--tm-surface` | `#FFFFFF` | Card background, navbar background, modal dialog background, white alternating sections |
| `--tm-text` | `#202A33` | Primary body copy and navigation links |
| `--tm-muted` | `#78838D` | Secondary/muted copy, card descriptions, metadata, timestamps, labels |
| `--tm-border` | `#E6E9ED` | Standard 1px hairline borders on cards, sections, dividers, inputs |
| `--tm-border-strong` | `#D3DAE1` | Hover border emphasis on cards, default border on form inputs |
| `--tm-success` | `#157A46` | Success message text (`.tm-form-status.is-success`, background `rgba(21, 122, 70, 0.1)`) |
| `--tm-danger` | `#C0342B` | Error message text (`.tm-form-status.is-error`, background `rgba(192, 52, 43, 0.1)`) |

#### Hardcoded Utility / Dark-Surface Colors (Verified in `assets/css/top-machine.css`)

| Value | Where Used |
|---|---|
| `#FFFFFF` | Pure white text on orange/navy surfaces, light button fill |
| `#FF875C` | Light orange kicker (`.tm-kicker--light`) and capability check icon on `#142B3B` navy background |
| `#F2F4F7` | Neutral industrial photo backdrop on `.tm-product-card__media` |
| `rgba(241, 90, 36, 0.18)` | `.tm-capability-list__icon` background on navy |
| `rgba(241, 90, 36, 0.32)` / `0.35` | Process timeline connector line (desktop horizontal / mobile vertical) |
| `rgba(20, 43, 59, 0.03)` | Blueprint grid lines on `.tm-hero__grid-bg` (`48px × 48px`) |
| `rgba(14, 32, 45, 0.52)` / `0.6` | Drawer backdrop / Modal backdrop |
| `rgba(255, 255, 255, 0.06)`–`0.94` | Subtle white dividers, borders, and text hierarchy on navy/footer surfaces |

#### Admin Palette (`assets/css/admin-homepage.css`)
Aligns with WP-Admin defaults (`#ffffff`, `#f6f7f7`, `#fafafa`, `#dcdcde`, `#1d2327`, `#50575e`, `#646970`, `#b32d2e`/`#d63638`) accented with Top Machine `--tm-navy` (`#142b3b`), `--tm-orange` (`#f15a24`), and WordPress info tint (`#f0f6fc` / `#c5d9ed`).

---

### 3.2 Typography & Font Hierarchy

#### Font Families & Loading (`inc/Setup/Assets.php` & `assets/css/top-machine.css`)

```css
--tm-font-fa: "Vazirmatn", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
--tm-font-en: "Plus Jakarta Sans", "Vazirmatn", system-ui, sans-serif;
```

- **Google Fonts URL (`Assets::FONTS_URL`):**
  `https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Vazirmatn:wght@400;500;600;700;800&display=swap`
- **Local Self-Hosted Override:** If `/assets/fonts/vazirmatn.css` exists, `Assets::enqueueFrontend()` loads it instead and `Assets::addResourceHints()` suppresses Google Fonts `preconnect`. *(Currently `/assets/fonts/` does not exist in the repo.)*
- **Tabular / Latin Utility (`.tm-latin-num`):** Applies `font-family: var(--tm-font-en); font-variant-numeric: tabular-nums;` — always paired with `dir="ltr"` for phone numbers, emails, SKUs, and Latin model numbers.

#### Verified Type Scale

| Role / Selector | Font Size | Weight | Line Height | Color | Notes |
|---|---|---|---|---|---|
| `body` (Base) | `16px` (`1rem`) | `400` | `1.75` | `--tm-text` (`#202A33`) | `text-rendering: optimizeLegibility; -webkit-font-smoothing: antialiased;` |
| Hero H1 (`.tm-hero__title`) | `clamp(1.85rem, 3.6vw, 3rem)` | `800` | `1.28` | `--tm-navy` | `text-wrap: balance` |
| Section H2 (`.tm-section-title`) | `clamp(1.5rem, 2.5vw, 2.15rem)` | `800` | `1.35` | `--tm-navy` (`#FFFFFF` for `--light`) | `text-wrap: balance` |
| CTA Banner Title (`.tm-cta-banner__title`) | `clamp(1.4rem, 2.4vw, 2rem)` | `800` | `1.35` | `#FFFFFF` | — |
| Direct Phone Display (`.tm-cta-banner__phone`) | `1.55rem` | `800` | — | `#FFFFFF` | `letter-spacing: 0.04em`, `.tm-latin-num` |
| Process Step Number (`.tm-process-step__num`) | `1.5rem` | `800` | `1` | `--tm-orange` | Two-digit Persian (`۰۱`–`۰۴`) |
| Modal Title (`.tm-modal__title`) | `1.2rem` | `800` | — | `--tm-navy` | — |
| Category Card H3 (`.tm-cat-card__title`) | `1.075rem` | `700` | `1.4` | `--tm-navy` | — |
| Article Card H3 (`.tm-article-card__title`) | `1.05rem` | `700` | `1.45` | `--tm-navy` | — |
| Hero Lead (`.tm-hero__desc`) | `1.025rem` | `400` | `1.85` | `--tm-slate` | `max-width: 58ch` |
| Product / Process Card H3 | `1rem` | `700` | `1.45` | `--tm-navy` | — |
| Section Subtitle (`.tm-section-subtitle`) | `0.975rem` | `400` | `1.75` | `--tm-muted` | `max-width: 64ch` |
| Long-Form Prose (`.tm-prose`, `.tm-about__prose`) | `0.96rem` | `400` | `1.9` | `--tm-text` | — |
| Primary Nav / Button (`.tm-nav__link`, `.tm-btn`) | `0.9375rem` | `600` | `1.3` | `--tm-text` / button variant | — |
| Kicker (`.tm-kicker`) | `0.875rem` | `700` | — | `--tm-orange` (`#FF875C` on navy) | — |
| Card Descriptions (`.tm-product-card__desc`, `.tm-advantage__desc`) | `0.85rem`–`0.875rem` | `400` | `1.65`–`1.75` | `--tm-muted` | — |
| Form Labels / Pricing / Notes | `0.84rem` | `600`–`700` | — | `--tm-navy` / `--tm-slate` | — |
| Topbar / Footer Bottom | `0.8125rem` | `400`–`600` | — | White alpha | — |
| Meta / Captions / Labels (`.tm-media-caption`, `.tm-product-card__meta`, `.tm-trust-strip__label`) | `0.78rem`–`0.8rem` | `400`–`600` | — | `--tm-muted` | — |
| Brand EN Subtitle (`.tm-brand__en`) | `0.75rem` | `600` | `1.25` | `--tm-slate` | `uppercase`, `letter-spacing: 0.06em`, `--tm-font-en` |

---

### 3.3 Spacing, Containers, Grids & Breakpoints

#### Containers
- **Standard Container (`.tm-container`):** `width: min(100% - 2rem, var(--tm-container)); margin-inline: auto;` where `--tm-container: 1240px`. On mobile (`<= 767px`), horizontal gutter tightens to `width: min(100% - 1.5rem, var(--tm-container));` (`12px` each side).
- **Narrow Editorial Container (`.tm-container--narrow`):** `width: min(100% - 2rem, var(--tm-container-narrow));` where `--tm-container-narrow: 840px`. Used in `single.php`, `page.php`, `404.php`, and single fallback in `index.php`.

#### Vertical Section Rhythm
- Standard `.tm-section`: `padding-block: clamp(56px, 6.5vw, 92px);`
- Anchor offset: `.tm-section[id^="tm-"] { scroll-margin-top: 120px; }` (`72px` at `<= 767px`) to clear sticky header.
- `.tm-section-head`: `margin-block-end: 36px; gap: 16px 24px;`
- Compact strips: `.tm-section--advantages { padding-block: 40px; }`, `.tm-section--cta { padding-block: 36px 64px; }`, `.tm-fallback-main { padding-block: 48px 64px; }`, `.tm-footer { padding-block: 56px 24px; }`.
- Sticky Header heights: Topbar `min-height: 40px` (hidden `<= 767px`) + Navbar `min-height: 74px` (desktop), `64px` (`<= 1023px`), `60px` (`<= 767px`).

#### Established Grid Patterns
- **Hero Split (`.tm-hero__layout`):** `grid-template-columns: minmax(0, 1.05fr) minmax(0, 1.15fr); gap: clamp(28px, 4vw, 56px);`
- **2-Column Split (`.tm-split`):** `grid-template-columns: repeat(2, minmax(0, 1fr)); gap: clamp(32px, 5vw, 64px);`
- **4-Column Catalog / Features (`.tm-products-grid`, `.tm-advantages-grid`, `.tm-process-steps`):** `grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px` (or `24px` for process).
- **3-Column Articles (`.tm-articles-grid`):** `grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px;`
- **6-Column Asymmetric Bento (`.tm-categories-bento`):** `grid-template-columns: repeat(6, minmax(0, 1fr)); grid-auto-flow: dense; gap: 22px;` — standard card `span 2`, `.tm-cat-card--wide` `span 3`.
- **Auto-Fit Fluid Grids:** `.tm-trust-strip` (`repeat(auto-fit, minmax(190px, 1fr))`), `.tm-clients-grid` (`repeat(auto-fit, minmax(150px, 1fr))`).
- **Asymmetric Conversion Banner (`.tm-cta-banner`):** `grid-template-columns: minmax(0, 1.4fr) minmax(240px, 0.6fr); gap: 32px;` (`.tm-cta-banner--single` collapses to `1fr`).
- **4-Column Footer (`.tm-footer__grid`):** `grid-template-columns: 1.35fr 0.85fr 1fr 1.3fr; gap: 36px;`

#### Breakpoints (`assets/css/top-machine.css`)
Desktop-first media queries:
1. `max-width: 1180px` — Products grid `4 → 3` columns; nav gap `24px → 16px`.
2. `max-width: 1023px` — Tablet switch: desktop nav & header CTA hide, mobile hamburger toggle appears; splits collapse to 1 column; 4-col/3-col grids become 2-col; bento becomes 2-col; CTA banner becomes 1-col; footer becomes 2-col; `.tm-hide-tablet` hides location in topbar.
3. `max-width: 767px` — Mobile switch: `.tm-topbar` hides; all content grids become 1-col; full-width CTA buttons; process steps convert into a left-bordered (inline-start) vertical timeline with orange circular nodes (`::before`).
4. `max-width: 360px` — Ultra-narrow mobile: `.tm-product-card__actions` stacks `2 → 1` column; `.tm-brand__en` hides.
5. `prefers-reduced-motion: reduce` — Collapses transitions/animations to `0.01ms` and `scroll-behavior: auto`.

---

### 3.4 Borders, Radiuses, Shadows & Motion

| Token | Value | Application |
|---|---|---|
| `--tm-radius-sm` | `6px` | Buttons, inputs, icon buttons, icon badges, social buttons, skip link, authenticity note, pagination buttons |
| `--tm-radius-md` | `10px` | Cards (`.tm-product-card`, `.tm-cat-card`, `.tm-article-card`, `.tm-advantage`, `.tm-process-step`, `.tm-client-logo`, `.tm-fallback-article`, `.tm-empty-box`), dropdown panel, CTA direct box |
| `--tm-radius-lg` | `14px` | Large frames (`.tm-hero__frame`, `.tm-engineering__frame`, `.tm-about__frame`), `.tm-cta-banner`, `.tm-modal__dialog` |
| `--tm-shadow-sm` | `0 2px 10px rgba(20, 43, 59, 0.05)` | Scrolled header, media frames, product/article card hover |
| `--tm-shadow-md` | `0 12px 32px rgba(20, 43, 59, 0.09)` | Dropdown menus, mobile drawer panel, modal dialog, category card hover |
| `--tm-ease` | `180ms cubic-bezier(0.16, 1, 0.3, 1)` | Default transition timing across links, buttons, borders, cards (category image zoom uses `320ms cubic-bezier(0.16, 1, 0.3, 1)`) |
| Borders | `1px solid var(--tm-border)` (`#E6E9ED`) | Primary separation language (flat, crisp industrial grid aesthetic; avoids heavy drop shadows). Signature accent rule: `border-top: 4px solid var(--tm-orange)` on `.tm-cta-banner` |

---

### 3.5 Buttons, Cards, Forms, Badges & Reusable Components

#### Buttons (`.tm-btn`)
Base: `min-height: 44px; padding: 10px 20px; border-radius: 6px; font-size: 0.9375rem; font-weight: 600; gap: 8px; white-space: nowrap;`. Active press feedback: `transform: translateY(1px)`.

| Modifier Class | Appearance |
|---|---|
| `.tm-btn--primary` | `#F15A24` bg, `#FFFFFF` text, hover `#D94B18` |
| `.tm-btn--secondary` | `#142B3B` bg, `#FFFFFF` text, hover `#1B374B` |
| `.tm-btn--outline-navy` | Transparent bg, `1px solid #142B3B`, `#142B3B` text, hover fills navy with white text |
| `.tm-btn--ghost` | `#F7F8FA` bg, `1px solid #E6E9ED`, `#202A33` text, hover border & text `#142B3B` |
| `.tm-btn--light` | `#FFFFFF` bg, `#142B3B` text, hover `#F7F8FA` (for dark navy banners) |
| `.tm-btn--outline-light` | Transparent bg, `1px solid rgba(255,255,255,0.35)`, `#FFFFFF` text (for dark navy banners) |
| `.tm-btn--sm` | `min-height: 40px; padding: 8px 14px; font-size: 0.875rem;` |
| `.tm-btn--lg` | `min-height: 48px; padding: 12px 24px; font-size: 0.95rem;` |
| `.tm-btn--full` | `width: 100%;` |
| `.tm-icon-btn` | `44px × 44px` square button with hairline border (used for modal/drawer close) |

#### Cards
All cards follow a consistent vertical flex composition (`display: flex; flex-direction: column; background: var(--tm-surface); border: 1px solid var(--tm-border); border-radius: var(--tm-radius-md); overflow: hidden;`):
- **Product Card (`.tm-product-card`):** `4/3` media on `#F2F4F7` backdrop + `.tm-product-card__body` (`padding: 18px`) containing meta (category + optional `محصول نمونه`), title, flex-growing description, top-bordered pricing block (`.tm-product-card__pricing`), and 2-column action grid (`.tm-product-card__actions`: primary `استعلام قیمت` button + ghost `مشاهده جزئیات` link/button).
- **Category Card (`.tm-cat-card` / `.tm-cat-card--wide`):** `4/3` (`16/10` when wide) hover-zoom media + body (`padding: 20px 22px 22px`) + orange link with `arrow-left`.
- **Article Card (`.tm-article-card`):** `16/10` media (or placeholder box) + body (`padding: 20px`) + date meta, title, excerpt, orange link.
- **Content Surface Card (`.tm-fallback-article`, `.tm-empty-box`):** White card surface (`padding: clamp(22px, 3.5vw, 40px)`) for standard inner pages/posts.

#### Forms & Inquiry Modal (`.tm-modal`, `.tm-inquiry-form`, `.tm-field`)
- `.tm-field`: vertical flex (`gap: 6px`), label `0.84rem` `600` `#142B3B`, inputs/textareas `padding: 10px 12px; border: 1px solid var(--tm-border-strong); border-radius: 6px; background: var(--tm-bg);`, focus transitions to white bg and `--tm-orange` border.
- `.tm-form-grid`: 2-column grid (`gap: 14px`), collapses to 1 column at `<= 767px`.
- `.tm-form-status`: `role="status" aria-live="polite"` with `.is-success` and `.is-error` variants.

#### Badges / Labels / Notes
No glossy pill badges are used. Restrained industrial indicators include:
- `.tm-kicker` / `.tm-kicker--light` (plain bold orange text above headings)
- `.tm-product-card__sample-tag` (inline muted slate label separated by `·`)
- `.tm-authenticity-note` (bordered white callout strip above sample grids)
- `.tm-media-caption` / `.tm-media-caption--dark` (subtle bar attached below `<figure>` images)
- `.tm-capability-list__icon` (`28px × 28px` tinted orange square) and `.tm-advantage__icon` (`42px × 42px` tinted orange square)

---

### 3.6 Icons & Image Conventions

#### Inline SVG Icons (`tm_icon()` in `inc/Helpers/TemplateHelpers.php`)
Size clamped to `14–48px`, `viewBox="0 0 24 24"`, `fill="none"`, `stroke="currentColor"`, `stroke-width="1.75"`, `stroke-linecap="round"`, `stroke-linejoin="round"`, `aria-hidden="true"`.

Available 18 icon keys:
`phone`, `clock`, `pin`, `mail`, `whatsapp`, `telegram`, `instagram`, `chevron-down`, `arrow-left`, `menu`, `close`, `compass`, `shield`, `consult`, `support`, `gear`, `delivery`, `check` (plus a circle fallback for unknown names).
*(Note: RTL directional cue uses `arrow-left` for "forward / read more / view details".)*

#### Registered WordPress & WooCommerce Image Sizes (`inc/Setup/ThemeSetup.php`)

| Size Name | Dimensions | Crop | Purpose |
|---|---|---|---|
| `tm-hero` | `1200 × 900` (4:3) | Hard (`true`) | Hero & About frames |
| `tm-category-wide` | `960 × 640` (3:2) | Hard (`true`) | Featured wide category cards |
| `tm-card` | `640 × 480` (4:3) | Hard (`true`) | Standard category, product, and article cards |
| `tm-engineering` | `1280 × 720` (16:9) | Hard (`true`) | Engineering split image |
| `tm-client-logo` | `240 × 120` | Soft (`false`) | Client/partner logos |
| WC `thumbnail_image_width` | `540px` | WooCommerce setting | WooCommerce product loop thumbnails |
| WC `single_image_width` | `920px` | WooCommerce setting | WooCommerce single product main image |
| `custom-logo` | `220 × 56` (flex W & H) | Soft | Header logo (`max-height: 48px` in CSS) |

#### Image Rendering Helper (`tm_render_image()` & `tm_resolve_image()`)
- Always prefer `tm_render_image($attachmentId, $size, $fallbackFilename, $fallbackAlt, $attrs)` when rendering Media Library attachments so WordPress outputs native `srcset`, `sizes`, `width`, `height`, `loading`, and `decoding="async"`.
- Bundled local fallback images in `/assets/images/` (all verified present):
  - `hero-carton-sealer.jpg` (`1200×896`, 741 KB)
  - `about-workshop.jpg` (`1200×896`, 971 KB)
  - `cat-bottle-capper.jpg` (`1200×896`, 747 KB)
  - `cat-bottle-sorter.jpg` (`1200×896`, 650 KB)
  - `cat-rotary-table.jpg` (`1200×896`, 651 KB)
  - `engineering-line.jpg` (`1376×768`, 963 KB)
  - `screenshot.jpg` (`1200×896`, 741 KB)
- **Authenticity Rule:** Local bundled images are marked `is_illustrative => true` and accompanied by a transparent Persian caption (`تصویر نمایشی ...`); real uploaded Media Library images (`is_illustrative => false`) omit the illustrative caption unless the admin sets a custom caption.

---

### 3.7 RTL Implementation Rules

1. **HTML Direction:** `header.php` outputs `<html <?php language_attributes(); ?><?php echo is_rtl() ? '' : ' dir="rtl"'; ?>>` to prevent duplicate `dir="rtl"` when WordPress `fa_IR` already emits it, while forcing RTL on non-RTL installs. `assets/css/top-machine.css` reinforces `html { direction: rtl; }`.
2. **CSS Logical Properties First:** The stylesheet consistently uses `margin-inline`, `padding-inline-start`, `padding-block`, `border-inline-start`, `inset-inline`, and `inset-inline-start` instead of physical `left`/`right` wherever layout flips matter.
3. **Explicit `dir="ltr"` Exceptions:** Always apply `dir="ltr"` + `.tm-latin-num` on phone numbers (`09124197921`), email addresses (`Tpmchn@gmail.com`), URLs, English brand names (`Top Machine`), SKUs, and technical model codes.
4. **Directional Arrows:** Forward/progression CTAs use `tm_icon('arrow-left')` (pointing left in RTL reading flow).
5. **Persian Numerals:** Use `tm_format_persian_step_number()` for sequential Persian step badges (`۰۱`, `۰۲`, ...), while sanitizing both Persian (`۰-۹`) and Arabic-Indic (`٠-٩`) digits in `SecurityGuard::sanitizePhone()` and `assets/js/top-machine.js`.

---

## 4. Existing UI/UX Patterns

1. **Industrial B2B Conversion-First UX (Inquiry over Cart Friction):**
   - Industrial packaging machinery rarely has fixed retail pricing. Every product card and consultation touchpoint prioritizes **«استعلام قیمت»** (`data-tm-open-inquiry="price_inquiry"`) and **«درخواست مشاوره تخصصی»** (`data-tm-open-inquiry="consultation"`), alongside direct click-to-call (`tel:`) and optional WhatsApp.
   - The modal `#tm-inquiry-modal` is globally available in `footer.php` on **every** template and automatically switches its heading (`inquiryHeading` vs. `consultHeading`), hidden `inquiry_type`, and pre-filled `subject` input based on `data-tm-open-inquiry` and `data-tm-inquiry-subject` attributes on any clicked button or link.
2. **Authenticity & Anti-Fabrication Guardrails:**
   - Never displays fake prices, fake stock badges, fake testimonials, fake client logos, or unverified social links.
   - Missing WooCommerce prices display `قیمت: تماس بگیرید / استعلام قیمت`.
   - Social links render only if populated in Theme Settings.
   - `#tm-clients` returns early (hides completely) when 0 verified logos exist.
3. **Alternating Surface Rhythm:**
   - Sections alternate cleanly between `#FFFFFF` (`--tm-surface`), `#F7F8FA` (`--tm-bg`), and authoritative `#142B3B` (`--tm-navy`) bands separated by `1px solid #E6E9ED` hairlines.
4. **Two-Level Sticky Header & Unified Mobile Drawer:**
   - Topbar (navy) shows phone, working hours, short location, and active social links (hides on mobile `<= 767px` so sticky chrome stays `60px` high).
   - Main navbar (white) shows logo/wordmark (right), primary menu with hover/click/Escape dropdowns (center), and orange CTA + mobile menu toggle (left).
   - Mobile drawer (`#tm-mobile-drawer`) renders the exact same WordPress `primary` menu via `MobileMenuWalker` with expandable accordions (`data-tm-mobile-accordion`) and consultation/call/WhatsApp footer actions.
5. **Global Vanilla JS Interactions (`assets/js/top-machine.js`):**
   - Delegated listeners for `[data-tm-header]` scroll shadow (`.is-scrolled`), `[data-tm-dropdown]` / `[data-tm-dropdown-trigger]`, `[data-tm-mobile-open]` / `[data-tm-mobile-close]` / `[data-tm-mobile-accordion]`, and `[data-tm-open-inquiry]` / `[data-tm-modal-close]` / `[data-tm-inquiry-form]`.
   - `Escape` closes modal, mobile drawer, and dropdowns; focus returns cleanly to trigger (including `mobileOpenBtn` when modal was launched from inside the mobile drawer).

---

## 5. WooCommerce Product Architecture

### 5.1 Current WooCommerce Support Status (Confirmed in Code)

| Capability | Status | Exact Location |
|---|---|---|
| `add_theme_support('woocommerce', ...)` | **Implemented** (`thumbnail_image_width: 540`, `single_image_width: 920`, `product_grid: 4 cols / 3 rows`) | `inc/Setup/ThemeSetup.php:54-65` |
| Gallery Zoom, Lightbox, Slider (`wc-product-gallery-zoom`, `-lightbox`, `-slider`) | **Implemented** | `inc/Setup/ThemeSetup.php:66-68` |
| HPOS Compatibility (`custom_order_tables`) | **Implemented** via `before_woocommerce_init` → `FeaturesUtil::declare_compatibility()` | `inc/Setup/ThemeSetup.php:21, 87-96` |
| Body class indicator (`tm-has-woocommerce`) | **Implemented** | `inc/Setup/ThemeSetup.php:108-110` |
| WooCommerce Content Wrappers (`openShopWrapper` / `closeShopWrapper`) | **Implemented** — removes default WC wrappers and outputs `<main id="tm-main" class="tm-main tm-woo-main" role="main"><div class="tm-container">...</div></main>` | `inc/WooCommerce/CatalogService.php:42-61` |
| Homepage Category Cards (`product_cat` binding + overrides) | **Implemented** (`CatalogService::getCategoryCards()`) | `inc/WooCommerce/CatalogService.php:69-173` |
| Homepage Featured Products (`WC_Product` simple & variable, `$product->is_visible()`, custom order) | **Implemented** (`CatalogService::getFeaturedProducts()`) | `inc/WooCommerce/CatalogService.php:181-338` |
| Cache invalidation on product create/update/stock change | **Implemented** (`woocommerce_update_product`, `woocommerce_new_product`, `woocommerce_product_set_stock`) | `inc/Performance/VersionedCache.php:40-42` |
| Custom WooCommerce Templates (`/woocommerce/*.php`, `single-product.php`, `archive-product.php`) | **NOT Implemented** (no `/woocommerce/` directory exists yet) | Verified via `list_dir` |
| WooCommerce Frontend CSS (`.tm-woo-main`, `.woocommerce`, gallery, tabs, variations, cart/notices) | **NOT Implemented** (0 WooCommerce CSS rules in `assets/css/top-machine.css`) | Verified in `assets/css/top-machine.css` |
| Custom Product Meta / Technical Specifications Data Model | **NOT Implemented** (no custom product tabs/meta boxes registered yet) | Verified across `/inc/` |

### 5.2 How WooCommerce Currently Renders a Single Product Page

Because no `/woocommerce/single-product.php` or `/woocommerce/content-single-product.php` override exists in the theme:
1. WooCommerce loads its plugin default `templates/single-product.php` and `templates/content-single-product.php`.
2. `CatalogService::openShopWrapper()` wraps output inside `<main id="tm-main" class="tm-main tm-woo-main" role="main"><div class="tm-container">`.
3. WooCommerce default stylesheets (`woocommerce-layout.css`, `woocommerce-general.css`, `woocommerce-smallscreen.css`) remain enqueued (not dequeued by the theme) and govern the layout inside `.tm-container`, without Top Machine's typography, button styling, B2B inquiry flow, or `.tm-woo-main` spacing.

### 5.3 Product Data Normalization Pattern (`CatalogService::presentProduct()`)

Established DTO conventions in `inc/WooCommerce/CatalogService.php:295-338`:
- **Price Verification Logic:**
  - Variable product (`$product->is_type('variable') && $product instanceof \WC_Product_Variable`): checks `(float) $product->get_variation_price('min', true) > 0`.
  - Simple/other product: checks `$product->get_price() !== '' && (float) $product->get_price() > 0`.
  - If no verified positive price exists → sets `has_price => false`, `price_html => ''`, and frontend displays `قیمت: تماس بگیرید / استعلام قیمت`.
- **Visibility Rule:** Queries `'status' => 'publish'` and filters strictly via `$product->is_visible()` (avoids the broken `'visibility' => 'catalog'` argument on `wc_get_products()`).
- **Excerpt Fallback:** Uses `$product->get_short_description()`, falling back to `wp_trim_words(wp_strip_all_tags((string) $product->get_description()), 18)`.
- **Category Label:** First term from `wp_get_post_terms($productId, 'product_cat', ['fields' => 'names'])`, fallback `'ماشین‌آلات بسته‌بندی'`.

---

## 6. Product Templates, Hooks, Classes and Functions

### 6.1 Active PHP Classes & Namespaces

| Namespace & Class | File | Key Public Methods |
|---|---|---|
| `TopMachine\WooCommerce\CatalogService` | `inc/WooCommerce/CatalogService.php` | `register()`, `isWooCommerceActive()`, `openShopWrapper()`, `closeShopWrapper()`, `getCategoryCards(?int $frontPageId = null)`, `getFeaturedProducts(?int $frontPageId = null)` |
| `TopMachine\Integrations\InquiryHandler` | `inc/Integrations/InquiryHandler.php` | `register()`, `registerPostType()`, `handleAjaxSubmit()`, `adminColumns()`, `renderAdminColumn()` · Constant: `CPT = 'tm_inquiry'` |
| `TopMachine\Setup\ThemeSetup` | `inc/Setup/ThemeSetup.php` | `register()`, `setup()`, `declareWooCommerceFeatures()`, `filterBodyClasses()` |
| `TopMachine\Setup\Assets` | `inc/Setup/Assets.php` | `register()`, `addResourceHints()`, `enqueueFrontend()`, `cleanupEmojiAssets()` · Constant: `FONTS_URL` |
| `TopMachine\Homepage\HomepageRepository` | `inc/Homepage/HomepageRepository.php` | `register()`, `registerMeta()`, `getSectionRegistry()`, `getFrontPageId()`, `isFrontPagePost()`, `getSectionsConfig()`, `getHeroData()`, `getAdvantagesData()`, `getCategoriesData()`, `getProductsData()`, `getEngineeringData()`, `getProcessData()`, `getAboutData()`, `getDefaultAboutValues()`, `getClientsData()`, `getArticlesData()`, `getFinalCtaData()`, `sanitizeMetaByKey()` + per-section sanitizers |
| `TopMachine\Homepage\HomepageMigrator` | `inc/Homepage/HomepageMigrator.php` | `register()`, `maybeRunAdminMigration()`, `onFrontPageChanged()`, `migrateFrontPage(int $frontPageId)` · Constant: `MIGRATION_FLAG = '_tm_home_migrated_v1'` |
| `TopMachine\Admin\HomepageMetaBox` | `inc/Admin/HomepageMetaBox.php` | `register()`, `enqueueAdminAssets()`, `addMetaBox()`, `renderMetaBox()`, `saveMetaBox()` |
| `TopMachine\Admin\SettingsPage` | `inc/Admin/SettingsPage.php` | `register()`, `registerMenu()`, `enqueueAdminAssets()`, `renderPage()`, `handleSave()` |
| `TopMachine\Navigation\PrimaryMenuWalker` | `inc/Navigation/PrimaryMenuWalker.php` | Extends `\Walker_Nav_Menu` (desktop nav with ARIA dropdowns) |
| `TopMachine\Navigation\MobileMenuWalker` | `inc/Navigation/PrimaryMenuWalker.php` | Extends `\Walker_Nav_Menu` (mobile drawer with accordion buttons) |
| `TopMachine\Performance\VersionedCache` | `inc/Performance/VersionedCache.php` | `register()`, `maybeBumpOnPostMeta()`, `remember(string $key, int $ttl, callable $callback)`, `bump()` |
| `TopMachine\Security\SecurityGuard` | `inc/Security/SecurityGuard.php` | `verifyAjaxNonce()`, `verifyAdminCapability()`, `enforceRateLimit()`, `sanitizeDestinationUrl()`, `sanitizePhone()`, `sanitizeIntArray()` |
| `TopMachine\SEO\SeoManager` | `inc/SEO/SeoManager.php` | `register()`, `hasDedicatedSeoPlugin()`, `outputHeadMeta()` |

### 6.2 Global Helper Functions (`inc/Helpers/TemplateHelpers.php` & `PrimaryMenuWalker.php`)

- `tm_default_options(): array` — Canonical default values for `tm_theme_options`.
- `tm_get_options(): array` — Static-cached merged `tm_theme_options`.
- `tm_option(string $key, mixed $fallback = null): mixed` — Safe option accessor.
- `tm_get_products_url(): string` — Resolves configured `nav_products_url` → `wc_get_page_permalink('shop')` → `#tm-featured-products`.
- `tm_get_blog_url(): string` — Resolves `nav_blog_url` → `page_for_posts` permalink → `#tm-articles`.
- `tm_build_tel_uri(string $phone): string` — Normalizes Persian/Arabic numerals into `tel:...` (fallback `#tm-cta`).
- `tm_resolve_image(int $attachmentId, string $size, string $fallbackFilename, string $fallbackAlt): array` — Returns `['url', 'alt', 'is_illustrative']`.
- `tm_render_image(int $attachmentId, string $size, string $fallbackFilename, string $fallbackAlt, array $attrs = []): array` — Returns `['html', 'url', 'alt', 'is_illustrative']` using `wp_get_attachment_image()`.
- `tm_get_icon_choices(): array` — Dashboard Persian icon labels.
- `tm_format_persian_step_number(int $index): string` — Returns `۰۱`, `۰۲`, etc.
- `tm_icon(string $name, int $size = 20): string` — Inline SVG line icon renderer.
- `\TopMachine\Navigation\tm_get_default_nav_items(): array` — Fallback menu tree synced to product categories.

### 6.3 Registered WordPress & WooCommerce Hooks

| Hook | Type | Priority | Handler |
|---|---|---|---|
| `after_setup_theme` | action | 10 | `ThemeSetup::setup` |
| `before_woocommerce_init` | action | 10 | `ThemeSetup::declareWooCommerceFeatures` |
| `body_class` | filter | 10 | `ThemeSetup::filterBodyClasses` |
| `wp_resource_hints` | filter | 10 | `Assets::addResourceHints` |
| `wp_enqueue_scripts` | action | 20 | `Assets::enqueueFrontend` |
| `init` | action | 10 | `Assets::cleanupEmojiAssets`, `HomepageRepository::registerMeta`, `InquiryHandler::registerPostType` |
| `woocommerce_before_main_content` | action | 10 | Removes `woocommerce_output_content_wrapper`; adds `CatalogService::openShopWrapper` |
| `woocommerce_after_main_content` | action | 10 | Removes `woocommerce_output_content_wrapper_end`; adds `CatalogService::closeShopWrapper` |
| `wp_ajax_tm_submit_inquiry` / `wp_ajax_nopriv_tm_submit_inquiry` | action | 10 | `InquiryHandler::handleAjaxSubmit` |
| `manage_tm_inquiry_posts_columns` / `manage_tm_inquiry_posts_custom_column` | filter/action | 10 | `InquiryHandler::adminColumns` / `renderAdminColumn` |
| `wp_head` | action | 5 | `SeoManager::outputHeadMeta` |
| `admin_init` | action | 10 | `HomepageMigrator::maybeRunAdminMigration` |
| `update_option_page_on_front` | action | 20 | `HomepageMigrator::onFrontPageChanged` |
| `add_meta_boxes_page` / `save_post_page` / `admin_enqueue_scripts` | action | 10 | `HomepageMetaBox::addMetaBox` / `saveMetaBox` / `enqueueAdminAssets` |
| `admin_menu` / `admin_post_tm_save_settings` / `admin_enqueue_scripts` | action | 10 | `SettingsPage::registerMenu` / `handleSave` / `enqueueAdminAssets` |
| `save_post`, `deleted_post`, `trashed_post`, `created_term`, `edited_term`, `delete_term`, `update_option_tm_theme_options`, `update_option_page_on_front`, `update_option_show_on_front`, `added_post_meta`, `updated_post_meta`, `deleted_post_meta`, `woocommerce_update_product`, `woocommerce_new_product`, `woocommerce_product_set_stock` | action | 10 | `VersionedCache::bump` / `maybeBumpOnPostMeta` |

---

## 7. Relevant File Paths and Their Responsibilities

### Root Templates & Metadata
- `style.css` — WordPress theme header metadata only (zero CSS rules).
- `functions.php` — Constants (`TM_VERSION`, `TM_DIR`, `TM_URI`), deterministic module loader, service registration.
- `header.php` — HTML document head, two-level sticky header (topbar + navbar), desktop nav (`primary` or fallback), RTL mobile drawer (`#tm-mobile-drawer` with `MobileMenuWalker`).
- `footer.php` — 4-column deep navy footer (`footer_quick` & `footer_products` menus, global contact/socials) + global `#tm-inquiry-modal`.
- `front-page.php` — Loops through `HomepageRepository::getSectionsConfig()` and renders visible homepage sections inside `<main id="tm-main">`.
- `index.php` — Smart router: delegates to `front-page.php` when no static front page is assigned; renders paginated `.tm-articles-grid` blog archive when `page_for_posts` is active; fallback single view otherwise.
- `single.php` — Minimal narrow single post template (`.tm-container--narrow`, `.tm-fallback-article`).
- `page.php` — Minimal narrow standard page template.
- `archive.php` — Standard taxonomy/date archive grid template.
- `search.php` — Search results grid template.
- `404.php` — Not-found view with home and direct call CTAs.
- `README.md` — Theme overview & installation notes.
- `screenshot.jpg` — Theme preview image (`1200×896`).

### Homepage Template Parts (`/template-parts/home/`)
- `hero.php` — Native page title (H1), excerpt, featured image + kicker, dual CTAs, repeatable trust strip.
- `advantages.php` — Repeatable 4-column engineering pillars with icons.
- `categories.php` (`#tm-categories`) — Asymmetric Bento category showcase backed by `CatalogService::getCategoryCards()`.
- `featured-products.php` (`#tm-featured-products`) — WooCommerce product grid or clearly labeled `محصول نمونه` fallback backed by `CatalogService::getFeaturedProducts()`.
- `engineering.php` (`#tm-engineering`) — Deep navy 2-column engineering showcase with checklist & CTA.
- `process.php` (`#tm-process`) — Cooperation process steps with auto Persian numbering (`۰۱`–`۰۴`).
- `about.php` (`#tm-about`) — Company history paragraphs, repeatable brand values, workshop visual, CTA.
- `clients.php` (`#tm-clients`) — Verified partner logos only; auto-hides when empty.
- `articles.php` (`#tm-articles`) — Dynamic `WP_Query` posts (count, sort, category) or editorial suggested-topics fallback.
- `final-cta.php` (`#tm-cta`) — Orange-topped navy conversion banner with phone, consultation modal, products link, WhatsApp, and direct contact box.

### Core Modules (`/inc/`)
- `inc/Setup/ThemeSetup.php` — Supports, image sizes, nav menus, WooCommerce & HPOS declarations, body classes.
- `inc/Setup/Assets.php` — Fonts (local override or Google Fonts), CSS/JS enqueues, `TopMachineConfig` localization, emoji cleanup.
- `inc/Helpers/TemplateHelpers.php` — Defaults, option readers, URL/tel builders, responsive image renderer, icon library.
- `inc/Security/SecurityGuard.php` — AJAX nonce verification, admin capability check, salted-IP rate limiter, URL/phone/int-array sanitizers.
- `inc/Performance/VersionedCache.php` — Object Cache + Transient wrapper with O(1) version invalidation.
- `inc/Navigation/PrimaryMenuWalker.php` — `PrimaryMenuWalker`, `MobileMenuWalker`, `tm_get_default_nav_items()`.
- `inc/WooCommerce/CatalogService.php` — WooCommerce detection, shop wrappers, category & featured product query/DTO presentation.
- `inc/Integrations/InquiryHandler.php` — Private `tm_inquiry` CPT, AJAX handler, admin table columns, non-blocking `wp_mail`.
- `inc/Homepage/HomepageRepository.php` — Meta registration, getters, and sanitizers for all 11 homepage meta keys.
- `inc/Homepage/HomepageMigrator.php` — Safe one-time idempotent migrator from legacy `tm_theme_options` to front-page meta.
- `inc/Admin/HomepageMetaBox.php` — 11-tab Persian RTL meta box attached strictly to `page_on_front`.
- `inc/Admin/SettingsPage.php` — Global Theme Settings page + Quick Shortcuts Hub.
- `inc/SEO/SeoManager.php` — Non-conflicting front-page meta tags, OpenGraph, and `Organization` JSON-LD.

### Static Assets (`/assets/`)
- `assets/css/top-machine.css` — Complete frontend design system stylesheet.
- `assets/css/admin-homepage.css` — WP-Admin RTL stylesheet for `HomepageMetaBox` and `SettingsPage`.
- `assets/js/top-machine.js` — Deferred vanilla JS for header, dropdowns, mobile drawer, and inquiry modal AJAX.
- `assets/js/admin-media.js` — Vanilla JS for admin tabs, `wp.media` pickers, repeaters, and product picker filter.
- `assets/images/*.jpg` — 6 bundled industrial fallback photographs.

---

## 8. Responsive Design Behavior

| Viewport | Layout Behavior (`assets/css/top-machine.css`) |
|---|---|
| **Desktop (`> 1180px`, tested design target `1440px`)** | Full 2-level sticky header (`40px + 74px`), 1240px container (`1rem` min side gutters), 2-col hero & splits, 4-col products/advantages/process, 6-col dense bento (`span 3` wide / `span 2` normal), 3-col articles, 2-col CTA banner, 4-col footer. |
| **Small Desktop (`<= 1180px`)** | `.tm-products-grid` steps down `4 → 3` cols; `.tm-nav__list` gap narrows `24px → 16px`. |
| **Tablet (`<= 1023px`)** | Desktop `.tm-nav` and `.tm-navbar__cta` hide; `.tm-menu-toggle` (`44×44px`) appears; navbar `64px`; topbar location hides (`.tm-hide-tablet`); hero & `.tm-split` stack to 1 col; trust strip, advantages, process, bento, products, articles, and footer become 2-col; horizontal process connector hides; odd last bento card spans 2 cols; CTA banner stacks to 1 col. |
| **Mobile (`<= 767px`)** | `.tm-topbar` hides (`60px` total sticky header); container side gutter narrows to `0.75rem`; anchor `scroll-margin-top` reduces `120px → 72px`; all grids stack to 1 col; hero/CTA/modal buttons become `width: 100%`; `.tm-process-steps` turns into a vertical timeline with inline-start border and orange node dots; trust strip items separate with bottom hairline borders. |
| **Compact Mobile (`<= 360px`)** | `.tm-product-card__actions` stacks `2 → 1` col; `.tm-brand__en` hides to prevent header wrap. |
| **WP-Admin (`<= 782px`)** | `.tm-hp-grid` in `admin-homepage.css` collapses from 2 columns to 1 column. |

---

## 9. SEO, Accessibility and Performance Considerations

### 9.1 SEO (`inc/SEO/SeoManager.php`)
- **Non-Conflicting Yield:** `SeoManager::hasDedicatedSeoPlugin()` automatically disables theme meta/OG/JSON-LD output if **Yoast SEO** (`WPSEO_VERSION`), **Rank Math** (`class_exists('RankMath')`), **SEOPress** (`SEOPRESS_VERSION`), or **AIOSEO** (`AIOSEO_VERSION`) is active.
- **Current Scope:** Outputs `<meta name="description">`, `og:site_name`, `og:title`, `og:type="website"`, `og:description` globally (when no SEO plugin is active), plus `<link rel="canonical">`, `og:url`, `og:image`, and factual `Organization` JSON-LD **only on `is_front_page()`**.
- **Single Product Page Implication:** WooCommerce natively outputs `Product` Schema.org JSON-LD via `WC_Structured_Data`. Any single-product SEO enhancements must avoid duplicating WooCommerce's `Product` JSON-LD or colliding with Yoast/Rank Math.

### 9.2 Accessibility
- Skip link `.tm-skip-link` jumps directly to `#tm-main`.
- Global `:focus-visible` indicator: `2px solid var(--tm-orange); outline-offset: 2px;`.
- Touch targets meet `>= 44×44px` on primary buttons, `.tm-icon-btn`, `.tm-menu-toggle`, and `.tm-drawer__expand` (`40px` on compact `.tm-btn--sm`).
- Landmarks & ARIA: `<main role="main">`, `<footer role="contentinfo">`, labeled `<nav>` regions, `aria-haspopup`/`aria-expanded` on dropdowns, `role="menu"`/`role="none"`/`role="menuitem"` in `PrimaryMenuWalker`, `role="dialog" aria-modal="true"` on mobile drawer & inquiry modal, `role="status" aria-live="polite"` on inquiry form feedback.
- `prefers-reduced-motion: reduce` respected globally.
- **Verified minor gap to note:** Modal and mobile drawer do not yet implement a full `Tab`/`Shift+Tab` focus trap (only initial focus on open, `Escape` close, and focus restoration on close).

### 9.3 Performance
- Zero jQuery on frontend; `top-machine.js` uses WordPress 6.3+ `'strategy' => 'defer'` and `'in_footer' => true`.
- WordPress core emoji script & styles removed (`Assets::cleanupEmojiAssets()`).
- Hero image uses `loading="eager"` and `fetchpriority="high"`; below-the-fold images use `loading="lazy"` and `decoding="async"`.
- Responsive `srcset`/`sizes` output via `wp_get_attachment_image()` inside `tm_render_image()`.
- `VersionedCache` caches WooCommerce category terms (600s) and featured products (300s) with automatic version bumping on content/product updates.
- **Verified asset note:** Bundled fallback JPEGs in `assets/images/` are 650 KB–971 KB each (`1200×896`–`1376×768`); real production product imagery uploaded via Media Library should be compressed WebP/JPEG so WordPress generates properly sized crops (`tm-card`, `single_image_width: 920`).

---

## 10. Technical Constraints, Risks and Compatibility Requirements

1. **Strict Zero-Bloat / Zero-Builder Constraint:** All future templates (including the Single Product Page) must be written purely in PHP 8.1+ (`strict_types=1`), semantic HTML5, CSS3 extending `assets/css/top-machine.css` (or a conditionally enqueued WooCommerce stylesheet on `is_woocommerce()`), and vanilla JS. No React, TypeScript, Tailwind, Elementor, or jQuery dependencies (note: WooCommerce's own optional gallery zoom/slider/variation scripts do load jQuery when active—custom theme JS must not depend on it).
2. **Optional WooCommerce Safety:** Every WooCommerce call must be guarded with `CatalogService::isWooCommerceActive()` / `function_exists()` so deactivating WooCommerce never causes fatal errors.
3. **HPOS Compatibility:** Never query `wp_posts` directly for WooCommerce orders or assume legacy order storage; keep `FeaturesUtil::declare_compatibility('custom_order_tables', ...)` intact.
4. **Data Authenticity Constraint:** Never invent technical specifications, prices, warranty terms, delivery lead times, or stock counts in templates. If a product has no price, show `قیمت: تماس بگیرید / استعلام قیمت` and route to `#tm-inquiry-modal`.
5. **Verified Existing Minor Technical Risks / Gaps:**
   - **No `.tm-woo-main` or WooCommerce CSS yet:** WooCommerce pages currently render inside `<main class="tm-main tm-woo-main"><div class="tm-container">` with zero top/bottom spacing and unstyled WooCommerce default elements (breadcrumbs, gallery, tabs, variations, notices, related products).
   - **Pagination CSS selector mismatch on archive templates:** `assets/css/top-machine.css` styles `.tm-pagination .nav-links` / `.page-numbers`, while `index.php`, `archive.php`, and `search.php` call `the_posts_pagination()` without passing `'class' => 'tm-pagination'` (WordPress outputs `.navigation.pagination`). Keep this in mind when building product archive/pagination styling.
   - **Missing `/languages/` directory:** `load_theme_textdomain('top-machine', TM_DIR . '/languages')` is registered, though no `.pot`/`.mo` files exist yet (all user-facing copy is natively written in Persian).
   - **No `wc_get_products` variation-specific inquiry context yet:** `InquiryHandler` currently stores `_tm_inquiry_type`, `_tm_inquiry_name`, `_tm_inquiry_phone`, `_tm_inquiry_company`, `_tm_inquiry_subject`. Passing product name + SKU or selected variation into `data-tm-inquiry-subject` works immediately with zero backend schema changes.
   - **Static-only verification in this environment:** No `php` binary or WordPress runtime exists in this workspace; all PHP/WooCommerce runtime behavior must be verified in a real local WordPress + WooCommerce environment.

---

## 11. Recommendations for the Single Product Page

### 11.1 Architectural Strategy (Native WooCommerce First)

- **Prefer WooCommerce Hook Composition + Minimal Template Overrides** over rewriting WooCommerce internals:
  - Keep standard WooCommerce template hooks (`woocommerce_before_single_product`, `woocommerce_before_single_product_summary`, `woocommerce_single_product_summary`, `woocommerce_after_single_product_summary`, `woocommerce_after_single_product`) intact so plugins (SEO, variations, catalogs, PDF brochures) remain 100% compatible.
  - Create `/woocommerce/single-product.php` and `/woocommerce/content-single-product.php` **only** where clean semantic grid structure is needed, or orchestrate layout via a dedicated `inc/WooCommerce/SingleProductService.php` service class registered in `functions.php`.
  - Conditionally enqueue a dedicated `assets/css/woocommerce.css` (dependent on `['tm-design-system']`) **only** when `function_exists('is_woocommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page())` so homepage/blog CSS payload stays lean.

### 11.2 Reuse vs. Extend vs. Avoid Matrix

| Component / Pattern | Action | How to Use on Single Product Page |
|---|---|---|
| `#tm-inquiry-modal` + `InquiryHandler` (`tm_submit_inquiry`) | **REUSE AS-IS** | Trigger via `data-tm-open-inquiry="price_inquiry"` and `data-tm-inquiry-subject="<?php echo esc_attr($product->get_name()); ?>"` (plus SKU if present). Zero duplicate forms needed. |
| Design Tokens (`:root` in `top-machine.css`) | **REUSE AS-IS** | Use `--tm-navy`, `--tm-orange`, `--tm-bg`, `--tm-surface`, `--tm-border`, `--tm-radius-sm/md/lg`, `--tm-shadow-sm`, `--tm-font-fa`, `--tm-font-en`, `.tm-latin-num`. |
| Buttons (`.tm-btn`, `--primary`, `--outline-navy`, `--ghost`, `--lg`) | **REUSE AS-IS** | Primary CTA: «استعلام قیمت و مشاوره فنی» (`.tm-btn--primary tm-btn--lg`). Secondary: direct call `tel:` (`.tm-btn--outline-navy`) and WhatsApp (if configured). |
| Product Card (`.tm-product-card`, `.tm-products-grid`) | **REUSE AS-IS** | Reuse exact card markup and `CatalogService` presentation pattern for Related Products / Upsells so catalog UI stays 100% uniform. |
| `CatalogService::openShopWrapper()` / `closeShopWrapper()` | **EXTEND** | Add vertical padding and breadcrumb zone styling to `.tm-woo-main`; preserve `#tm-main` and `.tm-container`. |
| `CatalogService::presentProduct()` price-verification logic | **EXTEND** | Extract a reusable helper (e.g., `CatalogService::hasVerifiedPrice(\WC_Product $product): bool`) so single product summary displays verified price (or standard WooCommerce Add-to-Cart if priced & purchasable) vs. «قیمت: تماس بگیرید / استعلام قیمت» when unpriced. |
| `tm_icon()` SVG library | **EXTEND** | Reuse `phone`, `whatsapp`, `check`, `shield`, `gear`, `consult`, `delivery`, `arrow-left`, `chevron-down`; add minimal technical icons (e.g., `file-text` for catalog PDF, `ruler`/`layers` for dimensions/specs) if needed—same `stroke-width="1.75"` style. |
| `ThemeSetup` gallery supports (`zoom`, `lightbox`, `slider`) | **REUSE + STYLE** | Already declared in `ThemeSetup.php`; style `.woocommerce-product-gallery` inside a crisp `.tm-hero__frame`-style bordered industrial frame (`--tm-radius-lg`, `#F2F4F7` neutral backdrop, RTL thumbnail strip). |
| Native WooCommerce Product Attributes (`wc_display_product_attributes`) | **REUSE + STYLE** | Use native WooCommerce Attributes (e.g., ظرفیت تولید، ابعاد دستگاه، برق مصرفی، جنس بدنه) rendered as a clean RTL industrial technical specification table instead of inventing a proprietary spec table unless structured repeater meta is explicitly requested. |
| Native WooCommerce Tabs (`woocommerce_product_tabs`) | **EXTEND** | Style tabs using Top Machine's crisp hairline + navy/orange active bar (consistent with `.tm-nav__link::after`); consider clean Persian labels: «معرفی فنی»، «مشخصات فنی»، «کاربردها و نکات سفارش» (only if data exists). |
| Custom Database Tables / Page Builders / Heavy JS Sliders | **AVOID** | Never add Swiper/Slick/Owl, React, Tailwind, ACF dependency, or custom SQL tables. |
| Fake Specifications, Fake Reviews, Fake Ratings, Fake Stock | **AVOID** | Disable or cleanly hide empty/unverified review stars unless real customer reviews exist; never hardcode machine specs that aren't stored on the `WC_Product`. |

### 11.3 Recommended Single Product Layout Blueprint (Aligned with Top Machine Design System)

1. **Breadcrumb Strip** (subtle `#F7F8FA` / hairline border, RTL separators, links to Home → Products/Shop → Category → Current Product).
2. **Above-the-Fold 2-Column Industrial Product Showcase (`.tm-split` / `1.05fr` gallery × `0.95fr` summary):**
   - **Right Column (RTL start) — Media Gallery:** Native WooCommerce gallery (`single_image_width: 920`) inside a bordered white frame (`--tm-radius-lg`, `#F2F4F7` studio backdrop) with crisp thumbnail row.
   - **Left Column (RTL end) — Technical Summary & B2B Conversion Box:**
     - Category kicker (`.tm-kicker`) + SKU (`dir="ltr" .tm-latin-num`, only if set).
     - Product Title `<h1>` (same typographic authority as `.tm-section-title`, `#142B3B`, weight `800`).
     - Short technical summary (`$product->get_short_description()`).
     - Key highlights / top 3–4 native product attributes preview (optional, only from real product attributes).
     - **Pricing & Action Panel** (light surface card with `--tm-border`):
       - If verified price exists & purchasable: styled native WooCommerce price + variation selector / add-to-cart **plus** secondary «استعلام قیمت / مشاوره تخصصی» button.
       - If no price (typical for custom industrial machinery): clean «قیمت: تماس بگیرید / استعلام قیمت» notice + primary `.tm-btn--primary tm-btn--lg` triggering `#tm-inquiry-modal` (`price_inquiry`, subject pre-filled with product name) + direct call (`tel:` from global `contact_phone`) + WhatsApp button (only if `whatsapp_url` is set).
     - Compact industrial trust strip (2–3 concise items referencing verified global/brand principles: ساخت صنعتی، مشاوره فنی پیش از خرید، پشتیبانی تخصصی).
3. **Structured Technical Information Band (Full-Width Tabs or Stacked Clean Sections on `#FFFFFF` / `#F7F8FA`):**
   - Full Description (`the_content()` inside `.tm-prose`).
   - Technical Specifications Table (styled native WooCommerce Attributes table with alternating `#F7F8FA` rows, `dir="ltr"` / `.tm-latin-num` where numeric units appear).
   - Optional Product Meta Extension (if needed in Phase 2): optional downloadable PDF catalog attachment ID (Media Library) and/or industrial applications list stored as sanitized `_tm_product_*` post meta on `product` CPT.
4. **Engineering Consultation Banner (Compact reuse of `.tm-cta-banner` pattern):**
   - Contextual CTA: «نیاز به سفارشی‌سازی این دستگاه برای خط تولید خود دارید؟» → triggers `#tm-inquiry-modal` pre-filled with the current product name.
5. **Related Industrial Machines (`.tm-section--products` + `.tm-products-grid`):**
   - Native `wc_get_related_products()` rendered using the **exact same `.tm-product-card` component** as the homepage.

---

## 12. Confirmed Facts vs. Assumptions vs. Recommendations

### 12.1 Confirmed Facts (Verified Directly in Source Code)
- All 46 workspace files were inspected directly; zero Node.js, React, TypeScript, Tailwind, or page-builder files exist.
- Theme version is `1.0.0`, requires WordPress `6.4+` and PHP `8.1+`, text domain `top-machine`.
- Every HEX/RGBA token, font family, clamp formula, grid definition, breakpoint (`1180px`, `1023px`, `767px`, `360px`), image crop size, and icon SVG listed in Sections 3, 6, and 8 was read directly from `assets/css/top-machine.css`, `assets/css/admin-homepage.css`, `inc/Setup/ThemeSetup.php`, `inc/Setup/Assets.php`, and `inc/Helpers/TemplateHelpers.php`.
- WooCommerce theme support (`woocommerce`, `wc-product-gallery-zoom/lightbox/slider`, HPOS `custom_order_tables`) and wrapper hooks (`openShopWrapper`/`closeShopWrapper`) are implemented, while **zero `/woocommerce/` template overrides and zero WooCommerce CSS rules currently exist**.
- `#tm-inquiry-modal` and `InquiryHandler` (`tm_inquiry` CPT, `tm_submit_inquiry` AJAX, nonce, honeypot, rate limit) are already active site-wide via `footer.php` and `assets/js/top-machine.js`.
- `SeoManager` yields to Yoast, Rank Math, SEOPress, and AIOSEO, and currently outputs `canonical`, `og:image`, and `Organization` JSON-LD only on `is_front_page()`.
- `VersionedCache` already invalidates on `woocommerce_update_product`, `woocommerce_new_product`, and `woocommerce_product_set_stock`.

### 12.2 Unverified Details & Assumptions (Require Live WordPress / WooCommerce Verification)
- **Live PHP 8.1+ & WordPress/WooCommerce runtime behavior:** Cannot be executed in this container (`php` CLI and WordPress runtime are not installed here).
- **Actual WooCommerce product catalog structure on production:** Whether production products are predominantly `simple` (unpriced / inquiry-only), `simple` (priced), or `variable` (e.g., by capacity/motor count/conveyor width), and which WooCommerce Attributes (`pa_*` vs. custom product attributes) the client uses, cannot be verified from theme files alone.
- **Installed third-party plugins on production:** Whether Yoast/Rank Math, Persian date plugins (e.g., WP-Parsidate), Persian WooCommerce plugins, or caching plugins are active on the target server is unknown.
- **Self-hosted Vazirmatn fonts:** `/assets/fonts/vazirmatn.css` is supported by `Assets.php`, but is not bundled in the repository; whether the production server has reliable access to Google Fonts CDN or requires local font bundling should be confirmed before launch.
- **Cart / Checkout Mode:** Whether Top Machine intends to allow online checkout for priced accessories/machines or operate strictly in B2B inquiry/catalog mode on single product pages should be confirmed with stakeholders before coding the summary CTA area.

### 12.3 Recommendations (Planned — Not Yet Implemented)
- Section 11 outlines the recommended Single Product Page architecture (conditional `assets/css/woocommerce.css`, `SingleProductService` or minimal `/woocommerce/` template overrides, native WooCommerce attributes spec table, reuse of `#tm-inquiry-modal` and `.tm-product-card`, optional Media Library PDF datasheet meta). None of Section 11 has been implemented yet.
- Fix the minor pagination class alignment (`'class' => 'tm-pagination'` or also styling `.navigation.pagination` in CSS) and optionally add a full keyboard focus trap inside `#tm-inquiry-modal` and `#tm-mobile-drawer` during the next frontend implementation phase.
