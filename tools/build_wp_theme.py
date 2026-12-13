#!/usr/bin/env python3
"""
Build the WordPress theme data layer + assets + installable ZIP.

Outputs
-------
wordpress-theme/wcool-aircon/inc/page-data.php    (per-page metadata)
wordpress-theme/wcool-aircon/inc/page-content.php (per-page rendered HTML)
wordpress-theme/wcool-aircon/assets/*             (copied from docs/assets)
wordpress-theme/wcool-aircon/screenshot.png
build/wcool-aircon-theme.zip                     (installable theme package)

The theme's PHP files are hand-written and version-controlled; only the
CSV-derived data, assets and screenshot are generated.

Usage:  python3 tools/build_wp_theme.py
"""

from __future__ import annotations

import re
import shutil
import sys
import zipfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import build_static as B  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"
THEME = ROOT / "wordpress-theme" / "wcool-aircon"
BUILD = ROOT / "build"

# Absolute URLs everywhere in WordPress (no relative links).
B.rel = lambda url, cur: (  # noqa: E731
    url if re.match(r"^(https?:|mailto:|tel:|#)", url)
    else (B.SITE_URL + "/" if url in ("", "/") else B.SITE_URL + url)
)
B.asset = lambda name, cur: f"__THEME_URI__/assets/{name}"  # noqa: E731


def php_str(value: str) -> str:
    if "?>" in value:
        value = value.replace("?>", "? >")
    value = value.replace("\\", "\\\\").replace("'", "\\'")
    return "'" + value.replace("\n", "' . \"\\n\" . '") + "'"


def php_array(obj, indent: int = 1) -> str:
    pad = "\t" * indent
    if isinstance(obj, bool):
        return "true" if obj else "false"
    if isinstance(obj, (int, float)):
        return str(obj)
    if isinstance(obj, str):
        return php_str(obj)
    if isinstance(obj, (list, tuple)):
        if not obj:
            return "array()"
        inner = ",\n".join(pad + "\t" + php_array(v, indent + 1) for v in obj)
        return "array(\n" + inner + ",\n" + pad + ")"
    if isinstance(obj, dict):
        if not obj:
            return "array()"
        inner = ",\n".join(
            pad + "\t" + php_str(str(k)) + " => " + php_array(v, indent + 1)
            for k, v in obj.items()
        )
        return "array(\n" + inner + ",\n" + pad + ")"
    raise TypeError(type(obj))


def build_related(page: dict, pages: list[dict]) -> list[dict]:
    idx = {p["Page_ID"]: p for p in pages}
    raw = page.get("CrossLink_Rules (from this page)", "")
    seen: list[str] = []
    for m in re.finditer(r"→\s*(WC-[A-Z]+-\d+)", raw):
        pid = m.group(1)
        if pid in idx and pid != page["Page_ID"] and pid not in seen:
            seen.append(pid)
    out = []
    for pid in seen[:6]:
        p = idx[pid]
        out.append(
            {"label": p["Page_Name"], "path": p["_path"], "type": p["Page_Type"]}
        )
    if not out:
        amap = B.anchor_map(page)
        for anchor, url in list(amap.items())[:6]:
            out.append({"label": anchor, "path": url, "type": "Link"})
    return out


def blog_categories_block(page: dict) -> str:
    cats = [c.strip() for c in page["H2_Outline"].split("|") if c.strip()]
    icons = ["wrench", "clock", "tag", "gauge", "snow", "book"]
    cards = ""
    for i, c in enumerate(cats):
        cards += (
            '<div class="blog-cat">'
            f'<span class="card-icon">{B.icon(icons[i % len(icons)])}</span>'
            f"<h3>{B.html.escape(c)}</h3>"
            '<p style="font-size:.9rem;margin:0">Article pages publish from the '
            "separate blog workbook; cross-links and categories are already wired.</p>"
            "</div>"
        )
    return (
        '\n<section class="section section--light" id="categories">\n'
        '  <div class="container">\n'
        '    <div class="sec-head">\n'
        '      <p class="eyebrow">Browse by topic</p>\n'
        "      <h2>Guide categories</h2>\n"
        "    </div>\n"
        f'    <div class="blog-cats">{cards}</div>\n'
        "  </div>\n"
        "</section>\n"
    )


def article_for(page: dict, content_html: str) -> str:
    """Post content = the article body exactly as the static site renders it."""
    cur = page["_path"]
    pid = page["Page_ID"]
    first = re.search(r'<h2 id="([^"]+)"', content_html)
    first_anchor = first.group(1) if first else None
    body = B.inject_mid_cta(content_html, page, cur, first_anchor)
    if pid == "WC-BLOG-00":
        body += blog_categories_block(page)
    if pid == "SUP-03":
        body = B.linkify_directory(body)
    return body


def home_article(page: dict, pages: list[dict], content_html: str,
                 faqs: list[tuple[str, str]]) -> str:
    return B.home_body(page, pages, content_html, faqs)


def generate_data() -> None:
    pages = B.load_pages()
    records = {}
    contents = {}

    for page in pages:
        cur = page["_path"]
        content_html, faqs = B.render_markdown(
            page["PAGE_CONTENT_FULL"], cur, B._norm(page["H1"])
        )
        first = re.search(r'<h2 id="([^"]+)"', content_html)

        if page["Page_ID"] == "WC-HOME-01":
            contents[cur] = home_article(page, pages, content_html, faqs)
        else:
            contents[cur] = article_for(page, content_html)

        anchors = {k: v for k, v in B.anchor_map(page).items()}
        records[cur] = {
            "page_id": page["Page_ID"],
            "page_name": page["Page_Name"],
            "type": page["Page_Type"],
            "status": page["Page_Status"],
            "priority": page["Publish_Priority"],
            "phase": page["Phase"],
            "seo_title": page["SEO_Title"],
            "meta": page["Meta_Description"],
            "h1": page["H1"],
            "primary_keyword": page["Primary_Keyword"],
            "show_lead": B.show_lead_for(page),
            "wide": "table-scroll" in content_html,
            "noindex": page["Page_ID"] in ("SUP-04", "SUP-05"),
            "cta_primary": (page["Primary_CTA"] or "Book a service").strip(),
            "cta_secondary": (page["Secondary_CTA"] or "").strip(),
            "anchors": anchors,
            "related": build_related(page, pages),
            "schema": [s.strip() for s in page["Schema"].split(",") if s.strip()
                       and s.strip() != "—"],
            "faqs": [{"q": q, "a": a} for q, a in faqs],
            "first_anchor": first.group(1) if first else "",
        }

    data_php = (
        "<?php\n"
        "/**\n"
        " * Page metadata generated from W_COOL_AIRCON_MASTER_PAGES.csv.\n"
        " * Regenerate with: python3 tools/build_wp_theme.py\n"
        " * Do not edit by hand — edit the CSV and rebuild.\n"
        " *\n"
        " * @package Wcool_Aircon\n"
        " */\n\n"
        "if ( ! defined( 'ABSPATH' ) ) {\n"
        "\texit;\n"
        "}\n\n"
        "/**\n"
        " * Canonical path => page record.\n"
        " *\n"
        " * @return array<string, array>\n"
        " */\n"
        "function wcool_pages_data() {\n"
        "\treturn " + php_array(records, indent=1) + ";\n"
        "}\n"
    )
    (THEME / "inc" / "page-data.php").write_text(data_php, encoding="utf-8")

    content_php = (
        "<?php\n"
        "/**\n"
        " * Page content generated from W_COOL_AIRCON_MASTER_PAGES.csv\n"
        " * (rendered HTML — identical to the static site in /docs).\n"
        " * Regenerate with: python3 tools/build_wp_theme.py\n"
        " *\n"
        " * @package Wcool_Aircon\n"
        " */\n\n"
        "if ( ! defined( 'ABSPATH' ) ) {\n"
        "\texit;\n"
        "}\n\n"
        "/**\n"
        " * Canonical path => rendered page content (post_content source).\n"
        " *\n"
        " * @return array<string, string>\n"
        " */\n"
        "function wcool_pages_content() {\n"
        "\treturn " + php_array(contents, indent=1) + ";\n"
        "}\n"
    )
    (THEME / "inc" / "page-content.php").write_text(content_php, encoding="utf-8")
    print(f"page-data.php    : {len(records)} records")
    print(f"page-content.php : {len(contents)} pages")


def copy_assets() -> None:
    src = DOCS / "assets"
    dst = THEME / "assets"
    if dst.exists():
        shutil.rmtree(dst)
    shutil.copytree(src, dst)
    # config.js is static-site only; the theme posts natively to admin-post.php.
    n = sum(1 for _ in dst.rglob("*") if _.is_file())
    print(f"assets copied    : {n} files")


def build_screenshot() -> None:
    try:
        from PIL import Image, ImageOps
    except ImportError:
        print("screenshot       : skipped (Pillow missing)")
        return
    hero = Image.open(DOCS / "assets" / "images" / "hero-technician.jpg").convert("RGB")
    hero = ImageOps.fit(hero, (1200, 720), Image.LANCZOS)
    canvas = Image.new("RGB", (1200, 900), (255, 255, 255))
    canvas.paste(hero, (0, 180))
    logo = Image.open(DOCS / "assets" / "images" / "logo.png").convert("RGBA")
    lh = 96
    lw = round(logo.width * lh / logo.height)
    logo = logo.resize((lw, lh), Image.LANCZOS)
    canvas.paste(logo, (60, 42), logo)
    # thin brand rule under the logo bar
    for x in range(1200):
        for y in range(174, 180):
            canvas.putpixel((x, y), (22, 184, 212))
    out = THEME / "screenshot.png"
    canvas.save(out, "PNG", optimize=True)
    print(f"screenshot       : {out.name} {out.stat().st_size // 1024} KB")


def build_zip() -> None:
    BUILD.mkdir(parents=True, exist_ok=True)
    zip_path = BUILD / "wcool-aircon-theme.zip"
    if zip_path.exists():
        zip_path.unlink()
    with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as zf:
        for f in sorted(THEME.rglob("*")):
            if f.is_file() and ".DS_Store" not in f.name:
                zf.write(f, Path("wcool-aircon") / f.relative_to(THEME))
    print(f"theme zip        : {zip_path.relative_to(ROOT)} "
          f"({zip_path.stat().st_size // 1024} KB)")


def main() -> None:
    if not (ROOT / "tools" / "W_COOL_AIRCON_MASTER_PAGES.csv").exists():
        sys.exit("master CSV missing")
    generate_data()
    copy_assets()
    build_screenshot()
    build_zip()


if __name__ == "__main__":
    main()
