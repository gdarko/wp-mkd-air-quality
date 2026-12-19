#!/usr/bin/env bash
# Builds the distributable plugin into build/wp-mkd-air-quality/ (no dev files).
# Used by .github/workflows/release.yml and ci.yml; works locally too.
set -euo pipefail

slug="wp-mkd-air-quality"
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${root}"

npm ci --no-audit --no-fund
NODE_ENV=production npm run build

for required in assets/build/frontend.js assets/build/admin.js assets/build/editor.js assets/build/style-frontend.css; do
	[[ -f "${required}" ]] || { echo "Missing build output: ${required}" >&2; exit 1; }
done

rm -rf "build/${slug}"
mkdir -p "build/${slug}"
rsync -a --exclude-from=.distignore ./ "build/${slug}/"

# Agent instruction files never ship.
if find "build/${slug}" \( -iname 'CLAUDE*.md' -o -iname 'AGENTS.md' -o -iname 'GEMINI.md' -o -name '.claude' -o -name '.cursor*' \) -print -quit | grep -q .; then
	echo "The build contains agent instruction files." >&2
	exit 1
fi

echo "Built build/${slug} ($(du -sh "build/${slug}" | cut -f1))"
