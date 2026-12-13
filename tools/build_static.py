#!/usr/bin/env python3
"""
W COOL AIRCON — static site generator
======================================
Reads W_COOL_AIRCON_MASTER_PAGES.csv (source of truth for page structure,
copy, SEO, internal links and build instructions) and renders the complete
multi-page static website into /docs, ready for GitHub Pages.

Design system (colors, typography, layout, header/footer) comes from the
master prompt and lives in docs/assets/css/main.css — shared 1:1 with the
WordPress theme.

Usage:  python3 tools/build_static.py
"""

from __future__ import annotations

import csv
import html
import json
import re
import sys
from datetime import date
from difflib import SequenceMatcher
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DOCS = ROOT / "docs"
CSV_PATH = ROOT / "tools" / "W_COOL_AIRCON_MASTER_PAGES.csv"
ASSETS = "assets"

SITE_URL = "https://wcoolaircon.com"
TODAY = date.today().isoformat()

# ---------------------------------------------------------------- business ---
BIZ = {
    "name": "W COOL AIRCON ENGINEERING PTE. LTD.",
    "short": "W COOL AIRCON",
    "uen": "202655024M",
    "street": "50 Chin Swee Road, #05-05, Thong Chai Building",
    "postal": "169874",
    "country": "Singapore",
    "phone": "+65 8627 8810",
    "phone_tel": "+6586278810",
    "wa": "https://wa.me/6586278810",
    "email": "sales@wcoolaircon.com",
    "category": "Air Conditioning Services",
}

# ------------------------------------------------------------------ icons ----
ICONS = {
    "check": '<path d="M20 6 9 17l-5-5"/>',
    "chevron": '<path d="m6 9 6 6 6-6"/>',
    "arrow": '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    "phone": '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
    "whatsapp": '<path fill="currentColor" stroke="none" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.08-.3-.15-1.26-.47-2.39-1.48-.88-.79-1.48-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.91-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.07.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.34M12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.89 9.89-9.89 2.64 0 5.12 1.03 6.99 2.9a9.83 9.83 0 0 1 2.89 6.99c0 5.45-4.44 9.89-9.88 9.89m8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 0 0 5.69 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.17-3.48-8.42"/>',
    "menu": '<path d="M4 6h16M4 12h16M4 18h16"/>',
    "close": '<path d="M18 6 6 18M6 6l12 12"/>',
    "clock": '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    "shield": '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    "pin": '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
    "calendar": '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    "wrench": '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    "snow": '<path d="M12 2v20M4.9 6.5l14.2 11M19.1 6.5 4.9 17.5"/><path d="m9 4 3 2 3-2M9 20l3-2 3 2"/>',
    "droplet": '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5S12.5 5 12 2.5C11.5 5 10 7.4 8 9 6 10.6 5 12.5 5 15a7 7 0 0 0 7 7z"/>',
    "wind": '<path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/>',
    "home": '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
    "building": '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>',
    "briefcase": '<rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    "tag": '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2c0 .5.2 1 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r=".6"/>',
    "file": '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h5"/><path d="M9 13h6M9 17h6"/>',
    "users": '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    "spark": '<path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
    "book": '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    "gauge": '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
    "star": '<path d="m12 3 2.7 5.5 6 .9-4.3 4.2 1 6-5.4-2.8-5.4 2.8 1-6L3.3 9.4l6-.9z"/>',
    "search": '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    "message": '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    "layers": '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 12 10 5 10-5"/><path d="m2 17 10 5 10-5"/>',
}


def icon(name: str, cls: str = "") -> str:
    body = ICONS.get(name, ICONS["check"])
    c = f' class="{cls}"' if cls else ""
    return (f'<svg{c} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
            f'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{body}</svg>')


# ------------------------------------------------------------------- csv -----
def load_pages() -> list[dict]:
    with CSV_PATH.open(newline="", encoding="utf-8-sig") as fh:
        rows = list(csv.reader(fh))
    header = rows[8]
    pages = [dict(zip(header, r)) for r in rows[9:] if r and r[0].strip()]
    for p in pages:
        p["_path"] = "/" if p["Target_URL"] == "/" else p["Target_URL"].rstrip("/") + "/"
    return pages


def page_by_id(pages: list[dict], pid: str) -> dict | None:
    for p in pages:
        if p["Page_ID"] == pid:
            return p
    return None


def path_to_depth(path: str) -> int:
    return 0 if path == "/" else len([s for s in path.split("/") if s])


def rel(url: str, cur: str) -> str:
    """Rewrite absolute wcoolaircon.com URLs to site-relative links so the site
    works on GitHub Pages (any base path) and in local preview."""
    if url.startswith(SITE_URL):
        url = url[len(SITE_URL):] or "/"
    if url.startswith(("http://", "https://", "mailto:", "tel:", "#", "wa.me")):
        return url
    if not url.startswith("/"):
        return url
    prefix = "../" * path_to_depth(cur)
    target = url.lstrip("/")
    if target == "":
        return prefix + "index.html"
    return prefix + target


def asset(name: str, cur: str) -> str:
    return "../" * path_to_depth(cur) + f"{ASSETS}/{name}"


# ------------------------------------------------------- editorial cleanup ---
# Minimal, documented fixes for internal editorial artifacts in the CSV copy.
# Meaning and facts are preserved — only duplicated/status text is cleaned.
COPY_FIXES = [
    ("Island-wide Singapore island-wide Singapore (confirmed)", "Island-wide Singapore"),
    ("Island-wide island-wide Singapore (confirmed)", "Island-wide Singapore"),
    ("Island-wide, subject to management registration island-wide Singapore (confirmed)",
     "Island-wide, subject to management registration"),
    ("in their own words Google reviews plugin (confirmed).", "in their own words."),
    ("Capability: VRV/VRF servicing available (capability confirmed)",
     "Capability: VRV/VRF servicing available — confirm your system at enquiry"),
    ("none excluded (confirmed) Major systems supported — confirm at enquiry.",
     "none excluded. Major systems supported — confirm at enquiry."),
    ("— ours are no certifications claimed — ACRA registration only.",
     "— and no certifications are claimed on our side: ACRA registration only."),
    ("**Do prices change for weekend visits?** open 24/7 including weekends",
     "**Do prices change for weekend visits?** No — we are open 24/7, including weekends"),
    ("Singapore 169874 registered office for correspondence only",
     "Singapore 169874 — registered office for correspondence only"),
]


def clean_copy(text: str) -> str:
    for a, b in COPY_FIXES:
        text = text.replace(a, b)
    text = re.sub(r"\s+\((confirmed|pending[^)]*)\)", "", text, flags=re.I)
    return text


# ---------------------------------------------------------- markdown-lite ----
LINK_RE = re.compile(r"\[([^\]]+)\]\(([^)\s]+)\)")
BOLD_RE = re.compile(r"\*\*(.+?)\*\*", re.S)


def inline(text: str, cur: str) -> str:
    text = html.escape(text, quote=False)
    text = LINK_RE.sub(
        lambda m: f'<a href="{html.escape(rel(m.group(2), cur), quote=True)}">{m.group(1)}</a>',
        text,
    )
    text = BOLD_RE.sub(r"<strong>\1</strong>", text)
    return text


def is_table(block: list[str]) -> bool:
    return bool(block) and block[0].lstrip().startswith("|") and len(block) >= 2


def render_table(block: list[str], cur: str) -> str:
    def cells(line: str) -> list[str]:
        line = line.strip()
        line = line[1:-1] if line.startswith("|") and line.endswith("|") else line.strip("|")
        return [c.strip() for c in line.split("|")]

    header = cells(block[0])
    body_rows = [cells(l) for l in block[2:]] if len(block) > 2 else []
    thead = "".join(f"<th scope='col'>{inline(c, cur)}</th>" for c in header)
    tbody = ""
    for row in body_rows:
        row += [""] * (len(header) - len(row))
        tbody += "<tr>" + "".join(f"<td>{inline(c, cur)}</td>" for c in row[:len(header)]) + "</tr>"
    return (f'<div class="table-scroll" tabindex="0" role="region" aria-label="Table (scroll horizontally on mobile)">'
            f"<table><thead><tr>{thead}</tr></thead><tbody>{tbody}</tbody></table></div>")


def render_faq(pairs: list[tuple[str, str]], cur: str) -> str:
    if not pairs:
        return ""
    out = ['<div class="faq">']
    for i, (q, a) in enumerate(pairs):
        out.append(
            f'<details{" open" if i == 0 else ""}>'
            f"<summary>{inline(q, cur)}</summary>"
            f'<div class="faq-answer"><p>{inline(a, cur)}</p></div>'
            "</details>"
        )
    out.append("</div>")
    return "".join(out)


def parse_faq_pairs(text: str) -> list[tuple[str, str]]:
    """FAQ sections are written as **Question?** Answer **Question?** Answer …"""
    marks = list(BOLD_RE.finditer(text))
    pairs = []
    for i, m in enumerate(marks):
        q = m.group(1).strip()
        end = marks[i + 1].start() if i + 1 < len(marks) else len(text)
        a = text[m.end():end].strip()
        if not a:
            continue
        if "?" not in q and i == 0 and len(marks) > 2:
            continue
        pairs.append((q, a))
    return pairs


def _norm(s: str) -> str:
    return re.sub(r"[^a-z0-9]+", " ", s.lower()).strip()


def _slug(s: str) -> str:
    return re.sub(r"[^a-z0-9]+", "-", _norm(s)).strip("-")


LIST_RE = re.compile(r"^\s*-\s")
NUM_RE = re.compile(r"^\s*\d+\.\s")


def _split_blocks(text: str) -> list[list[str]]:
    """Split copy on blank lines, then break up mixed blocks.

    The CSV writes '## Heading' and its first paragraph (or table) on
    consecutive lines with no blank line — those must become separate
    blocks or the content after the heading would be lost. Table rows,
    list items and prose written back-to-back are separated too.
    """
    raw: list[list[str]] = [[]]
    for line in text.split("\n"):
        if line.strip() == "":
            raw.append([])
        else:
            raw[-1].append(line)
    raw = [b for b in raw if b]

    stage1: list[list[str]] = []
    for b in raw:
        if b[0].startswith("## "):
            stage1.append([b[0]])
            if len(b) > 1:
                stage1.append(b[1:])
        else:
            stage1.append(b)

    out: list[list[str]] = []
    for b in stage1:
        if b[0].startswith("## "):
            out.append(b)
            continue
        seg: list[str] = []
        kind: str | None = None
        for line in b:
            if line.lstrip().startswith("|"):
                k = "table"
            elif LIST_RE.match(line) or NUM_RE.match(line):
                k = "list"
            else:
                k = "prose"
            if kind is None:
                kind = k
            elif k != kind:
                out.append(seg)
                seg = []
                kind = k
            seg.append(line)
        if seg:
            out.append(seg)
    return out


def render_markdown(text: str, cur: str, h1_norm: str | None) -> tuple[str, list[tuple[str, str]]]:
    """Render PAGE_CONTENT_FULL → HTML.

    '##' lines become <h2>, markdown links/bold become tags, tables and
    lists are structured, and FAQ sections become accessible accordions.
    Returns (html, faq_pairs).
    """
    text = clean_copy(text)
    queue = _split_blocks(text)

    out: list[str] = []
    faqs: list[tuple[str, str]] = []
    in_faq = False
    faq_buf: list[str] = []
    first_h2 = True
    lead_pending = False

    def flush_faq():
        nonlocal in_faq, faq_buf
        if faq_buf:
            lines = list(faq_buf)
            tail: list[str] = []
            while lines and lines[-1].strip().startswith("["):
                tail.insert(0, lines.pop())
            raw = "\n".join(lines)
            pairs = parse_faq_pairs(raw)
            if pairs:
                out.append(render_faq(pairs, cur))
                faqs.extend(pairs)
                if tail:
                    out.append(f"<p>{inline(' '.join(tail), cur)}</p>")
            else:
                for ln in faq_buf:
                    out.append(f"<p>{inline(ln, cur)}</p>")
        faq_buf = []
        in_faq = False

    while queue:
        block = queue.pop(0)

        if block[0].startswith("## "):
            heading = block[0][3:].strip()
            if first_h2 and h1_norm and SequenceMatcher(
                None, _norm(heading), h1_norm
            ).ratio() >= 0.80:
                # title-like duplicate of the H1 → keep the copy, drop the heading
                first_h2 = False
                lead_pending = True
                continue
            first_h2 = False
            flush_faq()
            if "faq" in heading.lower() or "frequently asked" in heading.lower():
                in_faq = True
                faq_buf = []
                continue
            out.append(f'<h2 id="{_slug(heading)}">{inline(heading, cur)}</h2>')
            continue

        if in_faq:
            faq_buf.extend(block)
            continue

        if lead_pending:
            lead_pending = False
            plain = not (is_table(block) or LIST_RE.match(block[0]) or NUM_RE.match(block[0]))
            if plain:
                para = " ".join(l.strip() for l in block)
                out.append(f'<p class="lead-para">{inline(para, cur)}</p>')
                continue

        if is_table(block):
            out.append(render_table(block, cur))
        elif all(LIST_RE.match(l) for l in block):
            items = "".join(f"<li>{inline(LIST_RE.sub('', l).strip(), cur)}</li>" for l in block)
            out.append(f"<ul>{items}</ul>")
        elif all(NUM_RE.match(l) for l in block):
            items = [f"<li>{inline(NUM_RE.sub('', l).strip(), cur)}</li>" for l in block]
            out.append("<ol>" + "".join(items) + "</ol>")
        else:
            para = " ".join(l.strip() for l in block)
            out.append(f"<p>{inline(para, cur)}</p>")

    flush_faq()
    return "\n".join(out), faqs


# ------------------------------------------------------------------ data -----
def service_links(pages: list[dict]) -> list[dict]:
    return [p for p in pages if p["Page_Type"] in ("Service", "Hub") and p["Page_ID"].startswith("WC-SVC")]


def locations(pages: list[dict]) -> list[dict]:
    return [p for p in pages if p["Page_ID"].startswith("WC-LOC")]


def nav_groups() -> dict:
    return {
        "servicing": ["WC-SVC-00", "WC-SVC-01", "WC-SVC-02", "WC-SVC-03", "WC-SVC-04", "WC-SVC-15"],
        "repair": ["WC-SVC-06", "WC-SVC-07", "WC-SVC-10", "WC-SVC-11", "WC-SVC-12"],
        "install": ["WC-SVC-08", "WC-SVC-09", "WC-SVC-13", "WC-SVC-14"],
        "residential": ["WC-RES-01", "WC-RES-02", "WC-RES-03"],
        "commercial": ["WC-COM-01", "WC-COM-02", "WC-COM-03", "WC-COM-04", "WC-COM-05", "WC-COM-06"],
        "pricing": ["WC-PRC-01", "WC-PRC-02"],
    }


def brand_links(pages: list[dict]) -> list[dict]:
    return [p for p in pages if p["Page_ID"].startswith("WC-BRD")]


# ------------------------------------------------------------------ head -----
def head(page: dict, extra_schema: list[dict] | None = None) -> str:
    cur = page["_path"]
    title = page["SEO_Title"]
    desc = page["Meta_Description"]
    canonical = SITE_URL + cur
    noindex = ""
    if page["Page_ID"] in ("SUP-04", "SUP-05"):
        noindex = '\n<meta name="robots" content="noindex, follow">'
    og_type = "website"
    schemas = extra_schema or []
    schema_tags = "\n".join(
        f'<script type="application/ld+json">{json.dumps(s, ensure_ascii=False)}</script>'
        for s in schemas
    )
    return f"""<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{html.escape(title)}</title>
<meta name="description" content="{html.escape(desc, quote=True)}">
<link rel="canonical" href="{canonical}">{noindex}
<meta name="theme-color" content="#123047">
<meta property="og:site_name" content="{BIZ['short']}">
<meta property="og:type" content="{og_type}">
<meta property="og:title" content="{html.escape(title, quote=True)}">
<meta property="og:description" content="{html.escape(desc, quote=True)}">
<meta property="og:url" content="{canonical}">
<meta property="og:image" content="{SITE_URL}/{ASSETS}/images/logo-full.png">
<meta property="og:locale" content="en_SG">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{html.escape(title, quote=True)}">
<meta name="twitter:description" content="{html.escape(desc, quote=True)}">
<link rel="icon" type="image/png" href="{asset('images/favicon.png', cur)}">
<link rel="apple-touch-icon" href="{asset('images/favicon.png', cur)}">
<link rel="preload" as="font" type="font/woff2" href="{asset('fonts/manrope-latin-700-normal.woff2', cur)}" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="{asset('fonts/inter-latin-400-normal.woff2', cur)}" crossorigin>
<link rel="stylesheet" href="{asset('css/main.css', cur)}">
{schema_tags}"""


# --------------------------------------------------------------- schema ------
def org_schema() -> dict:
    return {
        "@context": "https://schema.org",
        "@type": "Organization",
        "@id": f"{SITE_URL}/#organization",
        "name": BIZ["name"],
        "alternateName": BIZ["short"],
        "url": SITE_URL + "/",
        "logo": {"@type": "ImageObject", "url": f"{SITE_URL}/{ASSETS}/images/logo-full.png"},
        "identifier": BIZ["uen"],
        "vatID": BIZ["uen"],
        "category": BIZ["category"],
        "telephone": BIZ["phone"],
        "email": BIZ["email"],
        "address": addr_schema(),
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": BIZ["phone"],
            "contactType": "customer service",
            "areaServed": "SG",
            "availableLanguage": ["English"],
        },
    }


def addr_schema(locality: str = "Singapore") -> dict:
    return {
        "@type": "PostalAddress",
        "streetAddress": BIZ["street"],
        "addressLocality": locality,
        "postalCode": BIZ["postal"],
        "addressCountry": "SG",
    }


def local_business_schema(area: str | None = None) -> dict:
    schema = {
        "@context": "https://schema.org",
        "@type": ["LocalBusiness", "HVACBusiness"],
        "@id": f"{SITE_URL}/#localbusiness",
        "name": BIZ["name"],
        "image": f"{SITE_URL}/{ASSETS}/images/hero-technician.jpg",
        "url": SITE_URL + "/",
        "telephone": BIZ["phone"],
        "email": BIZ["email"],
        "priceRange": "S$",
        "currenciesAccepted": "SGD",
        "paymentAccepted": "Cash, PayNow, bank transfer, cards",
        "address": addr_schema(),
        "areaServed": {"@type": "City", "name": area or "Singapore"} if area else {
            "@type": "Country", "name": "Singapore"},
        "openingHoursSpecification": {
            "@type": "OpeningHoursSpecification",
            "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday",
                          "Friday", "Saturday", "Sunday"],
            "opens": "00:00",
            "closes": "23:59",
        },
    }
    return schema


def website_schema() -> dict:
    return {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "@id": f"{SITE_URL}/#website",
        "url": SITE_URL + "/",
        "name": BIZ["short"],
        "publisher": {"@id": f"{SITE_URL}/#organization"},
    }


def breadcrumb_schema(page: dict) -> dict | None:
    crumbs = breadcrumb_items(page)
    if len(crumbs) < 2:
        return None
    items = []
    for i, (label, url) in enumerate(crumbs, start=1):
        items.append({
            "@type": "ListItem",
            "position": i,
            "name": label,
            "item": SITE_URL + url,
        })
    return {"@context": "https://schema.org", "@type": "BreadcrumbList",
            "itemListElement": items}


def service_schema(page: dict) -> dict:
    area = None
    if page["Page_ID"].startswith("WC-LOC"):
        area = page["Page_Name"].replace("Aircon Servicing ", "").strip()
    return {
        "@context": "https://schema.org",
        "@type": "Service",
        "name": page["H1"],
        "description": page["Meta_Description"],
        "serviceType": page["Primary_Keyword"] or page["Page_Name"],
        "url": SITE_URL + page["_path"],
        "provider": {"@id": f"{SITE_URL}/#organization"},
        "areaServed": {"@type": "City", "name": area} if area else {
            "@type": "Country", "name": "Singapore"},
        "category": BIZ["category"],
    }


def faq_schema(pairs: list[tuple[str, str]]) -> dict | None:
    if not pairs:
        return None
    return {
        "@context": "https://schema.org",
        "@type": "FAQPage",
        "mainEntity": [
            {
                "@type": "Question",
                "name": re.sub(r"\*\*", "", q),
                "acceptedAnswer": {"@type": "Answer",
                                   "text": re.sub(r"\*\*", "", a)},
            }
            for q, a in pairs
        ],
    }


def build_schemas(page: dict, faqs: list[tuple[str, str]]) -> list[dict]:
    wanted = page.get("Schema", "")
    out: list[dict] = []
    pid = page["Page_ID"]

    if pid == "WC-HOME-01":
        out += [org_schema(), website_schema(), local_business_schema()]
    if "LocalBusiness" in wanted and pid != "WC-HOME-01":
        area = None
        if pid.startswith("WC-LOC"):
            area = page["Page_Name"].replace("Aircon Servicing ", "").strip()
        out.append(local_business_schema(area))
    if "Service" in wanted:
        out.append(service_schema(page))
    if "Blog" in wanted:
        out.append({
            "@context": "https://schema.org", "@type": "Blog",
            "name": page["H1"], "description": page["Meta_Description"],
            "url": SITE_URL + page["_path"],
            "publisher": {"@id": f"{SITE_URL}/#organization"},
        })
    if "FAQPage" in wanted or faqs:
        f = faq_schema(faqs)
        if f:
            out.append(f)
    bc = breadcrumb_schema(page)
    if bc and "BreadcrumbList" in wanted:
        out.append(bc)
    return out


# ------------------------------------------------------------ breadcrumbs ----
def breadcrumb_items(page: dict) -> list[tuple[str, str]]:
    pid = page["Page_ID"]
    cur = page["_path"]
    if pid == "WC-HOME-01":
        return []
    items = [("Home", "/")]
    ptype = page["Page_Type"]
    if ptype in ("Service", "Residential", "Commercial", "Brand") or pid == "WC-SVC-00":
        items.append(("Aircon Services", "/services/"))
    elif ptype == "Location":
        items.append(("Areas We Serve", None))
        items.pop()  # no standalone areas page — keep 2 crumbs
    return items + [(page["Page_Name"], cur)]


# ---------------------------------------------------------------- header -----
def header(pages: list[dict], cur: str) -> str:
    g = nav_groups()
    idx = {p["Page_ID"]: p for p in pages}

    def li(pid: str) -> str:
        p = idx[pid]
        cls = ' class="is-current"' if p["_path"] == cur else ""
        return f'<li{cls}><a href="{rel(p["_path"], cur)}">{html.escape(p["Page_Name"])}</a></li>'

    def group_lis(pids: list[str]) -> str:
        return "".join(li(pid) for pid in pids)

    mega = f"""
    <li class="has-drop"><button class="nav-drop-toggle" aria-expanded="false" aria-controls="drop-services">Services {icon('chevron')}</button>
      <div class="dropdown dropdown--wide" id="drop-services" role="group" aria-label="Services">
        <div class="mega-grid">
          <div><p class="mega-col-title">Servicing &amp; deep cleaning</p><ul style="list-style:none;margin:0;padding:0">{group_lis(g['servicing'])}</ul></div>
          <div><p class="mega-col-title">Repair, gas &amp; installation</p><ul style="list-style:none;margin:0;padding:0">{group_lis(g['repair'] + g['install'])}</ul></div>
          <div class="mega-note">Not sure what you need? Start with our <a href="{rel('/aircon-troubleshooting-singapore/', cur)}">troubleshooting guide</a> or see the full <a href="{rel('/aircon-servicing-price/', cur)}">rate card</a>. Every price is GST-inclusive and quoted in writing before work.</div>
        </div>
      </div>
    </li>"""

    solutions = f"""
    <li class="has-drop"><button class="nav-drop-toggle" aria-expanded="false" aria-controls="drop-solutions">Solutions {icon('chevron')}</button>
      <div class="dropdown dropdown--wide" id="drop-solutions" role="group" aria-label="Solutions">
        <div class="mega-grid">
          <div><p class="mega-col-title">Residential</p><ul style="list-style:none;margin:0;padding:0">{group_lis(g['residential'])}</ul></div>
          <div><p class="mega-col-title">Commercial</p><ul style="list-style:none;margin:0;padding:0">{group_lis(g['commercial'])}</ul></div>
        </div>
      </div>
    </li>"""

    pricing = f"""
    <li class="has-drop"><button class="nav-drop-toggle" aria-expanded="false" aria-controls="drop-pricing">Pricing {icon('chevron')}</button>
      <div class="dropdown" id="drop-pricing" role="group" aria-label="Pricing">
        <ul style="list-style:none;margin:0;padding:0">{group_lis(g['pricing'])}</ul>
      </div>
    </li>"""

    loc_lis = "".join(
        f'<li><a href="{rel(p["_path"], cur)}">{html.escape(p["Page_Name"])}</a></li>'
        for p in locations(pages)
    )
    loc_lis = f'<ul class="link-columns-2" style="list-style:none;margin:0;padding:0">{loc_lis}</ul>'
    areas = f"""
    <li class="has-drop"><button class="nav-drop-toggle" aria-expanded="false" aria-controls="drop-areas">Areas We Serve {icon('chevron')}</button>
      <div class="dropdown dropdown--wide" id="drop-areas" role="group" aria-label="Areas we serve">
        <div class="mega-grid"><div style="grid-column:1/-1">{loc_lis}</div></div>
      </div>
    </li>"""

    blog_cur = ' class="is-current"' if cur.startswith("/blog/") else ""
    blog_li = f'<li{blog_cur}><a href="{rel("/blog/", cur)}">Blog / Guides</a></li>'

    # mobile panels
    def m_panel(title: str, ids: list[str], panel_id: str) -> str:
        return f"""<li><button class="m-toggle" aria-expanded="false" aria-controls="{panel_id}">{title} {icon('chevron')}</button>
        <div class="m-panel" id="{panel_id}"><ul style="list-style:none;margin:0;padding:0">{group_lis(ids)}</ul></div></li>"""

    mobile = f"""<nav class="mobile-nav" id="mobile-nav" aria-label="Mobile">
      <ul>
        {m_panel('Services', g['servicing'] + g['repair'] + g['install'], 'm-services')}
        {m_panel('Solutions — Residential', g['residential'], 'm-res')}
        {m_panel('Solutions — Commercial', g['commercial'], 'm-com')}
        {m_panel('Pricing', g['pricing'], 'm-price')}
        <li><a href="{rel('/blog/', cur)}">Blog / Guides</a></li>
        {m_panel('Areas We Serve', [p['Page_ID'] for p in locations(pages)], 'm-areas')}
        <li><a href="{rel('/about-us/', cur)}">About Us</a></li>
        <li><a href="{rel('/contact-us/', cur)}">Contact Us</a></li>
        <li class="m-cta">
          <a class="btn btn--primary btn--block" href="{rel('/booking/', cur)}">{icon('calendar')} Book Now</a>
          <a class="btn btn--outline btn--block" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} WhatsApp {BIZ['phone']}</a>
          <a class="btn btn--outline btn--block" href="tel:{BIZ['phone_tel']}">{icon('phone')} Call {BIZ['phone']}</a>
        </li>
      </ul>
    </nav>"""

    return f"""<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="{rel('/', cur)}" aria-label="{BIZ['short']} — home">
      <img src="{asset('images/logo.png', cur)}" width="960" height="336" alt="{BIZ['short']} — aircon servicing, repair and installation in Singapore">
    </a>
    <ul class="main-nav">
      {mega}
      {solutions}
      {pricing}
      {blog_li}
      {areas}
    </ul>
    <div class="header-actions">
      <a class="header-phone" href="tel:{BIZ['phone_tel']}">{icon('phone')} {BIZ['phone']}</a>
      <a class="btn btn--outline" href="{BIZ['wa']}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">{icon('whatsapp')}<span class="sr-only">WhatsApp</span></a>
      <a class="btn btn--primary header-book" href="{rel('/booking/', cur)}">Book Now</a>
      <a class="btn btn--primary header-call" href="tel:{BIZ['phone_tel']}">{icon('phone')} Call Now</a>
      <button class="nav-toggle" aria-expanded="false" aria-controls="mobile-nav" aria-label="Toggle navigation">
        {icon('menu', 'icon-open')}{icon('close', 'icon-close')}
      </button>
    </div>
  </div>
  {mobile}
</header>"""


# ---------------------------------------------------------------- footer -----
def footer(pages: list[dict], cur: str) -> str:
    idx = {p["Page_ID"]: p for p in pages}
    g = nav_groups()

    def col(title: str, pids_or_paths: list, heading_id: str = "",
            link_cols: bool = False) -> str:
        items = []
        for entry in pids_or_paths:
            if isinstance(entry, tuple):
                label, path = entry
            else:
                p = idx[entry]
                label, path = p["Page_Name"], p["_path"]
            items.append(f'<li><a href="{rel(path, cur)}">{html.escape(label)}</a></li>')
        hid = f' id="{heading_id}"' if heading_id else ""
        ucls = ' class="link-columns-2"' if link_cols else ""
        return f'<div class="footer-col"><h4{hid}>{title}</h4><ul{ucls}>{"".join(items)}</ul></div>'

    brand_col = f"""<div class="footer-col footer-brand">
      <a class="brand brand--footer brand-chip" href="{rel('/', cur)}" aria-label="{BIZ['short']} — home">
        <img src="{asset('images/logo.png', cur)}" width="960" height="336" alt="{BIZ['short']} logo">
      </a>
      <p>Aircon installation, servicing &amp; repair island-wide — GST-inclusive pricing, written scope before work.</p>
      <div class="btn-row">
        <a class="btn btn--primary" href="{rel('/booking/', cur)}">Book Now</a>
        <a class="btn btn--ghost-light" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} WhatsApp</a>
      </div>
    </div>"""

    resource_ids = ["WC-PRC-01", "WC-PRC-02", "WC-BLOG-00", "WC-INFO-03",
                    "WC-INFO-04", "WC-INFO-05", "WC-INFO-06", "SUP-03"]
    # Legal links (privacy/terms/sitemap) live in the footer base bar below.
    company_ids = ["WC-INFO-01", "WC-INFO-02"]

    cols = (
        col("Services", g["servicing"] + g["repair"] + g["install"], link_cols=True)
        + col("Solutions", g["residential"] + g["commercial"], link_cols=True)
        + col("Areas We Serve", [p["Page_ID"] for p in locations(pages)], link_cols=True)
        + col("Resources", resource_ids, link_cols=True)
        + col("Company", company_ids)
    )

    return f"""<footer class="site-footer">
  <div class="container">
    <div class="footer-top">
      {brand_col}
      {cols}
    </div>
    <div class="footer-bottom">
      <div class="footer-nap">
        <span><strong>{BIZ['name']}</strong> · UEN {BIZ['uen']}</span>
        <span>{BIZ['street']}, {BIZ['country']} {BIZ['postal']}</span>
        <span><a href="tel:{BIZ['phone_tel']}">{BIZ['phone']}</a> · <a href="mailto:{BIZ['email']}">{BIZ['email']}</a></span>
        <span>ACRA-registered company (registration only — no technical certifications claimed)</span>
      </div>
      <div class="footer-legal">
        <p>© <span data-year>{TODAY[:4]}</span> {BIZ['name']}. All rights reserved. <span class="gst-note">All prices quoted are inclusive of 9% GST.</span></p>
        <p class="links">
          <a href="{rel('/privacy-policy/', cur)}">Privacy Policy</a>
          <a href="{rel('/terms-conditions/', cur)}">Terms &amp; Conditions</a>
          <a href="{rel('/sitemap/', cur)}">HTML Sitemap</a>
          <a href="{rel('/404/', cur)}">404</a>
        </p>
      </div>
    </div>
  </div>
</footer>
<a class="float-wa" href="{BIZ['wa']}" target="_blank" rel="noopener" aria-label="WhatsApp us on {BIZ['phone']}">{icon('whatsapp')}</a>"""


def shell(page: dict, pages: list[dict], body: str, schemas: list[dict],
          body_class: str = "") -> str:
    cur = page["_path"]
    return f"""<!DOCTYPE html>
<html lang="en-SG">
<head>
{head(page, schemas)}
</head>
<body class="{body_class}">
{header(pages, cur)}
<main id="main">
{body}
</main>
{footer(pages, cur)}
<script src="{asset('js/config.js', cur)}" defer></script>
<script src="{asset('js/main.js', cur)}" defer></script>
</body>
</html>
"""


# ------------------------------------------------------------ components -----
def cta_link(text: str, fallback: str, cur: str, anchor_map: dict[str, str],
             wa_fallback: bool = False) -> str:
    low = text.lower()
    if "whatsapp" in low:
        return BIZ["wa"], "target"
    # booking intent wins over substring anchor matches ("Book HDB servicing")
    if "book" in low or "quote" in low or "submit" in low or "enquir" in low:
        return rel("/booking/", cur), ""
    for anchor, url in anchor_map.items():
        if anchor and anchor.lower() in low:
            return rel(url, cur), ""
    if "price" in low or "rate card" in low or "cost" in low:
        return rel("/aircon-servicing-price/", cur), ""
    if "call" in low or "phone" in low:
        return f"tel:{BIZ['phone_tel']}", ""
    if re.search(r"guide|blog|browse|read", low):
        return rel("/blog/", cur), ""
    if re.search(r"service|scope|all our", low):
        return rel("/services/", cur), ""
    if re.search(r"about", low):
        return rel("/about-us/", cur), ""
    if re.search(r"review", low):
        return rel("/reviews/", cur), ""
    return rel(fallback, cur), ""


def anchor_map(page: dict) -> dict[str, str]:
    raw = page.get("Internal_Links_Map (anchor → URL)", "")
    out = {}
    for chunk in raw.split("|"):
        if "→" in chunk:
            a, u = chunk.split("→", 1)
            out[a.strip()] = u.strip()
    return out


def page_hero(page: dict, lead: str, show_lead: bool = True,
              first_anchor: str | None = None) -> str:
    cur = page["_path"]
    amap = anchor_map(page)
    p_cta = page["Primary_CTA"].strip() or "Book a service"
    s_cta = page["Secondary_CTA"].strip()
    p_href, _ = cta_link(p_cta, "/booking/", cur, amap)
    p_target = ' target="_blank" rel="noopener"' if "wa.me" in p_href else ""
    chips = [
        ("shield", f"Registered company · UEN {BIZ['uen']}"),
        ("tag", "GST-inclusive pricing"),
        ("clock", "Open 24/7, 7 days"),
        ("pin", "Island-wide Singapore"),
    ]
    chip_html = "".join(
        f'<span class="chip">{icon(i)}{html.escape(t)}</span>' for i, t in chips
    )
    secondary = ""
    if s_cta:
        s_fallback = f"#{first_anchor}" if first_anchor else "/services/"
        s_href, _ = cta_link(s_cta, s_fallback, cur, amap)
        s_target = ' target="_blank" rel="noopener"' if "wa.me" in s_href else ""
        secondary = f'<a class="btn btn--outline" href="{s_href}"{s_target}>{html.escape(s_cta)}</a>'
    lead_html = f'<p class="lead">{html.escape(lead)}</p>' if show_lead else ""
    eyebrow = eyebrow_for(page)
    return f"""<section class="page-hero">
  <div class="container">
    {breadcrumbs(page)}
    <div class="page-hero-inner">
      <p class="eyebrow">{eyebrow}</p>
      <h1>{html.escape(page['H1'])}</h1>
      {lead_html}
      <div class="btn-row">
        <a class="btn btn--primary btn--lg" href="{p_href}"{p_target}>{icon('calendar') if 'book' in p_cta.lower() or 'quote' in p_cta.lower() else icon('whatsapp')}{html.escape(p_cta)}</a>
        {secondary}
        <a class="btn btn--outline" href="tel:{BIZ['phone_tel']}">{icon('phone')} {BIZ['phone']}</a>
      </div>
      <div class="hero-chips">{chip_html}</div>
    </div>
  </div>
</section>"""


TYPE_EYEBROW = {
    "Homepage": BIZ["category"],
    "Company": "Company",
    "Conversion": "Book a service",
    "Trust": "Customer trust",
    "Promotion": "Offers",
    "Hub": "Aircon services",
    "Service": "Aircon service",
    "Residential": "Residential solutions",
    "Commercial": "Commercial solutions",
    "Brand": "Brand servicing",
    "Pricing": "Pricing",
    "Blog": "Guides & resources",
    "Utility": "Information",
    "Location": "Areas we serve",
}


def eyebrow_for(page: dict) -> str:
    if page["Page_ID"] == "WC-SVC-00":
        return "All services"
    if page["Page_ID"] == "WC-BLOG-00":
        return "Blog & resources"
    return TYPE_EYEBROW.get(page["Page_Type"], "W COOL AIRCON")


def breadcrumbs(page: dict) -> str:
    items = breadcrumb_items(page)
    if not items:
        return ""
    lis = []
    for i, (label, path) in enumerate(items):
        last = i == len(items) - 1
        if last or path is None:
            lis.append(f'<li><span aria-current="page">{html.escape(label)}</span></li>')
        else:
            lis.append(f'<li><a href="{rel(path, page["_path"])}">{html.escape(label)}</a></li>')
    return (f'<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>{"".join(lis)}</ol></nav>')


def related_block(page: dict, pages: list[dict]) -> str:
    cur = page["_path"]
    idx = {p["Page_ID"]: p for p in pages}
    raw = page.get("CrossLink_Rules (from this page)", "")
    seen: list[str] = []
    for m in re.finditer(r"→\s*(WC-[A-Z]+-\d+)", raw):
        pid = m.group(1)
        if pid in idx and pid != page["Page_ID"] and pid not in seen:
            seen.append(pid)
    if not seen:
        amap = anchor_map(page)
        links = list(amap.items())[:6]
        if not links:
            return ""
        inner = "".join(
            f'<a href="{rel(u, cur)}">{html.escape(a)}</a>' for a, u in links
        )
        return (f'<div class="container"><div class="related"><h3>Related reading</h3>'
                f'<div class="link-list">{inner}</div></div></div>')
    shown = seen[:6]
    inner = "".join(
        f'<a href="{rel(idx[pid]["_path"], cur)}">{html.escape(idx[pid]["Page_Name"])}</a>'
        for pid in shown
    )
    heading = "Related services" if any(
        idx[pid]["Page_Type"] in ("Service", "Residential", "Commercial", "Brand")
        for pid in shown) else "Related pages"
    return (f'<div class="container"><div class="related"><h3>{heading}</h3>'
            f'<div class="link-list">{inner}</div></div></div>')


def cta_band(page: dict, first_anchor: str | None = None) -> str:
    cur = page["_path"]
    amap = anchor_map(page)
    p_cta = page["Primary_CTA"].strip() or "Book a service"
    s_cta = page["Secondary_CTA"].strip()
    p_href, _ = cta_link(p_cta, "/booking/", cur, amap)
    p_target = ' target="_blank" rel="noopener"' if "wa.me" in p_href else ""
    secondary = ""
    if s_cta:
        s_fallback = f"#{first_anchor}" if first_anchor else "/services/"
        s_href, _ = cta_link(s_cta, s_fallback, cur, amap)
        s_target = ' target="_blank" rel="noopener"' if "wa.me" in s_href else ""
        secondary = f'<a class="btn btn--ghost-light" href="{s_href}"{s_target}>{html.escape(s_cta)}</a>'
    # The 4-field form sits in this band on every page; pages that already own
    # a form in their body (contact, booking) or confirmation keep text+buttons.
    show_form = cur not in ("/contact-us/", "/booking/", "/thank-you/")
    if show_form:
        inner_cls = "cta-inner"
        form_html = f'<div class="cta-form">{enquiry_form(cur, "Request a quote")}</div>'
    else:
        inner_cls = "cta-inner cta-inner--solo"
        form_html = ""
    return f"""<section class="cta-band">
  <div class="container">
    <div class="{inner_cls}">
      <div class="cta-copy">
        <p class="eyebrow">Ready when you are</p>
        <h2>Get your aircon sorted today</h2>
        <p>Diagnose first, price in writing, GST-inclusive — then we fix the cause. Reply within 1 hour (max), open 24/7 across Singapore.</p>
        <div class="btn-row">
          <a class="btn btn--primary btn--lg" href="{p_href}"{p_target}>{html.escape(p_cta)}</a>
          {secondary}
          <a class="btn btn--ghost-light btn--lg" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} {BIZ['phone']}</a>
        </div>
      </div>
      {form_html}
    </div>
  </div>
</section>"""


# ------------------------------------------------------- brand marquee -------
BRAND_LOGOS = [
    ("daikin", "Daikin", "logo--daikin", 153, 33),
    ("mitsubishi", "Mitsubishi", "logo--mitsubishi", 25, 22),
    ("toshiba", "Toshiba", "logo--toshiba", 25, 5),
    ("panasonic", "Panasonic", "logo--panasonic", 25, 5),
    ("fujitsu", "Fujitsu", "logo--fujitsu", 25, 19),
    ("midea", "Midea", "logo--midea", 1402, 1245),
]


def brand_marquee(cur: str) -> str:
    """Slim running slider of original brand logos (transparent SVG)."""
    def imgs(dup: bool) -> str:
        out = []
        for slug, name, cls, w, h in BRAND_LOGOS:
            alt = ' alt="" aria-hidden="true"' if dup else f' alt="{name}"'
            out.append(
                f'<img class="{cls}" src="{asset(f"images/brands/{slug}.svg", cur)}" '
                f'width="{w}" height="{h}"{alt} loading="lazy" decoding="async">'
            )
        return "".join(out)

    return (f'<div class="brand-marquee" role="group" aria-label="Brands we service and install">'
            f'<div class="brand-marquee__track">{imgs(False)}{imgs(True)}</div></div>')


# ------------------------------------------------------------ home page ------
def home_body(page: dict, pages: list[dict], content_html: str,
              faqs: list[tuple[str, str]]) -> str:
    cur = page["_path"]
    idx = {p["Page_ID"]: p for p in pages}

    def u(pid: str) -> str:
        return rel(idx[pid]["_path"], cur)

    def a(pid: str) -> str:
        return html.escape(idx[pid]["Page_Name"])

    intro = re.search(r"##[^#].*?\n(.+?)\n", page["PAGE_CONTENT_FULL"], re.S)
    lead = intro.group(1).strip() if intro else page["Meta_Description"]
    lead = clean_copy(lead)

    # What we do — links straight from the CSV copy
    what_block = re.search(r"## What We Do\n(.+?)(?:\n\n## )", page["PAGE_CONTENT_FULL"], re.S)
    what_html = ""
    if what_block:
        what_html = inline(clean_copy(what_block.group(1).strip()), cur)
        what_html = re.sub(r"</a>\s*·\s*<a", "</a><a", what_html)
        what_html = re.sub(r"^\s*·\s*", "", what_html)
        what_html = re.sub(r"\s*·\s*$", "", what_html)

    # Why customers choose us
    why_block = re.search(r"## Why Customers Choose Us\n(.+?)(?:\n\n## )",
                          page["PAGE_CONTENT_FULL"], re.S)
    why_items = ""
    if why_block:
        for line in why_block.group(1).strip().split("\n"):
            line = line.strip().lstrip("- ")
            m = re.match(r"\*\*(.+?)\*\*\s*—\s*(.+)", line)
            if m:
                why_items += (f'<li><span class="tick">{icon("check")}</span>'
                              f'<div><strong>{inline(m.group(1), cur)}</strong>'
                              f'<span>{inline(m.group(2), cur)}</span></div></li>')
            elif line:
                why_items += (f'<li><span class="tick">{icon("check")}</span>'
                              f'<div><span>{inline(line, cur)}</span></div></li>')

    # Who we serve
    serve = [
        ("WC-RES-01", "home", "HDB flats", "Space-tight kitchens and bedrooms — units mounted and piped to HDB rules."),
        ("WC-RES-02", "building", "Condominiums", "MCST coordination handled, tenant-friendly scheduling."),
        ("WC-RES-03", "layers", "Landed homes", "Whole-home systems, multi-unit servicing in one visit."),
        ("WC-COM-01", "briefcase", "Offices & businesses", "Retail, F&B, clinics and offices on scheduled contracts."),
    ]
    serve_cards = "".join(
        f"""<a class="card" href="{u(pid)}">
          <span class="card-icon">{icon(ic)}</span>
          <h3>{html.escape(title)}</h3>
          <p>{html.escape(desc)}</p>
          <span class="link-arrow">Learn more {icon('arrow')}</span>
        </a>""" for pid, ic, title, desc in serve
    )

    # FAQ from CSV copy
    faq_html = render_faq(faqs, cur) if faqs else ""

    faq_schema_tag = ""
    if faqs:
        faq_schema_tag = (f'<script type="application/ld+json">'
                          f'{json.dumps(faq_schema(faqs), ensure_ascii=False)}</script>')

    body = f"""<section class="home-hero">
  <div class="container">
    <div class="home-hero-grid">
      <div>
        <p class="eyebrow">Singapore · {BIZ['category']}</p>
        <h1>{html.escape(page['H1'])}</h1>
        <p class="lead">{html.escape(lead)}</p>
        <div class="btn-row">
          <a class="btn btn--primary btn--lg" href="{rel('/booking/', cur)}">{icon('calendar')} Book your service</a>
          <a class="btn btn--navy btn--lg" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} WhatsApp {BIZ['phone']}</a>
        </div>
        <div class="trust-strip">
          <span class="trust-item">{icon('shield')} Registered company · UEN {BIZ['uen']}</span>
          <span class="trust-item">{icon('tag')} GST-inclusive pricing</span>
          <span class="trust-item">{icon('clock')} Open 24/7, 7 days</span>
          <span class="trust-item">{icon('pin')} Island-wide coverage</span>
        </div>
      </div>
      <div class="hero-media">
        <img src="{asset('images/hero-technician.jpg', cur)}" width="1536" height="1024"
             alt="W COOL AIRCON technician servicing a wall-mounted air conditioner in a Singapore home"
             fetchpriority="high" decoding="async">
        <div class="hero-badge">
          <strong><span class="dot"></span>Reply within 1 hour</strong>
          <span>Written scope before any work · no diagnosis fee · no cancellation fee</span>
        </div>
        <div class="hero-badge hero-badge--top">
          <strong><span class="dot"></span>All brands serviced</strong>
          <span>Daikin · Mitsubishi · Toshiba · Panasonic · Fujitsu · Midea</span>
        </div>
      </div>
    </div>
  </div>
</section>

{brand_marquee(cur)}

<section class="section section--light" id="services">
  <div class="container">
    <div class="sec-head split-head">
      <div>
        <p class="eyebrow">What we do</p>
        <h2>Every aircon job, handled by one honest team</h2>
      </div>
      <a class="link-arrow" href="{rel('/services/', cur)}">All services {icon('arrow')}</a>
    </div>
    <div class="link-list">{what_html}</div>
  </div>
</section>

<section class="section section--navy" id="why-us">
  <div class="container">
    <div class="media-block">
      <div class="media-block__text">
        <p class="eyebrow">Why customers choose us</p>
        <h2>Transparency first — then the tools</h2>
        <ul class="value-list">{why_items}</ul>
        <div class="btn-row" style="margin-top:1.75rem">
          <a class="btn btn--primary" href="{rel('/about-us/', cur)}">About W COOL AIRCON</a>
          <a class="btn btn--ghost-light" href="{rel('/reviews/', cur)}">Customer reviews</a>
        </div>
      </div>
      <img src="{asset('images/diagnosis.jpg', cur)}" width="1536" height="1024" loading="lazy" decoding="async"
           alt="Technician diagnosing an air conditioner condenser with pressure gauges">
    </div>
  </div>
</section>

<section class="section" id="pricing">
  <div class="container">
    <div class="sec-head center">
      <p class="eyebrow">Pricing snapshot</p>
      <h2>Published prices. GST included. No surprise add-ons.</h2>
      <p class="section-intro">Every figure below is inclusive of 9% GST and confirmed in writing before any work starts.</p>
    </div>
    <div class="price-strip">
      <div class="price-cell"><span class="amount">S$<em>42</em></span><span class="label">General servicing · 1 unit</span></div>
      <div class="price-cell"><span class="amount">S$<em>88</em></span><span class="label">Chemical wash · wall unit</span></div>
      <div class="price-cell"><span class="amount">S$<em>128</em></span><span class="label">Chemical overhaul · from / unit</span></div>
      <div class="price-cell"><span class="amount">S$<em>85</em></span><span class="label">Gas top-up incl. leak check</span></div>
      <div class="price-cell"><span class="amount">S$<em>980</em></span><span class="label">Installation · System 1 (labour)</span></div>
    </div>
    <p class="price-note">Multi-unit savings from 2 units · annual plans from S$150/yr · <a href="{rel('/aircon-servicing-price/', cur)}">see the full rate card</a></p>
    <div class="btn-row" style="justify-content:center;margin-top:1.5rem">
      <a class="btn btn--primary" href="{rel('/aircon-servicing-price/', cur)}">View full rate card</a>
      <a class="btn btn--outline" href="{rel('/aircon-installation-cost-singapore/', cur)}">Installation cost guide</a>
    </div>
  </div>
</section>

<section class="section section--light" id="who-we-serve">
  <div class="container">
    <div class="sec-head">
      <p class="eyebrow">Who we serve</p>
      <h2>For HDB, condos, landed homes &amp; businesses</h2>
      <p class="section-intro">Same standards across every property type — scoped, priced and documented the same way.</p>
    </div>
    <div class="card-grid card-grid--4">{serve_cards}</div>
  </div>
</section>

<section class="section" id="process">
  <div class="container">
    <div class="sec-head">
      <p class="eyebrow">How our service works</p>
      <h2>Book → diagnose → fix → follow-up</h2>
      <p class="section-intro">A four-step process with nothing hidden between the steps.</p>
    </div>
    <div class="steps">
      <div class="step"><h3>Book</h3><p>WhatsApp, phone or the booking form — pick a slot that suits you, 24/7 including weekends.</p></div>
      <div class="step"><h3>Diagnose</h3><p>We find the cause before quoting the fix. Diagnosis comes first; the price goes in writing.</p></div>
      <div class="step"><h3>Fix</h3><p>Approved work is carried out with GST-inclusive pricing and no unrequested add-ons.</p></div>
      <div class="step"><h3>Follow-up</h3><p>Post-work testing plus a findings report: what was done and what to watch next.</p></div>
    </div>
  </div>
</section>

<section class="section section--light" id="guides">
  <div class="container">
    <div class="media-block media-block--reverse">
      <div class="media-block__text">
        <p class="eyebrow">Straight answers, not sales pitches</p>
        <h2>Guides written by working technicians</h2>
        <p>Our <a href="{rel('/blog/', cur)}">guides</a> explain what to check before calling, what services actually include, and what things cost in Singapore. Not sure what you need? <a href="{rel('/aircon-troubleshooting-singapore/', cur)}">Troubleshoot first</a> or just message us.</p>
        <div class="btn-row">
          <a class="btn btn--navy" href="{rel('/blog/', cur)}">Browse guides</a>
          <a class="btn btn--outline" href="{rel('/aircon-servicing-singapore/', cur)}">Servicing scope</a>
        </div>
      </div>
      <img src="{asset('images/chemical-wash.jpg', cur)}" width="1536" height="1024" loading="lazy" decoding="async"
           alt="Close-up of an air conditioner evaporator coil being deep cleaned with chemical wash foam">
    </div>
  </div>
</section>

{f'''<section class="section" id="faq">
  <div class="container">
    <div class="sec-head center">
      <p class="eyebrow">FAQ</p>
      <h2>Frequently asked questions</h2>
    </div>
    <div class="container-narrow">{faq_html}</div>
  </div>
</section>''' if faq_html else ''}

{cta_band(page)}
{faq_schema_tag}"""
    return body


def show_lead_for(page: dict) -> bool:
    """Hero lead = meta description, unless it duplicates the first paragraph."""
    lead = page["Meta_Description"].strip()
    first_para = re.search(r"##[^#].*?\n(.+?)\n", page["PAGE_CONTENT_FULL"], re.S)
    if first_para:
        a = set(_norm(lead).split())
        b = set(_norm(clean_copy(first_para.group(1))).split())
        if a and b and len(a & b) / max(1, len(a)) > 0.75:
            return False
    return True


def inject_mid_cta(content_html: str, page: dict, cur: str,
                   first_anchor: str | None) -> str:
    """Long pages get a mid-article CTA placed just before the FAQ accordion."""
    if len(page["PAGE_CONTENT_FULL"]) <= 2600:
        return content_html
    amap = anchor_map(page)
    p_cta = page["Primary_CTA"].strip() or "Book a service"
    p_href, _ = cta_link(p_cta, "/booking/", cur, amap)
    p_target = ' target="_blank" rel="noopener"' if "wa.me" in p_href else ""
    mid = f"""<div class="inline-cta">
      <div>
        <h3>Need this sorted this week?</h3>
        <p>{html.escape(p_cta)} — written scope before work, GST-inclusive, reply within 1 hour (max).</p>
      </div>
      <div class="btn-row">
        <a class="btn btn--primary" href="{p_href}"{p_target}>{html.escape(p_cta)}</a>
        <a class="btn btn--ghost-light" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} {BIZ['phone']}</a>
      </div>
    </div>"""
    pos = content_html.rfind('<div class="faq"')
    if pos <= 0:
        pos = content_html.rfind("<h2 ")
    if pos > 0:
        return content_html[:pos] + mid + "\n" + content_html[pos:]
    return content_html + "\n" + mid


# ---------------------------------------------------------- inner pages ------
def inner_body(page: dict, pages: list[dict], content_html: str,
               faqs: list[tuple[str, str]]) -> str:
    cur = page["_path"]
    pid = page["Page_ID"]
    fa_m = re.search(r'<h2 id="([^"]+)"', content_html)
    first_anchor = fa_m.group(1) if fa_m else None

    # hero lead: meta description, unless it duplicates the first paragraph
    lead = page["Meta_Description"].strip()
    show_lead = show_lead_for(page)

    body_html = inject_mid_cta(content_html, page, cur, first_anchor)

    prose_cls = "prose prose--wide" if any(
        t in content_html for t in ("table-scroll",)) else "prose"

    extra = ""
    if pid == "WC-BLOG-00":
        extra = ('<div class="placeholder-note">Individual guide articles are being '
                 'published from a separate content workbook — category hubs and '
                 'cross-links are live, article pages follow.</div>')

    body = f"""{page_hero(page, lead, show_lead, first_anchor)}
<section class="content-wrap">
  <div class="container">
    <article class="{prose_cls}">
      {extra}
      {body_html}
    </article>
  </div>
</section>
{related_block(page, pages)}
{cta_band(page, first_anchor)}"""
    return body


# -------------------------------------------------------- booking/contact ----
FORM_SERVICES = [
    "Aircon servicing", "Aircon maintenance plan", "Chemical wash",
    "Chemical overhaul", "Aircon repair / troubleshooting", "Gas top-up",
    "Gas leak detection & repair", "Water leakage repair", "Aircon installation",
    "Aircon replacement", "Piping installation", "Parts replacement",
    "Condenser cleaning", "Commercial maintenance contract", "Other / not sure",
]


def enquiry_form(cur: str, title: str = "Request a quote") -> str:
    opts = "".join(
        f'<option value="{html.escape(s, quote=True)}">{html.escape(s)}</option>'
        for s in FORM_SERVICES
    )
    return f"""<form class="form-card form-grid" data-enquiry-form novalidate aria-label="{html.escape(title)}">
  <h3>{html.escape(title)}</h3>
  <div class="field">
    <label for="f-name-{_slug(cur)}">Name <span class="req" aria-hidden="true">*</span></label>
    <input id="f-name-{_slug(cur)}" name="name" type="text" autocomplete="name" required placeholder="Your full name">
    <span class="error-msg">Please enter your name.</span>
  </div>
  <div class="field">
    <label for="f-phone-{_slug(cur)}">Phone number <span class="req" aria-hidden="true">*</span></label>
    <input id="f-phone-{_slug(cur)}" name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="e.g. 9123 4567">
    <span class="error-msg">Please enter a valid phone number.</span>
  </div>
  <div class="field">
    <label for="f-service-{_slug(cur)}">Service type <span class="req" aria-hidden="true">*</span></label>
    <select id="f-service-{_slug(cur)}" name="service" required>
      <option value="">Select a service</option>
      {opts}
    </select>
    <span class="error-msg">Please choose a service type.</span>
  </div>
  <div class="field">
    <label for="f-desc-{_slug(cur)}">Description <span class="req" aria-hidden="true">*</span></label>
    <textarea id="f-desc-{_slug(cur)}" name="description" required placeholder="Property type, number of units, symptoms, preferred timing…"></textarea>
    <span class="error-msg">Please tell us what you need.</span>
  </div>
  <button class="btn btn--primary btn--lg btn--block" type="submit">Send my request</button>
  <p class="form-status" role="status" aria-live="polite"></p>
  <p class="form-note">Four fields only — no email required. Without an online endpoint configured, your details are handed to WhatsApp (a real message). Prefer to talk? Call <a href="tel:{BIZ['phone_tel']}">{BIZ['phone']}</a>.</p>
</form>"""


def with_form(page: dict, pages: list[dict], content_html: str,
              faqs: list[tuple[str, str]]) -> str:
    """Contact / booking pages: content + the strict 4-field form."""
    cur = page["_path"]
    base = inner_body(page, pages, content_html, faqs)
    form = f"""
<section class="section section--light" id="enquiry">
  <div class="container">
    <div class="media-block">
      <div class="media-block__text">
        <p class="eyebrow">Enquiry form</p>
        <h2>Tell us what you need — 4 fields, nothing more</h2>
        <p>Name, phone number, service type and a short description. We reply within 1 hour (max), 24/7 including weekends.</p>
        <div class="btn-row">
          <a class="btn btn--navy" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} WhatsApp instead</a>
          <a class="btn btn--outline" href="tel:{BIZ['phone_tel']}">{icon('phone')} {BIZ['phone']}</a>
        </div>
      </div>
      {enquiry_form(cur, 'Request a quote')}
    </div>
  </div>
</section>"""
    # insert before the final CTA band
    marker = '<section class="cta-band">'
    idx = base.rfind(marker)
    if idx > 0:
        return base[:idx] + form + "\n" + base[idx:]
    return base + form


# ------------------------------------------------------------ blog hub -------
def blog_body(page: dict, pages: list[dict], content_html: str,
              faqs: list[tuple[str, str]]) -> str:
    cur = page["_path"]
    base = inner_body(page, pages, content_html, faqs)
    # Category cards derived from H2 outline (Troubleshooting, Maintenance,
    # Pricing explainers, Buying & sizing, Seasonal care, Brand guides)
    cats = [c.strip() for c in page["H2_Outline"].split("|") if c.strip()]
    icons = ["wrench", "clock", "tag", "gauge", "snow", "book"]
    cards = ""
    for i, c in enumerate(cats):
        cards += f"""<div class="blog-cat">
          <span class="card-icon">{icon(icons[i % len(icons)])}</span>
          <h3>{html.escape(c)}</h3>
          <p style="font-size:.9rem;margin:0">Article pages publish from the separate blog workbook; cross-links and categories are already wired.</p>
        </div>"""
    block = f"""
<section class="section section--light" id="categories">
  <div class="container">
    <div class="sec-head">
      <p class="eyebrow">Browse by topic</p>
      <h2>Guide categories</h2>
    </div>
    <div class="blog-cats">{cards}</div>
  </div>
</section>"""
    marker = '<section class="cta-band">'
    idx = base.rfind(marker)
    if idx > 0:
        return base[:idx] + block + "\n" + base[idx:]
    return base + block


# --------------------------------------------------------- utility pages -----
def linkify_directory(content_html: str) -> str:
    """HTML Sitemap page: paragraphs that are pure link lists become pill rows."""
    def repl(m: "re.Match[str]") -> str:
        inner = m.group(1)
        if "<a " not in inner:
            return m.group(0)
        # only turn it into pills when the paragraph is nothing but links
        leftover = re.sub(r"<a\b[^>]*>.*?</a>", "", inner, flags=re.S)
        if re.sub(r"[\s\u00b7]", "", leftover):
            return m.group(0)
        pills = re.sub(r"\s*\u00b7\s*", "", inner)
        return f'<div class="link-list">{pills}</div>'

    return re.sub(r"<p>(.*?)</p>", repl, content_html, flags=re.S)


# ------------------------------------------------------------ assembly -------
def build() -> None:
    if not CSV_PATH.exists():
        sys.exit(f"CSV not found: {CSV_PATH}")
    pages = load_pages()
    by_id = {p["Page_ID"]: p for p in pages}
    written: list[dict] = []

    for page in pages:
        pid = page["Page_ID"]
        cur = page["_path"]
        content_html, faqs = render_markdown(page["PAGE_CONTENT_FULL"], cur, _norm(page["H1"]))

        if pid == "WC-HOME-01":
            body = home_body(page, pages, content_html, faqs)
            cls = "page-home"
        elif pid == "SUP-03":
            body = inner_body(page, pages, linkify_directory(content_html), faqs)
            cls = "page-sitemap"
        elif pid in ("WC-INFO-02", "WC-INFO-03"):
            body = with_form(page, pages, content_html, faqs)
            cls = "page-form"
        elif pid == "WC-BLOG-00":
            body = blog_body(page, pages, content_html, faqs)
            cls = "page-blog"
        else:
            body = inner_body(page, pages, content_html, faqs)
            cls = "page-inner"

        schemas = build_schemas(page, faqs)
        doc = shell(page, pages, body, schemas, cls)
        doc = doc.replace(
            "<main id=\"main\">",
            f"<!-- Page_ID: {pid} · Status: {page['Page_Status']} · "
            f"Priority: {page['Publish_Priority']} · Phase: {page['Phase']} -->\n<main id=\"main\">",
            1,
        )

        if cur == "/":
            out = DOCS / "index.html"
        else:
            out = DOCS / cur.strip("/") / "index.html"
        out.parent.mkdir(parents=True, exist_ok=True)
        out.write_text(doc, encoding="utf-8")
        written.append(page)

    # 404 (GitHub Pages requires docs/404.html)
    build_404(pages)
    build_sitemap(written)
    build_robots()
    build_config()

    print(f"Built {len(written)} pages → {DOCS}")


def build_404(pages: list[dict]) -> None:
    cur = "/"
    body = f"""<section class="page-hero">
  <div class="container">
    <div class="page-hero-inner">
      <p class="eyebrow">Error 404</p>
      <h1>We can't find that page</h1>
      <p class="lead">The link may be old or mistyped. Try one of these instead — or tell us what you were looking for.</p>
      <div class="btn-row">
        <a class="btn btn--primary btn--lg" href="index.html">{icon('home')} Go to homepage</a>
        <a class="btn btn--navy btn--lg" href="booking/index.html">{icon('calendar')} Book a service</a>
        <a class="btn btn--outline btn--lg" href="{BIZ['wa']}" target="_blank" rel="noopener">{icon('whatsapp')} WhatsApp us</a>
      </div>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="sec-head center">
      <p class="eyebrow">Popular links</p>
      <h2>Popular destinations</h2>
    </div>
    <div class="link-list" style="justify-content:center">
      <a href="aircon-servicing-singapore/index.html">Aircon servicing</a>
      <a href="aircon-servicing-price/index.html">Rate card</a>
      <a href="aircon-repair-singapore/index.html">Aircon repair</a>
      <a href="aircon-installation-singapore/index.html">Aircon installation</a>
      <a href="services/index.html">All services</a>
      <a href="blog/index.html">Guides</a>
      <a href="contact-us/index.html">Contact us</a>
    </div>
  </div>
</section>"""
    page = {
        "Page_ID": "SUP-04", "SEO_Title": "Page Not Found | W COOL AIRCON",
        "Meta_Description": "The page you requested does not exist. Return to the W COOL AIRCON homepage or book an aircon service in Singapore.",
        "_path": "/", "H1": "We Can't Find That Page", "Page_Name": "404",
        "Schema": "—",
    }
    schemas = [{"@context": "https://schema.org", "@type": "WebPage",
                "name": page["SEO_Title"]}]
    doc = shell(page, pages, body, schemas, "page-404")
    doc = doc.replace('<meta charset="utf-8">',
                      '<meta charset="utf-8">\n<meta name="robots" content="noindex">', 1)
    # 404 is served at arbitrary depths → use depth-1 relative assets
    doc = doc.replace('href="../assets/', 'href="assets/').replace('src="../assets/',
                                                                   'src="assets/')
    doc = doc.replace('href="../index.html"', 'href="index.html"')
    doc = re.sub(r'href="\.\./(?!assets)([^"]*)"', r'href="\1"', doc)
    (DOCS / "404.html").write_text(doc, encoding="utf-8")


def build_sitemap(pages: list[dict]) -> None:
    urls = []
    for p in pages:
        if p["Page_ID"] in ("SUP-04",):
            continue
        loc = SITE_URL + p["_path"]
        priority = {"P1": "1.0", "P2": "0.9", "P3": "0.7",
                    "P4": "0.6", "P5": "0.4"}.get(p["Publish_Priority"], "0.6")
        changefreq = "weekly" if p["Publish_Priority"] in ("P1", "P2") else "monthly"
        urls.append(
            f"  <url>\n    <loc>{loc}</loc>\n    <lastmod>{TODAY}</lastmod>\n"
            f"    <changefreq>{changefreq}</changefreq>\n    <priority>{priority}</priority>\n  </url>"
        )
    xml = ('<?xml version="1.0" encoding="UTF-8"?>\n'
           '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
           + "\n".join(urls) + "\n</urlset>\n")
    (DOCS / "sitemap.xml").write_text(xml, encoding="utf-8")


def build_robots() -> None:
    txt = (f"User-agent: *\nAllow: /\n"
           f"Disallow: /thank-you/\n\n"
           f"Sitemap: {SITE_URL}/sitemap.xml\n")
    (DOCS / "robots.txt").write_text(txt, encoding="utf-8")


def build_config() -> None:
    (DOCS / "assets" / "js" / "config.js").write_text(
        """/* W COOL AIRCON — runtime configuration
   Set FORM_ENDPOINT to a real HTTPS endpoint that accepts JSON POSTs
   (name, phone, service, description) to enable direct form submission.
   Leave empty ('') to hand every enquiry to WhatsApp instead — the form
   never shows a fake success message. */
window.WCOOL_CONFIG = {
  FORM_ENDPOINT: ''
};
""", encoding="utf-8")


if __name__ == "__main__":
    build()
