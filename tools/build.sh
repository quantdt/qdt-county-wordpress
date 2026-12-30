#!/usr/bin/env bash
# Builds the static copy of the WordPress site into _site.
# Until the Site A work is complete, the build copies the placeholder page.
set -euo pipefail

rm -rf _site
mkdir -p _site
cp -R site-placeholder/. _site/
