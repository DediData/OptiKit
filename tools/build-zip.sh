#!/usr/bin/env bash
# Build the distributable plugin zip (ADR-0006): everything except the paths in
# .distignore, inside a top folder named after the plugin slug.
#
# Usage: tools/build-zip.sh [output-dir]   (default: build/)
# Output: <output-dir>/<slug>-<version>.zip
set -euo pipefail
cd "$(dirname "$0")/.."

SLUG="optikit"
MAIN="${SLUG}.php"
VERSION="$(sed -n 's/^ \* Version: *//p' "$MAIN" | head -n1 | tr -d '[:space:]')"
OUT_DIR="$(mkdir -p "${1:-build}" && cd "${1:-build}" && pwd)"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

# .distignore lines become rsync excludes; a leading "/" anchors to the plugin root.
EXCLUDES=()
while IFS= read -r line; do
	line="${line%%#*}"
	line="$(echo "$line" | tr -d '[:space:]')"
	[ -z "$line" ] && continue
	EXCLUDES+=("--exclude=$line")
done < .distignore

rsync -a "${EXCLUDES[@]}" ./ "$STAGE/$SLUG/"
ZIP="$OUT_DIR/${SLUG}-${VERSION}.zip"
rm -f "$ZIP"
(cd "$STAGE" && zip -qrX "$ZIP" "$SLUG")
echo "$ZIP"
