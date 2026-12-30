#!/usr/bin/env bash
# Builds the static copy of the WordPress site into _site:
# 1. Get the shared brand and content (shared-v1), and make the theme files.
# 2. Start WordPress (Playground CLI) with the theme, the plugin and the import.
# 3. Crawl the site into _site, copy the PDF files, and make the search index.
# 4. Add the files for Try the editor (WordPress Playground in the browser).
set -euo pipefail

BASE="${BASE:-/qdt-county-wordpress}"
PORT="${PORT:-9400}"
ORIGIN="http://127.0.0.1:${PORT}"

[ -d .shared ] || bash tools/fetch_shared.sh
python tools/make_theme.py
python tools/build_import.py
node tools/test_guard.js

rm -rf _site
mkdir -p _site
# The build blueprint installs the theme, the plugin and the import file from a bundle.
STAGE="$(mktemp -d)"
python tools/package.py --out "$STAGE" --blueprint build.json
BLUEPRINT="$(cd "$STAGE" && (pwd -W 2>/dev/null || pwd))/build.json"  # pwd -W gives a Windows path in Git Bash
MSYS_NO_PATHCONV=1 npx --no-install wp-playground-cli server \
  --port "$PORT" --php 8.3 --wp latest --workers 1 \
  --blueprint "$BLUEPRINT" --blueprint-may-read-adjacent-files > playground-server.log 2>&1 &
SERVER=$!
trap 'pkill -P "$SERVER" 2>/dev/null; kill "$SERVER" 2>/dev/null || true' EXIT

for _ in $(seq 1 120); do
  if curl -fs -o /dev/null "$ORIGIN/"; then break; fi
  sleep 2
done
curl -fs -o /dev/null "$ORIGIN/" || { cat playground-server.log; echo "::error::WordPress did not start"; exit 1; }
grep -E "PHP |WordPress " playground-server.log | head -2 || true

MSYS_NO_PATHCONV=1 python tools/crawl.py --origin "$ORIGIN" --base "$BASE" --out _site

# The build shows PHP messages in the pages (WP_DEBUG). A page with a message stops the build.
if grep -rlE "<b>(Warning|Notice|Deprecated|Fatal error)</b>" _site --include=*.html; then
  echo "::error::PHP messages in the pages above"; exit 1
fi

# The rule for all demos on quantdt.com: no links to the source code, and no "Source code" text.
if grep -rliE "github\.com/(quantdt|nitingupta2)|>\s*Source code\s*<" _site --include=*.html; then
  echo "::error::The pages above link to the source code"; exit 1
fi

# Attack tests on the running site, after the crawl (the guard stops the source after 10 refusals).
python tools/test_guard.py --origin "$ORIGIN"

# The PDF files of the meetings and documents.
(cd .shared/content && find meetings documents -name '*.pdf' -print0 | while IFS= read -r -d '' f; do
  mkdir -p "../../_site/files/$(dirname "$f")"
  cp "$f" "../../_site/files/$f"
done)

npx --no-install pagefind --site _site --output-subdir pagefind
python tools/package.py --out _site/playground
touch _site/.nojekyll
echo "Static copy: $(find _site -name 'index.html' | wc -l) pages"
