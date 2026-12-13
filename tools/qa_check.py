#!/usr/bin/env python3
"""Static site QA: headings, meta, JSON-LD, internal links, asset references."""
from __future__ import annotations

import json
import re
import sys
from html.parser import HTMLParser
from pathlib import Path

DOCS = Path(__file__).resolve().parent.parent / "docs"
SITE = "https://wcoolaircon.com"

known_pending_prefixes = ("/blog/",)  # posts come from the separate blog workbook


class Checker(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.h1 = 0
        self.titles = 0
        self.title_text = ""
        self.meta_desc = 0
        self.canonical = 0
        self.links: list[str] = []
        self.imgs: list[list[str | None]] = []
        self.jsonld: list[str] = []
        self._in_title = False
        self.labels: list[str] = []
        self._for: list[str] = []
        self.inputs: list[str] = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "h1":
            self.h1 += 1
        elif tag == "title":
            self.titles += 1
            self._in_title = True
        elif tag == "meta":
            if a.get("name") == "description":
                self.meta_desc += 1
        elif tag == "link" and a.get("rel") == "canonical":
            self.canonical += 1
        elif tag == "a" and a.get("href"):
            self.links.append(a["href"])
        elif tag == "img":
            self.imgs.append([a.get("src"), a.get("alt"), a.get("aria-hidden")])
        elif tag == "script" and a.get("type") == "application/ld+json":
            self.jsonld.append("")  # placeholder; content collected via data
        elif tag == "label" and a.get("for"):
            self._for.append(a["for"])
        elif tag in ("input", "select", "textarea") and a.get("id"):
            self.inputs.append(a["id"])

    def handle_data(self, data):
        if self._in_title:
            self.title_text += data

    def handle_endtag(self, tag):
        if tag == "title":
            self._in_title = False


def check() -> int:
    errors: list[str] = []
    warnings: list[str] = []
    pending: set[str] = set()
    pages = sorted(DOCS.rglob("*.html"))
    if not pages:
        print("no pages found")
        return 1

    for page in pages:
        text = page.read_text(encoding="utf-8")
        rel_path = "/" + str(page.relative_to(DOCS)).replace("\\", "/")
        if rel_path.endswith("/index.html"):
            rel_path = rel_path[: -len("index.html")]
        if rel_path == "/404.html":
            rel_path = "/404/"

        c = Checker()
        c.feed(text)

        if c.h1 != 1:
            errors.append(f"{rel_path}: expected exactly 1 <h1>, found {c.h1}")
        if c.titles != 1 or not c.title_text.strip():
            errors.append(f"{rel_path}: missing <title>")
        if c.meta_desc != 1:
            errors.append(f"{rel_path}: missing meta description ({c.meta_desc})")
        if c.canonical != 1 and page.name != "404.html":
            errors.append(f"{rel_path}: missing canonical")
        for img in c.imgs:
            src, alt, hidden = img[0], img[1], (img[2] if len(img) > 2 else None)
            # decorative duplicates (aria-hidden) may carry an empty alt
            if not alt and hidden != "true":
                errors.append(f"{rel_path}: image without alt: {src}")
        # json-ld validity
        for m in re.finditer(r'<script type="application/ld\+json">(.*?)</script>', text, re.S):
            try:
                json.loads(m.group(1))
            except Exception as e:  # noqa: BLE001
                errors.append(f"{rel_path}: invalid JSON-LD ({e})")
        # form fields (only on pages with enquiry forms)
        if "data-enquiry-form" in text:
            ids = set(c.inputs)
            labels = set(c._for)
            if labels - ids:
                errors.append(f"{rel_path}: labels without matching field: {labels - ids}")
            names = set(re.findall(r'name="(name|phone|service|description)"', text))
            if names != {"name", "phone", "service", "description"}:
                errors.append(f"{rel_path}: form fields are {sorted(names)} — must be exactly 4")
            banned = re.findall(r'name="(email|company|address|budget|file)"', text)
            if banned:
                errors.append(f"{rel_path}: banned form field(s): {banned}")

        # internal links + assets
        for href in c.links + re.findall(r'(?:href|src)="([^"]+)"', text):
            if href.startswith(("mailto:", "tel:", "#", "data:")):
                continue
            if href.startswith(("http://", "https://")):
                if not href.startswith(SITE):
                    continue  # external (WhatsApp, Google profile, wa.me…)
                rel_path_target = href[len(SITE):] or "/"
                candidate = DOCS / rel_path_target.lstrip("/")
                if candidate.is_dir():
                    candidate = candidate / "index.html"
                if candidate.exists():
                    continue
                if "blog/" in rel_path_target:
                    pending.add(rel_path_target)
                else:
                    warnings.append(f"{rel_path}: dead internal link {href}")
                continue
            # relative
            clean = href.split("#")[0].split("?")[0]
            if not clean:
                continue
            target = (page.parent / clean).resolve()
            if target.is_dir():
                target = target / "index.html"
            if target.exists():
                continue
            try:
                shown = "/" + str(target.relative_to(DOCS.resolve()))
            except ValueError:
                shown = clean
            if "blog/" in shown:
                pending.add(shown)
            else:
                warnings.append(f"{rel_path}: broken relative link {href}")

        # noindex rules
        if page.name == "404.html" and "noindex" not in text:
            errors.append(f"{rel_path}: 404 must be noindex")
        if rel_path == "/thank-you/" and "noindex" not in text:
            errors.append(f"{rel_path}: thank-you page must be noindex")

    # sitemap coverage
    sm = (DOCS / "sitemap.xml").read_text(encoding="utf-8")
    locs = set(re.findall(r"<loc>(.*?)</loc>", sm))
    expected = set()
    for page in pages:
        if page.name == "404.html":
            continue
        rel_path = "/" + str(page.relative_to(DOCS)).replace("\\", "/")
        if rel_path.endswith("/index.html"):
            rel_path = rel_path[: -len("index.html")]
        if rel_path in ("/thank-you/", "/404/"):
            continue
        expected.add(SITE + (rel_path if rel_path != "/" else "/"))
    missing = expected - locs
    if missing:
        warnings.append(f"sitemap missing: {sorted(missing)}")

    print(f"Pages checked : {len(pages)}")
    print(f"Errors        : {len(errors)}")
    print(f"Warnings      : {len(warnings)}")
    print(f"Pending links : {len(pending)} (blog posts from the separate workbook)")
    for u in sorted(pending):
        print("  PENDING  ", u)
    for e in errors[:40]:
        print("  ERROR  ", e)
    for w in warnings[:40]:
        print("  WARN   ", w)
    return 1 if errors else 0


if __name__ == "__main__":
    sys.exit(check())
