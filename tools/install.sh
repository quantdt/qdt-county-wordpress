#!/usr/bin/env bash
# Installs the build tools: the WordPress Playground CLI, Pagefind and the fonts
# (Node.js packages), and PyYAML for the import script.
set -euo pipefail

npm ci --no-audit --no-fund
python -m pip install --quiet -r requirements.txt
