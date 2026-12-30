"""Package the theme and the plugin as ZIP files, and copy the Try the editor files.

Usage: python tools/package.py --out _site/playground

WordPress Playground installs the ZIP files from the GitHub Pages site (not from
github.com), as the design rules of the showcases ask.
"""
from __future__ import annotations

import argparse
import shutil
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent


def pack(src: Path, zip_path: Path, top: str) -> None:
    with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED) as z:
        for f in sorted(src.rglob("*")):
            if f.is_file():
                info = zipfile.ZipInfo(f"{top}/{f.relative_to(src).as_posix()}", date_time=(2026, 1, 1, 0, 0, 0))
                info.compress_type = zipfile.ZIP_DEFLATED
                z.writestr(info, f.read_bytes())


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--out", default=str(ROOT / "_site" / "playground"))
    ap.add_argument("--blueprint", default="blueprint.json", help="the blueprint in playground/ to copy")
    args = ap.parse_args()
    out = Path(args.out)
    out.mkdir(parents=True, exist_ok=True)
    pack(ROOT / "theme" / "qdt-county", out / "qdt-county-theme.zip", "qdt-county")
    pack(ROOT / "plugin" / "qdt-county-core", out / "qdt-county-core.zip", "qdt-county-core")
    shutil.copyfile(ROOT / "import" / "content.json", out / "content.json")
    shutil.copyfile(ROOT / "playground" / args.blueprint, out / args.blueprint)
    print(f"Wrote the Try the editor files to {out}")


if __name__ == "__main__":
    main()
