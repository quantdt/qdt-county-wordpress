"""Make the generated files of the qdt-county theme from the shared brand (shared-v1).

Usage: python tools/make_theme.py [--shared .shared]

- theme/qdt-county/theme.json from brand/tokens.json
- theme/qdt-county/assets/brand/: logo, seal, map and hero images
- theme/qdt-county/assets/icons/: the department icons
- theme/qdt-county/assets/fonts/: Public Sans and Source Serif 4 (SIL Open Font License)

The output is the same each time, so `git diff` shows each change.
"""
from __future__ import annotations

import argparse
import json
import shutil
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
THEME = ROOT / "theme" / "qdt-county"
FONTS = {
    "public-sans": [("400", "normal"), ("400", "italic"), ("600", "normal"), ("700", "normal")],
    "source-serif-4": [("600", "normal"), ("700", "normal")],
}


def theme_json(tokens: dict) -> dict:
    c = tokens["color"]
    names = [
        ("pine", "Pine"), ("pine-dark", "Pine dark"), ("pine-light", "Pine light"), ("link", "Link blue"),
        ("ink", "Ink"), ("muted", "Muted"), ("mist", "Mist"), ("white", "White"), ("harvest", "Harvest"),
        ("harvest-light", "Harvest light"), ("emergency", "Emergency red"), ("info", "Information blue"),
    ]

    def faces(slug: str, family: str) -> list[dict]:
        return [{"fontFamily": family, "fontWeight": w, "fontStyle": s, "fontDisplay": "swap",
                 "src": [f"file:./assets/fonts/{slug}-latin-{w}-{s}.woff2"]} for w, s in FONTS[slug]]

    sans = tokens["font"]["sans"]
    serif = tokens["font"]["serif"]
    return {
        "$schema": "https://schemas.wp.org/trunk/theme.json",
        "version": 3,
        "settings": {
            "appearanceTools": False,
            "color": {
                "custom": False, "customGradient": False, "defaultPalette": False, "defaultGradients": False,
                "defaultDuotone": False, "duotone": [], "gradients": [],
                "palette": [{"slug": s, "name": n, "color": c[s]} for s, n in names],
            },
            "typography": {
                "customFontSize": False, "defaultFontSizes": False, "fluid": False, "dropCap": False,
                "fontFamilies": [
                    {"slug": "sans", "name": sans, "fontFamily": f'"{sans}", "Segoe UI", Arial, sans-serif',
                     "fontFace": faces("public-sans", sans)},
                    {"slug": "serif", "name": serif, "fontFamily": f'"{serif}", Georgia, serif',
                     "fontFace": faces("source-serif-4", serif)},
                ],
                "fontSizes": [
                    {"slug": "small", "name": "Small", "size": "0.9375rem"},
                    {"slug": "medium", "name": "Medium", "size": "1.0625rem"},
                    {"slug": "large", "name": "Large", "size": "1.375rem"},
                    {"slug": "x-large", "name": "Extra large", "size": "1.875rem"},
                ],
            },
            "spacing": {"padding": False, "margin": False, "blockGap": False, "units": ["rem", "px", "%"]},
            "layout": {"contentSize": "48rem", "wideSize": "75rem"},
            "border": {"color": False, "radius": False, "style": False, "width": False},
            "shadow": {"defaultPresets": False},
        },
        "styles": {
            "color": {"background": c["white"], "text": c["ink"]},
            "typography": {"fontFamily": "var(--wp--preset--font-family--sans)", "fontSize": "var(--wp--preset--font-size--medium)",
                           "lineHeight": "1.6"},
            "elements": {
                "link": {"color": {"text": c["link"]}, "typography": {"textDecoration": "underline"}},
                "heading": {"typography": {"fontFamily": "var(--wp--preset--font-family--serif)", "fontWeight": "700",
                                           "lineHeight": "1.25"}, "color": {"text": c["pine"]}},
                "h1": {"typography": {"fontSize": "2.25rem"}},
                "h2": {"typography": {"fontSize": "1.5rem"}},
                "h3": {"typography": {"fontSize": "1.25rem"}},
            },
        },
        "templateParts": [
            {"name": "header", "title": "Header", "area": "header"},
            {"name": "footer", "title": "Footer", "area": "footer"},
        ],
        "customTemplates": [],
    }


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    ap.add_argument("--shared", default=str(ROOT / ".shared"), help="the folder with the shared-v1 files")
    args = ap.parse_args()
    shared = Path(args.shared)
    tokens = json.loads((shared / "brand" / "tokens.json").read_text(encoding="utf-8"))
    (THEME / "theme.json").write_text(json.dumps(theme_json(tokens), indent=2) + "\n", encoding="utf-8", newline="\n")

    brand = THEME / "assets" / "brand"
    brand.mkdir(parents=True, exist_ok=True)
    for src, dst in (("logo/logo.svg", "logo.svg"), ("logo/logo-reverse.svg", "logo-reverse.svg"),
                     ("seal/seal.svg", "seal.svg"), ("seal/seal-reverse.svg", "seal-reverse.svg"),
                     ("map/county-map.svg", "county-map.svg"), ("images/courthouse.webp", "courthouse.webp"),
                     ("images/fields.webp", "fields.webp"), ("images/forest-river.webp", "forest-river.webp"),
                     ("site-icons/icon.svg", "icon.svg"), ("site-icons/favicon.ico", "favicon.ico"),
                     ("site-icons/apple-touch-icon.png", "apple-touch-icon.png"), ("images/social-card.png", "social-card.png"),
                     ("people/person.svg", "person.svg")):
        shutil.copyfile(shared / "brand" / src, brand / dst)

    icons = THEME / "assets" / "icons"
    if icons.exists():
        shutil.rmtree(icons)
    shutil.copytree(shared / "brand" / "icons", icons)

    fonts = THEME / "assets" / "fonts"
    fonts.mkdir(parents=True, exist_ok=True)
    for slug, variants in FONTS.items():
        pkg = ROOT / "node_modules" / "@fontsource" / slug
        for w, s in variants:
            name = f"{slug}-latin-{w}-{s}.woff2"
            shutil.copyfile(pkg / "files" / name, fonts / name)
        shutil.copyfile(pkg / "LICENSE", fonts / f"{slug}-LICENSE.txt")
    print(f"Wrote theme.json and copied the brand assets, icons and fonts into {THEME}")


if __name__ == "__main__":
    main()
