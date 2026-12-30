"""Test the search guard of the running WordPress site with the lists in tests/.

Usage: python tools/test_guard.py --origin http://127.0.0.1:9400
Run it after the crawl: after 10 refusals, the site stops the source for 1 hour,
and the last test checks that.
"""
from __future__ import annotations

import argparse
import json
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent


def lines(name: str) -> list[str]:
    text = (ROOT / "tests" / name).read_text(encoding="utf-8")
    return [ln for ln in text.splitlines() if ln and not ln.startswith("#")]


def get(origin: str, q: str) -> tuple[int, str]:
    url = origin + "/?s=" + urllib.parse.quote(q, safe="")
    try:
        with urllib.request.urlopen(url, timeout=60) as r:
            return r.status, r.read().decode("utf-8", errors="replace")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", errors="replace")


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--origin", default="http://127.0.0.1:9400")
    args = ap.parse_args()
    failed = 0
    # 1. The PHP rules, for all the entries (a check that exists only in the build).
    for name, want_refused in (("attack-entries.txt", True), ("normal-entries.txt", False)):
        for q in lines(name):
            with urllib.request.urlopen(args.origin + "/?qdt_guard_test=" + urllib.parse.quote(q, safe=""), timeout=60) as r:
                rule = json.loads(r.read().decode("utf-8"))["rule"]
            if bool(rule) != want_refused:
                failed += 1
                print(f"::error::PHP rules: {'accepted an attack' if want_refused else 'refused a normal'} entry: {q!r}")
    # 2. The behavior of the site: normal searches, refused searches, and the stop of the source.
    for q in lines("normal-entries.txt"):
        status, body = get(args.origin, q)
        if status != 200 or "could not use these words" in body:
            failed += 1
            print(f"::error::The site refused a normal entry ({status}): {q!r}")
    refused = 0
    for q in lines("attack-entries.txt"):
        status, body = get(args.origin, q)
        if status == 429:
            break
        refused += 1
        if status != 400 or "could not use these words" not in body:
            failed += 1
            print(f"::error::The site accepted an attack entry ({status}): {q!r}")
        if "<script>alert(1)</script>" in body:
            failed += 1
            print(f"::error::The page shows an attack entry as markup: {q!r}")
    status, _ = get(args.origin, "trash")
    if refused >= 10 and status != 429:
        failed += 1
        print(f"::error::After {refused} refusals the site did not stop the source ({status})")
    print(f"Search guard (WordPress): {refused} attack entries refused, {failed} failures.")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
