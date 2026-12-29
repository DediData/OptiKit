#!/usr/bin/env bash
# Minify admin CSS and JS into *.min.css / *.min.js with source maps (ADR-0006).
#
# Runs locally only (no GitHub Actions). Needs Node.js; esbuild is fetched by
# npx for this run and is not a dependency of the plugin. The sources stay in
# the repository and in the release zip (WordPress.org guideline 4); commit the
# generated .min and .map files together with the sources.
#
# Covers assets/ and every modules/<id>/assets/ and features/<id>/assets/ directory.
#
# Usage: tools/build-assets.sh
set -euo pipefail
cd "$(dirname "$0")/.."

ESBUILD="npx --yes esbuild@0.24.2"

find assets $(ls -d modules/*/assets features/*/assets 2>/dev/null) -type f \( -name '*.js' -o -name '*.css' \) ! -name '*.min.js' ! -name '*.min.css' | sort | while read -r src; do
	ext="${src##*.}"
	out="${src%.*}.min.${ext}"
	if [ "$ext" = "js" ]; then
		$ESBUILD "$src" --minify --sourcemap --target=es2017 --legal-comments=none --log-level=warning --outfile="$out"
	else
		$ESBUILD "$src" --minify --sourcemap --legal-comments=none --log-level=warning --outfile="$out"
	fi
	echo "built $out"
done
