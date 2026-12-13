# Final QA Report — W COOL AIRCON Website

**Build date:** 2026-12-13 · **Source:** `tools/W_COOL_AIRCON_MASTER_PAGES.csv` (56 records × 39 columns)
**Automated gate:** `python3 tools/qa_check.py` → **57 files checked · 0 errors · 0 warnings · 22 pending links** (exactly the 22 blog posts from the separate workbook — §7.1)

---

## 1. Page inventory

| Metric | Count |
|---|---|
| Page records in master CSV | **56** |
| Static pages built (`docs/`) | **56** + `404.html` (GitHub Pages error doc, duplicate of `/404/`) = 57 HTML files |
| WordPress pages created by setup routine | **56** (native pages, template-assigned) |
| Removed by page-set policy (never built) | 4 — WC-SVC-05 Steam Cleaning, WC-SVC-16 Fan Coil Cleaning, WC-RES-04 Residential Maintenance, WC-BLOG-15 How-Much blog (folded into surviving canonicals; redirects/links rewritten to survivors) |
| Hold pages (superseded, not built) | 4 — QA-01…QA-04 |
| Individual blog posts | 0 of 22 (separate workbook — **not invented**, see §7.2) |

### Status breakdown (CSV `Page_Status`)

| Status | Count | Treatment |
|---|---|---|
| Research Validated | **34** | Built and indexable as published copy |
| Client Confirmation Required | **14** | Built, but listed in §6 — clear before promoting those pages |
| Proposed | **8** | Built and wired (structure/navigation complete); mark live only after approval |

**Priority distribution (matches spec exactly):** P1 = 9 · P2 = 12 · P3 = 26 · P4 = 4 · P5 = 5
**Phases:** Phase 1 (15) · Phase 1b/2 (9) · Phase 3 commercial (17) · Phase 3 location (10) · Phase 4 (5)

### Page-level completion

- **Completed & QA-passed:** 56 / 56 (all headings, meta, schema, links, forms verified)
- **Pending content:** 0 (all `PAGE_CONTENT_FULL` rendered — verified ≥ 95 % token coverage of CSV copy on every page)
- **`[verify: …]` markers in publishable copy:** 0 (only the placeholder in the instruction column; nothing unverified ships)
- **Client Confirmation Required pages:** 14 → §6
- **Proposed pages:** 8 — `/booking/`, `/our-work/`, `/blog/`, `/privacy-policy/`, `/terms-conditions/`, `/sitemap/`, `/404/`, `/thank-you/`
- **Hold pages:** 4 (QA-01…04) — not built, per page-set policy

---

## 2. Static website testing (`tools/qa_check.py`)

| Check | Result |
|---|---|
| Exactly one `<h1>` per page | ✅ 57/57 |
| Unique `<title>` from `SEO_Title` | ✅ 57/57 |
| Meta description from `Meta_Description` | ✅ 57/57 |
| Canonical URL | ✅ 56/56 (404 excluded by design) |
| JSON-LD parses (Organization, WebSite, LocalBusiness/HVACBusiness, Service, FAQPage, BreadcrumbList, Blog) | ✅ all valid |
| Image `alt` attributes | ✅ none missing |
| Internal + asset links resolve | ✅ 0 broken · 0 warnings · 22 pending = the 22 blog posts (§7.1) |
| Forms contain exactly the 4 allowed fields (no email/company/address/budget/file) | ✅ contact + booking |
| `noindex` on `/404/` and `/thank-you/` | ✅ |
| `sitemap.xml` covers every indexable page | ✅ 54 URLs |
| `robots.txt` + sitemap reference | ✅ (disallows `/thank-you/`) |
| HTML well-formedness (tag balance, no stray/unclosed tags) | ✅ 57/57 |
| Editorial artifacts cleaned (duplicated phrases, internal “(confirmed)” markers) | ✅ 9 documented fixes in `build_static.py` (`COPY_FIXES`) |

**Functional review (manual read-through of rendered HTML):**

- Header: logo, Services mega-menu (15 links, 2 columns + guidance note), Solutions dropdown (9), Pricing dropdown (2), Blog, Areas We Serve (10, 2 columns), phone, WhatsApp, Book Now, hamburger + mobile accordion with CTA block ✅
- Footer: 6 columns + brand block + NAP (legal name, UEN 202655024M, registered office, phone, email) + ACRA-only note + GST note + legal links ✅
- FAQ sections render as accessible `<details>` accordions (4–7 per page) with `FAQPage` schema ✅
- Pricing tables render with sticky navy headers, zebra rows, horizontal scroll on mobile ✅
- Mid-article CTA on long pages, related-links block, closing CTA band ✅
- CTA href resolution: WhatsApp labels → `wa.me`, booking labels → `/booking/`, pricing labels → rate card, secondary CTAs → page's own first section anchor ✅
- Internal links rewritten to relative paths (works on GitHub Pages under any base path) ✅

---

## 3. WordPress theme testing

| Check | Result |
|---|---|
| All 37 PHP files parse (php-parser AST, PHP 7 mode) | ✅ |
| Generated data round-trip (56 records + 56 contents == static build output, escaping verified) | ✅ 0 diffs |
| Theme structure (style.css header, functions, header/footer, front-page, page, index, home, single, archive, search, 404) | ✅ |
| Page-specific templates (not one generic template) | ✅ 16 templates — mapping in `README.md` §4.3 |
| Idempotent setup (create-or-skip, content hash protects hand edits, menu count check, no duplicate pages on re-run) | ✅ logic reviewed |
| Rank Math: no duplicate title/meta/schema, `_rank_math_*` written from CSV | ✅ |
| Security: nonces, honeypot, sanitisation, escaping (`esc_html`/`esc_url`/`wp_json_encode`), no credentials in code, private CPT for enquiries | ✅ |
| Enquiry handling: real POST → stored + emailed → redirect `/thank-you/`; error paths return real messages | ✅ |
| Asset parity: theme `assets/` is a byte copy of `docs/assets` (CSS/JS/fonts/images) | ✅ |
| Installable ZIP: `build/wcool-aircon-theme.zip` → `wcool-aircon/` root folder, `style.css` present | ✅ 58 files, 3.2 MB |
| **Requires a real WordPress install** to run activation/loop/menu rendering end-to-end | ⚠️ not executable in this environment — see §7.3 |

**Static ↔ WordPress visual parity strategy:** identical `main.css`, identical `main.js`, identical logo/fonts/photography, hero/related/CTA/form markup generated from the same functions, page content is the *same rendered HTML* (absolute URLs instead of relative). Header/footer are PHP ports of the same markup. Any CSS change lands in `docs/assets/css/main.css` and is copied into the theme by `tools/build_wp_theme.py`.

---

## 4. SEO implementation

- ✅ Unique `SEO_Title`, `Meta_Description`, one `<h1>`, logical H2/H3 order per page (from CSV)
- ✅ Canonical URLs = `https://wcoolaircon.com{Target_URL}`
- ✅ Open Graph + Twitter cards on every page
- ✅ Structured data per CSV `Schema` column — **no fake ratings, reviews, awards or accreditation**
- ✅ `sitemap.xml` (priority by `Publish_Priority`, `lastmod` build date), `robots.txt`
- ✅ Internal linking: all CSV `Internal_Links_Map` / `CrossLink_Rules` anchors rendered; related-link blocks from cross-link rules
- ✅ Anti-cannibalisation: removed/merged pages not rebuilt; generic terms stay on `/aircon-servicing-singapore/`; location pages use geo-modified keywords only, unique local copy per area (no city-name swaps, no doorway pages)
- ✅ `/404/` and `/thank-you/` noindexed and excluded from the sitemap
- ⚠️ 22 internal links point at the 22 blog posts that arrive with the separate blog workbook (§7.1)

---

## 5. Responsive testing

Implemented mobile-first with fluid `clamp()` type and these breakpoints: **560 / 720 / 960 / 1080 px** plus 360/390/430/768/1024/1280/1440 design targets.

| Area | Implementation |
|---|---|
| Header | ≤960 px: desktop nav + phone hidden, hamburger opens full-height accordion nav with Book/WhatsApp/Call buttons |
| Hero | Single column ≤960 px, media reordered above text, badge becomes static ≤560 px |
| Typography | `clamp()` H1 36→60 px, H2 28→44 px — no heading overflow at 360 px |
| Tables | Wrapped in `.table-scroll` (keyboard-focusable, `role=region`) — horizontal scroll, no page overflow |
| Forms | 4 fields stack full-width ≤560 px, 44 px+ touch targets |
| Cards/grids | 4→2→1, 3→2→1, footer 6→3→2→1 columns |
| Buttons | Full-width row ≤560 px; floating WhatsApp button 52 px, respects safe area |
| Motion | `prefers-reduced-motion` disables reveal/transition animations |

⚠️ **Not browser-automated:** no browser binary was installable in the build sandbox. Before launch, manually spot-check 360 / 390 / 430 / 768 / 1024 / 1280 / 1440 px on the homepage, `/aircon-servicing-price/` (tables), `/contact-us/` (form), `/sitemap/` and one location page.

---

## 6. Pending client confirmations (must clear before promoting)

| Page(s) | Pending item |
|---|---|
| WC-BRD-01…07 (Daikin, Mitsubishi Electric, MHI, Panasonic, Toshiba, Midea, Fujitsu) | Brand servicing capability & model coverage |
| WC-COM-04 | VRV/VRF capability & technician competence (copy says “confirm at enquiry”) |
| WC-INFO-01 | Founding date, team size, certifications, awards — **all unverified, none displayed** |
| SUP-01, SUP-02 | Privacy Policy + Terms & Conditions — **legal review required** |
| WC-INFO-05 | Job photos to be supplied by client (placeholder photography in use) |
| WC-SVC-13, WC-SVC-14 | Piping / parts pages — no extra claims made; confirm scope wording |
| WC-INFO-04 | Google reviews via plugin — genuine reviews only, review counts not displayed |
| WC-PRC-01 / PRC-02 | Prices are client-approved (Dec 2026) per the CSV owner-verified block; re-confirm before any price edit |

**Compliance rules enforced everywhere:** ACRA registration only — no certification/licence logos, no fake awards, no fabricated statistics, no unsupported accreditation claims. Footer states “ACRA-registered company (registration only — no technical certifications claimed)”.

---

## 7. Remaining issues / known limitations

1. **22 blog-post links pending** (expected and precisely counted): every `/blog/<slug>/` referenced in the CSV copy matches the 22 articles in the separate blog workbook — e.g. `r32-vs-r410a-refrigerant`, `aircon-repair-vs-replacement`, `how-often-to-service-aircon`, `aircon-not-cold`, `aircon-leaking-water`, `aircon-blinking-light`, `how-to-choose-aircon-company`, `chemical-wash-vs-chemical-overhaul`, … The hub, categories, archive/single templates and related-post layouts are ready; importing the 22 articles clears all of them. No articles were fabricated. (`tools/qa_check.py` reports them under “Pending links”.)
2. **Blog content workbook not provided** → `/blog/` shows the category hub + “articles publishing from the separate workbook” notice (no invented posts).
3. **End-to-end WordPress runtime test outstanding** (activation, menu rendering, Rank Math output, form POST) — requires a WordPress install; code is syntax-validated and data round-trip verified. Recommended sequence: upload ZIP → activate → *Settings → W COOL Setup* → check `/`, `/aircon-servicing-price/`, `/contact-us/` → install/enable Rank Math Pro → verify its title/meta/schema output → submit the form once and confirm the Enquiry post + email arrive.
4. **Static form backend** — default behaviour hands the enquiry to WhatsApp (honest, no fake success). Set `FORM_ENDPOINT` in `docs/assets/js/config.js` for direct POST.
5. **Photography is illustrative** (AI-generated, clearly not customer projects) — replace with real job photos when the client supplies them; hero image is `fetchpriority=high`, everything below the fold is `loading="lazy"`.
6. **No browser screenshot diffing** was possible in this environment (§5) — run the manual responsive pass.

---

## 8. Deliverables checklist

- [x] Complete static website in `/docs/` (56 pages + 404 + sitemap + robots + assets)
- [x] Complete custom WordPress theme in `/wordpress-theme/wcool-aircon/`
- [x] Installable `/build/wcool-aircon-theme.zip`
- [x] README (structure, deployment, installation, template mapping, Rank Math, assets, config, limitations, pending confirmations)
- [x] This QA report
- [x] Build tooling (`tools/`) + CI workflow (`.github/workflows/deploy-pages.yml`)


---

## 9. Revision pass — client feedback round 1

Re-verified after the pass: static QA **0 errors / 0 warnings / 22 pending links** (the 22 workbook posts), HTML tag balance clean on all 57 files, all PHP files parse, WP data round-trip **0 diffs**, content coverage ≥ 95 % on every page.

| Feedback | Fix shipped |
|---|---|
| Headings too small — looked like body text | Type scale raised across mobile **and** desktop: H1 40→68 px (weight 800), H2 32→50, H3 26→36, H4 21→27; article H2 28→40, H3 22→28 |
| Mobile hero messy, photo on top of everything | Removed `.hero-media { order: -1 }` — H1/lead now lead the section and the photo follows; second float card hidden ≤560 px |
| Homepage too generic | Cyan glow + dual hero float cards (“Reply within 1 hour”, “All brands serviced”), trust items restyled as pill cards, larger price amounts |
| Brand logos as a slim running slider | `docs/assets/images/brands/` — 6 **original transparent SVGs** (Daikin official artwork, Mitsubishi/Toshiba/Panasonic/Fujitsu official marks in brand colours, Midea official symbol); CSS marquee, pauses on hover, static under `prefers-reduced-motion` |
| Lead form on every page, above the footer | CTA band embeds the strict 4-field form on 53 pages; contact/booking (own body form) + thank-you keep text+buttons → **55 pages carry exactly one form**, no duplicate IDs |
| Footer too long | 7→6 columns (Legal column dropped — those links live in the base bar), Services/Solutions/Areas/Resources lists now two-column, Company deduplicated, brand copy shortened, padding tightened |
| Mobile header: Book Now → Call Now | `.header-call` (phone icon + “Call Now”) shown ≤960 px; Book Now moved into the mobile menu |
| Desktop menus off the header centre line | Nav links, phone link and header buttons normalised to a common 44 px height with `line-height: 1` and centred alignment |
