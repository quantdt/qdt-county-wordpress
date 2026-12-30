"""Crawl the running WordPress site into a static copy.

Usage: python tools/crawl.py --origin http://127.0.0.1:9400 --base /qdt-county-wordpress --out _site

The crawler follows each link to a page of the same site, and gets the styles,
scripts, fonts and images that the pages use. It changes each address of the
running site to the base path of the static host. A county can use the same
crawler for its standby site (implementation plan, section 8.4).
"""
from __future__ import annotations

import argparse
import html
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from collections import deque
from html.parser import HTMLParser
from pathlib import Path

SKIP = re.compile(r"^/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed|comments|wp-cron\.php|author/|\?)|/feed/?$|/embed/?$")
ASSET_EXT = re.compile(r"\.(css|js|mjs|woff2?|ttf|svg|png|jpe?g|gif|webp|ico|json|wasm)$", re.I)


class Links(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.found: list[str] = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        for key in ("href", "src", "data-src"):
            if a.get(key):
                self.found.append(a[key])
        for key in ("srcset", "imagesrcset"):
            if a.get(key):
                self.found += [part.strip().split(" ")[0] for part in a[key].split(",") if part.strip()]


def css_urls(text: str) -> list[str]:
    return [m.group(2) for m in re.finditer(r"url\(\s*(['\"]?)([^'\")]+)\1\s*\)", text)]


def local_path(out: Path, path: str, is_html: bool) -> Path:
    path = urllib.parse.unquote(path)
    if is_html:
        return out / path.strip("/") / "index.html" if path.strip("/") else out / "index.html"
    return out / path.lstrip("/")


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--origin", default="http://127.0.0.1:9400")
    ap.add_argument("--base", default="/qdt-county-wordpress")
    ap.add_argument("--out", default="_site")
    ap.add_argument("--start", nargs="*", default=["/", "/site-search/"])
    args = ap.parse_args()
    origin = args.origin.rstrip("/")
    base = "/" + args.base.strip("/") if args.base.strip("/") else ""
    out = Path(args.out)
    host = urllib.parse.urlsplit(origin).netloc

    def rewrite(text: str) -> str:
        text = text.replace(origin + "/", base + "/").replace(origin, base or "/")
        esc = origin.replace("/", "\\/")
        text = text.replace(esc + "\\/", (base + "/").replace("/", "\\/")).replace(esc, (base or "/").replace("/", "\\/"))
        return text.replace("//" + host + "/", base + "/")

    # Start from the pages in the WordPress sitemap, so that pages with no link are in the copy too.
    starts = list(args.start)
    sitemaps = deque(["/wp-sitemap.xml"])
    while sitemaps:
        sm = sitemaps.popleft()
        try:
            with urllib.request.urlopen(origin + sm, timeout=60) as r:
                xml = r.read().decode("utf-8", errors="replace")
        except urllib.error.URLError:
            continue
        for loc in re.findall(r"<loc>([^<]+)</loc>", xml):
            p = urllib.parse.urlsplit(html.unescape(loc)).path
            if p.endswith(".xml"):
                sitemaps.append(p)
            elif not SKIP.search(p) and p not in starts:
                starts.append(p)
    queue = deque(starts)
    seen = set(starts)
    pages = files = 0
    errors = []
    while queue:
        path = queue.popleft()
        url = origin + path
        try:
            with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "qdt-crawler"}), timeout=60) as r:
                body = r.read()
                ctype = r.headers.get("Content-Type", "")
        except urllib.error.HTTPError as e:
            errors.append(f"{e.code} {path}")
            continue
        is_html = "text/html" in ctype
        target = local_path(out, urllib.parse.urlsplit(path).path, is_html)
        target.parent.mkdir(parents=True, exist_ok=True)
        refs: list[str] = []
        if is_html or "css" in ctype or path.endswith(".css"):
            text = body.decode("utf-8", errors="replace")
            if is_html:
                parser = Links()
                parser.feed(text)
                refs = parser.found + css_urls(text)
                pages += 1
            else:
                refs = css_urls(text)
                files += 1
            target.write_text(rewrite(text), encoding="utf-8", newline="\n")
        else:
            target.write_bytes(body)
            files += 1
        for ref in refs:
            full = urllib.parse.urljoin(url, ref)
            parts = urllib.parse.urlsplit(full)
            if parts.netloc != host or parts.scheme not in ("http", "https"):
                continue
            p = parts.path or "/"
            if SKIP.search(p) or p.lower().endswith(".pdf"):
                continue
            key = p + (("?" + parts.query) if parts.query and ASSET_EXT.search(p) is None else "")
            if parts.query and not ASSET_EXT.search(p):
                continue  # pages with a query string (for example a search) are not in the static copy
            if key not in seen:
                seen.add(key)
                queue.append(key)

    # The page for an unknown address (GitHub Pages shows 404.html).
    try:
        urllib.request.urlopen(origin + "/qdt-page-that-does-not-exist/", timeout=60)
    except urllib.error.HTTPError as e:
        (out / "404.html").write_text(rewrite(e.read().decode("utf-8", errors="replace")), encoding="utf-8", newline="\n")
    print(f"Crawled {pages} pages and {files} files into {out}")
    for e in errors:
        print(f"::warning::crawl {e}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
