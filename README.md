# W COOL AIRCON — Website Repository

Complete premium website for **W COOL AIRCON ENGINEERING PTE. LTD.** (UEN 202655024M, Singapore):

1. **Custom-coded static multi-page website** → [`/docs/`](docs/) (GitHub Pages ready)
2. **Custom WordPress theme** → [`/wordpress-theme/wcool-aircon/`](wordpress-theme/wcool-aircon/)
3. **Installable theme ZIP** → [`/build/wcool-aircon-theme.zip`](build/wcool-aircon-theme.zip)
4. **Build tooling** → [`/tools/`](tools/) (CSV → HTML/PHP generators + QA)
5. **Documentation & QA** → this file + [`QA_REPORT.md`](QA_REPORT.md)

Both versions share one design system — identical palette, Manrope/Inter typography, header, footer, section rhythm, buttons, forms and responsive behaviour.

---

## 1. Source of truth

| Input | Role |
|---|---|
| `tools/W_COOL_AIRCON_MASTER_PAGES.csv` | Page structure, copy, SEO, internal links, schema, CTAs, nav placement, priorities, statuses, per-page build instructions (56 records × 39 columns) |
| Master prompt (design spec) | Colors, typography scale, design philosophy, header/footer, forms, responsive rules, WordPress architecture, QA rules |
| `docs/assets/images/logo.png` | Original brand logo (used unmodified — trimmed to its alpha bounding box only) |

**Everything is generated from the CSV** — no page copy was invented. `PAGE_CONTENT_FULL` renders to body copy (`##` → `<h2>`, markdown links → `<a>`, tables/lists structured, `**FAQ**` sections → accessible accordions), `SEO_Title`/`Meta_Description`/`H1` drive head markup, `Schema` drives JSON-LD, nav columns drive header/footer placement.

### Rebuild commands

```bash
python3 tools/build_static.py     # CSV → docs/ (56 pages + 404 + sitemap + robots)
python3 tools/qa_check.py         # structural QA (headings, meta, JSON-LD, links, forms)
python3 tools/build_wp_theme.py   # CSV → theme data + assets + screenshot + ZIP
```

---

## 2. Repository structure

```text
/
├── docs/                          # ← static website (GitHub Pages)
│   ├── index.html                 #    homepage + 55 inner pages (folder URLs)
│   ├── 404.html                   #    GitHub Pages error document
│   ├── sitemap.xml · robots.txt
│   └── assets/
│       ├── css/main.css           #    full design system
│       ├── js/main.js             #    nav, dropdowns, reveal, forms
│       ├── js/config.js           #    FORM_ENDPOINT configuration
│       ├── fonts/                 #    self-hosted WOFF2 (Manrope + Inter)
│       └── images/                #    logo, favicon, photography, brand logos/
│
├── wordpress-theme/wcool-aircon/  # ← hand-coded WordPress theme
│   ├── style.css                  #    theme identity (design CSS enqueued separately)
│   ├── functions.php · header.php · footer.php
│   ├── front-page.php · page.php · index.php · home.php
│   ├── single.php · archive.php · search.php · 404.php
│   ├── page-templates/            #    16 page-specific templates
│   ├── template-parts/            #    shared page shell (hero/article/related/form/CTA)
│   ├── inc/                       #    setup, render, walker, enquiry, install, data
│   └── assets/                    #    identical copy of docs/assets
│
├── build/wcool-aircon-theme.zip   # ← installable theme package
├── tools/                         # generators + master CSV + QA
├── .github/workflows/deploy-pages.yml
├── README.md · QA_REPORT.md
```

---

### 2.1 Page furniture (every page)

- **Header** — sticky; desktop mega-menu with nav items optically centred against the Book Now / phone buttons; on ≤960 px the header swaps Book Now for a **Call Now** button (Book Now stays in the mobile menu).
- **CTA band above the footer** — “Ready when you are / Get your aircon sorted today” carries the **strict 4-field form** on every page (contact, booking and thank-you keep their own body form / text-only band).
- **Footer** — condensed: brand + 5 link columns (Services / Solutions / Areas / Resources / Company), multi-column lists, legal links in the base bar.
- **Homepage marquee** — slim running slider of the original brand logos.

---

## 3. Static website & GitHub Pages

### 3.0 Preview the static site (design review)

| Where | URL / how |
|---|---|
| **Live preview in this Arena session** | The preview panel at the top of this session serves `docs/` directly (port 8000) — click pages, resize, test forms/menus right away |
| **GitHub Pages (permanent)** | <https://asifiqbalgads.github.io/wcoolaircon.com/> — builds automatically from this branch's `/docs` folder on every push. First build after a push takes ~1–2 minutes |

> The repo root contains two tiny **preview shims** (`index.html`, `404.html`) that only redirect into `/docs/`. They exist so the site works with the repository's current Pages source setting (branch root `/`). If you later switch Pages to *branch → `/docs` folder*, they become inert and can be deleted.


The site uses **folder URLs** (`/aircon-servicing-singapore/index.html`) and **relative links**, so it works on any base path.

**Option A — deploy from `/docs` (simplest)**

1. Repo → *Settings → Pages → Build and deployment*
2. Source: **Deploy from a branch**
3. Branch: `main`, folder: **`/docs`** → Save

**Option B — GitHub Actions** (workflow included)

`.github/workflows/deploy-pages.yml` uploads `docs/` with `actions/upload-pages-artifact` and deploys with `actions/deploy-pages`. Enable *Settings → Pages → Source: GitHub Actions* once.

**Local preview**

```bash
python3 -m http.server 8000 --directory docs
# → http://localhost:8000/
```

---

## 4. WordPress theme

### 4.1 Install

1. *Appearance → Themes → Add New → Upload Theme* → choose `build/wcool-aircon-theme.zip` → **Activate**
2. Activation runs the **idempotent setup routine** automatically (also re-runs when the theme version changes). Re-run any time from *Settings → W COOL Setup* — running it twice never duplicates pages or menus.
3. Permalinks: setup sets `/%postname%/` if none is configured (required for the CSV's canonical URLs).

### 4.2 What the setup routine does

- Creates the **56 native WordPress pages** at the exact CSV slugs (skips existing ones)
- Writes page content from the build (only where the page has **not** been hand-edited — tracked with `_wcool_content_hash`)
- Assigns the correct **page template** per page type
- Builds the **Primary** and **Footer Legal** menus and assigns the menu locations
- Sets the **static front page** (homepage)
- Writes **Rank Math** meta: `_rank_math_title`, `_rank_math_description`, `_rank_math_focus_keyword` from the CSV SEO columns

### 4.3 Page → template mapping

| Template | # | Target URLs |
|---|---|---|
| `template-home.php` | 1 | `/` |
| `template-about.php` | 1 | `/about-us/` |
| `template-contact.php` | 1 | `/contact-us/` |
| `template-booking.php` | 1 | `/booking/` |
| `template-trust.php` | 2 | `/reviews/`, `/our-work/` |
| `template-promotions.php` | 1 | `/promotions/` |
| `template-services.php` | 1 | `/services/` |
| `template-service.php` | 14 | `/aircon-servicing-singapore/`, `/aircon-maintenance-singapore/`, `/aircon-chemical-wash-singapore/`, `/aircon-chemical-overhaul-singapore/`, `/aircon-repair-singapore/`, `/aircon-troubleshooting-singapore/`, `/aircon-installation-singapore/`, `/aircon-replacement-singapore/`, `/aircon-gas-top-up-singapore/`, `/aircon-gas-leak-repair-singapore/`, `/aircon-water-leakage-repair-singapore/`, `/aircon-piping-installation-singapore/`, `/aircon-parts-replacement-singapore/`, `/aircon-condenser-cleaning-singapore/` |
| `template-residential.php` | 3 | `/hdb-aircon-servicing/`, `/condo-aircon-servicing/`, `/landed-property-aircon-servicing/` |
| `template-commercial.php` | 6 | `/commercial-aircon-servicing-singapore/`, `/office-aircon-servicing/`, `/ducted-aircon-services-singapore/`, `/vrv-vrf-aircon-services-singapore/`, `/cassette-aircon-servicing-singapore/`, `/commercial-aircon-maintenance-contract/` |
| `template-brand.php` | 7 | `/daikin-aircon-servicing/`, `/mitsubishi-electric-aircon-servicing/`, `/mitsubishi-heavy-industries-aircon-servicing/`, `/panasonic-aircon-servicing/`, `/toshiba-aircon-servicing/`, `/midea-aircon-servicing/`, `/fujitsu-aircon-servicing/` |
| `template-pricing.php` | 2 | `/aircon-servicing-price/`, `/aircon-installation-cost-singapore/` |
| `template-blog-hub.php` | 1 | `/blog/` |
| `template-location.php` | 10 | Tampines, Bedok, Jurong, Woodlands, Yishun, Sengkang & Punggol, Hougang, Ang Mo Kio, Clementi, Toa Payoh & Novena |
| `template-sitemap.php` | 1 | `/sitemap/` |
| `template-utility.php` | 4 | `/privacy-policy/`, `/terms-conditions/`, `/404/`, `/thank-you/` |

`front-page.php` renders the static front page (identical body to `template-home.php`).

### 4.4 Native editing

- Every page is a **native WordPress page** — editable in the block editor, no Elementor/page builder, no mandatory custom blocks
- Menus are **native WP menus** (*Appearance → Menus*, location `Primary` + `Footer Legal`) rendered by custom walkers that output the same mega-menu/accordion markup as the static header
- Hand-written blog posts keep normal WordPress formatting (autop/texturize are only bypassed for build-generated pages)

### 4.5 Forms (strict four fields)

`Name · Phone Number · Service Type · Description` — nothing else, on every lead form.

- **WordPress**: `POST admin-post.php?action=wcool_enquiry` with nonce + honeypot + server-side sanitisation/validated phone; stored as a private **Enquiry** post (*wp-admin → Enquiries*) and emailed to `sales@wcoolaircon.com`; success redirects to `/thank-you/`, failures redirect back with a real error message. **No fake success states.**
- **Static**: no backend exists, so the form hands the enquiry to WhatsApp (`wa.me/6586278810` prefilled) — a real delivery path. To enable a real HTTP endpoint instead, set `FORM_ENDPOINT` in `docs/assets/js/config.js`.

---

## 5. Rank Math Pro compatibility

- Theme declares `title-tag`; it **never prints its own `<title>`/description/canonical/robots when Rank Math is active** (`wcool_rank_math_active()` guard in `inc/setup.php`)
- Setup writes `_rank_math_title`, `_rank_math_description`, `_rank_math_focus_keyword` per page from the CSV — edit any of them in Rank Math without touching the theme
- Schema strategy avoids duplicates:
  - **Always** (page-specific, Rank Math does not emit these): `Service`, `FAQPage`
  - **Only when Rank Math is inactive**: `Organization`, `WebSite`, `LocalBusiness`/`HVACBusiness`, `BreadcrumbList`
  - With Rank Math: enable *Titles & Meta → Local Business* and *Breadcrumbs* to cover those
- No fake ratings/review counts, no unsupported accreditation schema — ACRA registration facts only

---

## 6. Assets & configuration

| Asset | Notes |
|---|---|
| Logo | Original PNG, cropped to its alpha bounding box, scaled to 960 px wide (`logo.png`) + full-res (`logo-full.png`) for OG/schema. Shape, proportions and colours are untouched; on the dark footer the logo sits on a white chip instead of being recoloured |
| Favicon | Cropped from the logo's emblem (no new mark invented) |
| Fonts | Manrope 400–800 + Inter 400–700, **self-hosted WOFF2** (from Fontsource), preloaded, `font-display: swap` |
| Photography | 6 generated illustrative images (technician, diagnosis, chemical wash, installation, office, HDB living room) — **not presented as customer projects**; replace with real job photos when supplied (`docs/assets/images/`) |
| Icons | Inline SVG set (Lucide-style strokes), consistent 2 px weight — no emoji |
| Brand logos | `docs/assets/images/brands/` — 6 original transparent SVGs (Daikin official artwork, Mitsubishi/Toshiba/Panasonic/Fujitsu official marks in brand colours, Midea official symbol) rendered as a slim running marquee on the homepage |

**Configuration points**

- `docs/assets/js/config.js` → `FORM_ENDPOINT` (static form)
- Business NAP / phone / WhatsApp / email are constants in `tools/build_static.py` (`BIZ`) and `wordpress-theme/wcool-aircon/functions.php`
- Prices are GST(9%)-inclusive and client-approved (Dec 2026) — change them in the CSV, then rebuild

---

## 7. Quality gates

```bash
python3 tools/qa_check.py   # 57 files: 0 errors
```

Checks: exactly one `<h1>` per page, unique `<title>` + meta description + canonical, valid JSON-LD, image `alt` coverage (decorative `aria-hidden` images exempt), internal/asset link resolution, 4-field form rule (no banned fields), noindex rules for `/404/` + `/thank-you/`, sitemap coverage.

See [`QA_REPORT.md`](QA_REPORT.md) for the full report, status breakdown and pending client confirmations.

---

## 8. Known limitations

1. **22 blog articles are not in this repo** (separate workbook). The blog hub, categories, archive/single templates and related-post layouts are built; links to individual posts in the copy will 404 until those articles are imported. No articles were invented.
2. Static forms have no backend (WhatsApp handoff by default) — see §4.5.
3. `Client Confirmation Required` claims (brand capability, legal review) are documented in `QA_REPORT.md` and must be cleared before promotion.
4. Automated browser screenshots were not possible in the build environment — run the responsive checklist in `QA_REPORT.md` §5 before launch.
