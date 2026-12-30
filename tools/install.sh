#!/usr/bin/env bash
# Installs the build tools. The WordPress build (WordPress Playground CLI,
# Composer packages and the crawler) comes in the Site A work. Until then, the
# build publishes the page in site-placeholder/.
set -euo pipefail

if [ -f package-lock.json ]; then
  npm ci --no-audit --no-fund
fi
