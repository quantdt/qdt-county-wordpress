"""Make import/content.json from the shared content (.shared/ = qdt-county-hugo at shared-v1).

Usage: python tools/build_import.py [--shared .shared] [--out import/content.json]

The bodies change from Markdown to WordPress blocks (paragraphs, lists, tables
and headings), so editors get normal blocks, not one HTML block. The PDF
addresses start with {FILES}: the importer replaces it with the address of the
folder with the PDF files.
"""
from __future__ import annotations

import argparse
import datetime as dt
import html
import json
import re
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parent.parent

# Blocks to add to some pages (after their text).
EXTRA = {
    "government/board-of-supervisors": '<!-- wp:qdt/board-members /-->',
    "residents/telephone-numbers": '<!-- wp:qdt/department-list {"compact":true} /-->',
    "about/maps": '<!-- wp:qdt/county-map /-->',
    "contact": ('<!-- wp:heading -->\n<h2 class="wp-block-heading">Staff directory</h2>\n<!-- /wp:heading -->\n'
                '<!-- wp:qdt/staff-directory /-->'),
}


def read(path: Path) -> tuple[dict, str]:
    text = path.read_text(encoding="utf-8")
    if not text.startswith("---"):
        return {}, text
    end = text.index("\n---", 3)
    return yaml.safe_load(text[3:end]) or {}, text[end + 4:].strip()


def inline(text: str) -> str:
    out = html.escape(text, quote=False)
    return re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", out)


def blocks(md: str) -> str:
    """Change the small Markdown subset of the shared content to WordPress blocks."""
    out = []
    for chunk in re.split(r"\n\s*\n", md.strip()):
        lines = [ln.rstrip() for ln in chunk.splitlines() if ln.strip()]
        if not lines:
            continue
        if all(ln.lstrip().startswith("|") for ln in lines):
            rows = [[c.strip() for c in ln.strip().strip("|").split("|")] for ln in lines]
            rows = [r for r in rows if not all(re.fullmatch(r":?-{3,}:?", c) for c in r)]
            head, body = rows[0], rows[1:]
            th = "".join(f"<th>{inline(c)}</th>" for c in head)
            trs = "".join("<tr>" + "".join(f"<td>{inline(c)}</td>" for c in r) + "</tr>" for r in body)
            out.append(f'<!-- wp:table -->\n<figure class="wp-block-table"><table><thead><tr>{th}</tr></thead>'
                       f"<tbody>{trs}</tbody></table></figure>\n<!-- /wp:table -->")
        elif all(re.match(r"^\d+\.\s", ln) for ln in lines) or all(ln.startswith("- ") for ln in lines):
            ordered = lines[0][0].isdigit()
            items = "".join(f"<!-- wp:list-item -->\n<li>{inline(re.sub(r'^(\d+\.|-)\s+', '', ln))}</li>\n<!-- /wp:list-item -->\n"
                            for ln in lines)
            tag = "ol" if ordered else "ul"
            attrs = ' {"ordered":true}' if ordered else ""
            out.append(f'<!-- wp:list{attrs} -->\n<{tag} class="wp-block-list">\n{items}</{tag}>\n<!-- /wp:list -->')
        else:
            out.append(f"<!-- wp:paragraph -->\n<p>{inline(' '.join(lines))}</p>\n<!-- /wp:paragraph -->")
    return "\n\n".join(out)


def iso(v) -> str:
    if v in (None, ""):
        return ""
    if isinstance(v, dt.datetime):
        return v.isoformat()
    if isinstance(v, dt.date):
        return v.isoformat()
    return str(v)


def long_date(v) -> str:
    d = dt.date.fromisoformat(iso(v)[:10])
    return f"{d.strftime('%B')} {d.day}, {d.year}"


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--shared", default=str(ROOT / ".shared"))
    ap.add_argument("--out", default=str(ROOT / "import" / "content.json"))
    args = ap.parse_args()
    shared = Path(args.shared)
    content = shared / "content"
    data = shared / "data"
    items: list[dict] = []

    def add(**kw):
        items.append({k: v for k, v in kw.items() if v not in (None, "")})

    # Pages: the home page, the news page, the static search page, and the pages of the shared content.
    add(type="page", path="home", slug="home", title="Home", content="")
    add(type="page", path="news", slug="news", title="News and notices", content="")
    add(type="page", path="site-search", slug="site-search", title="Search",
        content="<!-- wp:qdt/static-search /-->", menu_order=200)
    skip = {"alerts", "staff", "departments", "meetings", "documents", "events", "news", "jobs"}
    for path in sorted(content.rglob("*.md")):
        rel = path.relative_to(content)
        if rel.parts[0] in skip or rel.as_posix() == "_index.md":
            continue
        fm, body = read(path)
        if rel.name == "_index.md":
            page_path = rel.parent.as_posix()
        else:
            page_path = (rel.parent / rel.stem).as_posix().lstrip("./")
        text = blocks(body)
        if page_path in EXTRA:
            text += "\n\n" + EXTRA[page_path]
        add(type="page", path=page_path, slug=page_path.split("/")[-1], title=fm["title"], content=text,
            excerpt=fm.get("summary", ""), menu_order=fm.get("weight", 0))

    for path in sorted((content / "departments").glob("*/index.md")):
        fm, body = read(path)
        add(type="qdt_department", slug=path.parent.name, title=fm["title"], content=blocks(body), excerpt=fm["summary"],
            meta={"office_type": fm["office_type"], "icon": fm["icon"], "services": "\n".join(fm["services"]),
                  "phone": fm["phone"], "email": fm["email"], "address": fm["address"], "hours": fm["hours"],
                  "head": fm["head"]})

    for path in sorted((content / "staff").glob("*.md")):
        if path.name == "_index.md":
            continue
        fm, _ = read(path)
        add(type="qdt_staff", slug=path.stem, title=fm["title"], content="",
            meta={"role": fm["role"], "department": fm["department"], "district": fm.get("district") or "",
                  "phone": fm["phone"], "email": fm["email"]})

    for path in sorted((content / "meetings").glob("*/index.md")):
        fm, _ = read(path)
        folder = path.parent.name
        files = {k: (f"{{FILES}}meetings/{folder}/{fm[k]}" if fm.get(k) else "") for k in ("agenda", "packet", "minutes")}
        body = [f"<!-- wp:paragraph -->\n<p>{html.escape(fm['summary'].split(' Main items:')[0])}</p>\n<!-- /wp:paragraph -->"]
        if fm.get("items"):
            body.append('<!-- wp:heading -->\n<h2 class="wp-block-heading">Main items</h2>\n<!-- /wp:heading -->')
            body.append(blocks("\n".join(f"- {i}" for i in fm["items"])))
        add(type="qdt_meeting", slug=folder, title=f"{fm['body']} meeting, {long_date(fm['date'])}",
            content="\n\n".join(body), excerpt=fm["summary"], date=iso(fm["publishDate"]),
            meta={"body": fm["body"], "meeting_date": iso(fm["date"]), "location": fm["location"],
                  "notice_posted": iso(fm.get("notice_posted")), "agenda_posted": iso(fm.get("agenda_posted")),
                  **files, "minutes_approved": iso(fm.get("minutes_approved")),
                  "minutes_posted": iso(fm.get("minutes_posted")), "video": fm.get("video") or ""})

    for path in sorted((content / "documents").glob("*/index.md")):
        fm, _ = read(path)
        slug = path.parent.name
        add(type="qdt_document", slug=slug, title=fm["title"], excerpt=fm["summary"],
            content=f"<!-- wp:paragraph -->\n<p>{html.escape(fm['summary'])}</p>\n<!-- /wp:paragraph -->",
            date=iso(fm["date"]),
            meta={"doc_type": fm["doc_type"], "department": fm["department"], "doc_date": iso(fm["date"]),
                  "file": f"{{FILES}}documents/{slug}/{fm['file']}", "pages": int(fm.get("pages") or 0)})

    for path in sorted((content / "events").glob("*.md")):
        if path.name == "_index.md":
            continue
        fm, body = read(path)
        add(type="qdt_event", slug=path.stem, title=fm["title"], content=blocks(body), excerpt=fm["summary"],
            date=iso(fm["publishDate"]),
            meta={"start": iso(fm["date"]), "end": iso(fm["end"]), "location": fm["location"],
                  "department": fm["department"], "cost": fm["cost"]})

    for path in sorted((content / "news").glob("*.md")):
        if path.name == "_index.md":
            continue
        fm, body = read(path)
        add(type="post", slug=path.stem, title=fm["title"], content=blocks(body), excerpt=fm["summary"],
            date=iso(fm.get("publishDate") or fm["date"]),
            meta={"news_type": fm["news_type"], "department": fm["department"], "expires": iso(fm.get("expiryDate"))})

    for path in sorted((content / "jobs").glob("*.md")):
        if path.name == "_index.md":
            continue
        fm, body = read(path)
        add(type="qdt_job", slug=path.stem, title=fm["title"], content=blocks(body), excerpt=fm["summary"],
            date=iso(fm["date"]),
            meta={"department": fm["department"], "job_type": fm["job_type"], "pay": fm["pay"],
                  "closes": iso(fm["closes"]), "expires": iso(fm["expiryDate"])})

    for path in sorted((content / "alerts").glob("*.md")):
        if path.name == "_index.md":
            continue
        fm, _ = read(path)
        add(type="qdt_alert", slug=path.stem, title=fm["title"], content="", date=iso(fm["publishDate"]),
            meta={"level": fm["level"], "link": fm.get("link", ""), "expires": iso(fm["expiryDate"])})

    options = {
        "site": json.loads((data / "site.json").read_text(encoding="utf-8")),
        "menu": json.loads((data / "menu.json").read_text(encoding="utf-8")),
        "top_tasks": json.loads((data / "top_tasks.json").read_text(encoding="utf-8")),
        "holidays": json.loads((data / "holidays.json").read_text(encoding="utf-8")),
    }
    out = Path(args.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(json.dumps({"options": options, "items": items}, indent=1, ensure_ascii=False) + "\n", encoding="utf-8",
                   newline="\n")
    counts: dict[str, int] = {}
    for it in items:
        counts[it["type"]] = counts.get(it["type"], 0) + 1
    print(f"Wrote {out}: " + ", ".join(f"{k} {v}" for k, v in sorted(counts.items())))


if __name__ == "__main__":
    main()
