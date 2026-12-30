#!/usr/bin/env bash
# Gets the shared brand and content of QDT County (a tagged version of
# qdt-county-hugo) into .shared/. The repository is public, so no token is needed.
set -euo pipefail

SHARED_TAG="${SHARED_TAG:-shared-v1}"
rm -rf .shared
git -c advice.detachedHead=false clone --quiet --depth 1 --branch "$SHARED_TAG" \
  https://github.com/quantdt/qdt-county-hugo.git .shared
echo "Shared files: qdt-county-hugo $SHARED_TAG ($(git -C .shared rev-parse --short HEAD))"
