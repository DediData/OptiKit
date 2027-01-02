#!/usr/bin/env bash
# Prepare (and optionally publish) a release X.Y.Z (ADR-0006, ADR-0017).
#
# Runs locally only (no GitHub Actions). Steps:
#   1. bump the version: plugin header, version constant, readme.txt Stable tag,
#      .phpstan/bootstrap.php, CHANGELOG.md (the [Unreleased] entries become
#      "## [X.Y.Z] - date"); readme.txt must already have a "= X.Y.Z =" changelog entry;
#   2. composer check (php -l, PHPCS, PHPStan) and, when OPTIKIT_WP_PATH is set, PHPUnit;
#   3. check modules/manifest.php (tools/build-manifest.php --check); rebuild minified
#      assets and fail when the committed outputs were stale;
#   4. regenerate the POT (wp i18n make-pot; its header takes the new version), update the
#      bundled .po files from it and rebuild their .mo files (ADR-0038);
#   5. build the zip (tools/build-zip.sh) and run Plugin Check on its contents;
#   6. with --publish: create the GitHub release vX.Y.Z on the current commit
#      (git HEAD or --target=<sha>) with the notes of CHANGELOG.md and upload the zip.
# WordPress.org SVN deployment is NOT done here: it is a manual step outside this repository (ADR-0053).
#
# Usage: tools/release.sh X.Y.Z [--publish] [--target=<sha>] [--skip-plugin-check]
# Env:   OPTIKIT_WP_PATH  WordPress install (wp-cli, Plugin Check active) for tests and Plugin Check
#        GITHUB_TOKEN     token for --publish (not needed when an authenticating proxy adds it)
#        GITHUB_REPO      owner/repo for --publish (default: the git remote "origin", tools/github-repo.sh)
#        RELEASE_DATE     date for the CHANGELOG heading (default: today, UTC)
set -euo pipefail
cd "$(dirname "$0")/.."

# --- per-plugin configuration ---------------------------------------------
SLUG="optikit"
MAIN="optikit.php"
CONSTANT="OPTIKIT_VERSION"
DOMAIN="optikit"
# GitHub repository: GITHUB_REPO or the "origin" remote (tools/github-repo.sh); never hard-coded.
# ----------------------------------------------------------------------------

VERSION="${1:-}"
shift || true
PUBLISH=0; TARGET=""; SKIP_PC=0
for arg in "$@"; do
	case "$arg" in
		--publish) PUBLISH=1 ;;
		--target=*) TARGET="${arg#--target=}" ;;
		--skip-plugin-check) SKIP_PC=1 ;;
		*) echo "Unknown option: $arg" >&2; exit 2 ;;
	esac
done
if ! [[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	echo "Usage: tools/release.sh X.Y.Z [--publish] [--target=<sha>] [--skip-plugin-check]" >&2
	exit 2
fi
step() { printf '\n==> %s\n' "$*"; }
fail() { echo "ERROR: $*" >&2; exit 1; }

step "1. Version $VERSION"
grep -q "^= ${VERSION} =" readme.txt || fail "readme.txt has no '= ${VERSION} =' changelog entry; write it first."
sed -i -E "s/^( \* Version: +).*/\1${VERSION}/" "$MAIN"
sed -i -E "s/(define\( '${CONSTANT}', ')[^']*(' \);)/\1${VERSION}\2/" "$MAIN" .phpstan/bootstrap.php
sed -i -E "s/^Stable tag: .*/Stable tag: ${VERSION}/" readme.txt
if ! grep -q "^## \[${VERSION}\]" CHANGELOG.md; then
	unreleased="$(awk '/^## \[Unreleased\]/{f=1;next} /^## \[/{f=0} f' CHANGELOG.md | grep -c '[^[:space:]]' || true)"
	[ "$unreleased" -gt 0 ] || fail "CHANGELOG.md has no entries under [Unreleased]."
	sed -i "s/^## \[Unreleased\]$/## [Unreleased]\n\n## [${VERSION}] - ${RELEASE_DATE:-$(date -u +%Y-%m-%d)}/" CHANGELOG.md
fi
grep -q "Version: *${VERSION}$" "$MAIN" && grep -q "'${CONSTANT}', '${VERSION}'" "$MAIN" || fail "version bump in $MAIN failed"

step "2. Checks"
composer check
if [ -f phpunit.xml.dist ]; then
	if [ -n "${OPTIKIT_WP_PATH:-}" ]; then composer test; else echo "OPTIKIT_WP_PATH not set: PHPUnit skipped"; fi
fi
for f in $(find assets $(ls -d modules/*/assets features/*/assets 2>/dev/null) -name '*.js' ! -name '*.min.js' 2>/dev/null); do node --check "$f"; done
if grep -rnE "innerHTML|outerHTML|insertAdjacentHTML|document\.write|eval\(|new Function|set(Timeout|Interval)\( *['\"]" assets $(ls -d modules/*/assets features/*/assets 2>/dev/null) 2>/dev/null; then
	fail "anti-XSS rule (ADR-0007): forbidden API in assets"
fi

step "2b. Module manifest (ADR-0020)"
php tools/build-manifest.php --check

step "2c. Vendored TinyMCE plugins (ADR-0063)"
php tools/vendor-tinymce.php --verify

step "3. Assets (no-diff check)"
sum_assets() { find assets $(ls -d modules/*/assets features/*/assets 2>/dev/null) \( -name '*.min.js' -o -name '*.min.css' -o -name '*.map' \) -type f -print0 2>/dev/null | sort -z | xargs -0 -r sha256sum; }
before="$(sum_assets)"
tools/build-assets.sh >/dev/null
[ "$before" = "$(sum_assets)" ] || fail "committed .min/.map files were stale; they are rebuilt now, review and commit them."

step "4. POT"
wp i18n make-pot . "languages/${DOMAIN}.pot" --domain="$DOMAIN" --exclude=vendor,docs,.phpstan,tools,build,tests --quiet
grep -q "Project-Id-Version: .* ${VERSION}\\\\n" "languages/${DOMAIN}.pot" || fail "POT header does not show ${VERSION}"

step "4b. Bundled translations (ADR-0038)"
if ls languages/${DOMAIN}-*.po >/dev/null 2>&1; then
	wp i18n update-po "languages/${DOMAIN}.pot" languages/ --quiet
	wp i18n make-mo languages/ --quiet
	for po in languages/${DOMAIN}-*.po; do
		untranslated="$(php -r '$s=file_get_contents($argv[1]); preg_match_all("/\nmsgstr \"\"\n\n/", $s, $m); echo max(0, count($m[0]));' "$po")"
		echo "$po: ${untranslated} untranslated string(s) (shown in English)"
	done
fi

step "5. Zip and Plugin Check"
ZIP="$(tools/build-zip.sh build)"
ls -l "$ZIP"
if [ "$SKIP_PC" = 0 ]; then
	[ -n "${OPTIKIT_WP_PATH:-}" ] || fail "OPTIKIT_WP_PATH is needed for Plugin Check (or pass --skip-plugin-check)."
	CHECK_DIR="$(mktemp -d)"
	unzip -q "$ZIP" -d "$CHECK_DIR"
	(cd "$OPTIKIT_WP_PATH" && wp plugin check "$CHECK_DIR/$SLUG") | tee "$CHECK_DIR/report.txt"
	rm -rf "$CHECK_DIR/$SLUG"
	if grep -q "	ERROR	" "$CHECK_DIR/report.txt"; then
		grep "	ERROR	" "$CHECK_DIR/report.txt" | cut -f4 | sort -u > "$CHECK_DIR/errors.txt"
		# Errors listed in tools/plugin-check-allow.txt (one code per line) are expected for this plugin.
		if [ -f tools/plugin-check-allow.txt ]; then
			grep -vxF -f tools/plugin-check-allow.txt "$CHECK_DIR/errors.txt" > "$CHECK_DIR/unexpected.txt" || true
		else
			cp "$CHECK_DIR/errors.txt" "$CHECK_DIR/unexpected.txt"
		fi
		[ ! -s "$CHECK_DIR/unexpected.txt" ] || fail "Plugin Check errors: $(tr '\n' ' ' < "$CHECK_DIR/unexpected.txt")"
	fi
fi

if [ "$PUBLISH" = 0 ]; then
	step "Done. Commit the changes on a branch, open the PR, squash-merge it, then run: tools/release.sh ${VERSION} --publish --target=<merge sha>"
	exit 0
fi

REPO="$(tools/github-repo.sh)" || fail "unknown GitHub repository (set GITHUB_REPO=owner/name)"
step "6. GitHub release v${VERSION} on ${REPO}"
[ -n "$TARGET" ] || TARGET="$(git rev-parse HEAD 2>/dev/null || true)"
[ -n "$TARGET" ] || fail "no target commit (pass --target=<sha>)"
NOTES="$(awk -v v="$VERSION" '$0 ~ "^## \\[" v "\\]" {f=1; next} /^## \[/ {f=0} f' CHANGELOG.md)"
[ -n "$(echo "$NOTES" | tr -d '[:space:]')" ] || fail "no CHANGELOG notes for ${VERSION}"
AUTH=()
[ -z "${GITHUB_TOKEN:-}" ] || AUTH=(-H "Authorization: Bearer ${GITHUB_TOKEN}")
BODY="$(php -r 'echo json_encode(["tag_name"=>$argv[1],"target_commitish"=>$argv[2],"name"=>$argv[1],"body"=>trim($argv[3]),"draft"=>false,"prerelease"=>false]);' "v${VERSION}" "$TARGET" "$NOTES")"
RESPONSE="$(curl -sS -f "${AUTH[@]}" -H "Accept: application/vnd.github+json" -X POST "https://api.github.com/repos/${REPO}/releases" --data-binary "$BODY")"
RELEASE_ID="$(echo "$RESPONSE" | php -r '$r=json_decode(stream_get_contents(STDIN),true); echo $r["id"] ?? "";')"
[ -n "$RELEASE_ID" ] || fail "release not created: $RESPONSE"
curl -sS -f "${AUTH[@]}" -H "Accept: application/vnd.github+json" -H "Content-Type: application/zip" \
	-X POST "https://uploads.github.com/repos/${REPO}/releases/${RELEASE_ID}/assets?name=$(basename "$ZIP")" \
	--data-binary "@${ZIP}" > /dev/null
echo "$RESPONSE" | php -r '$r=json_decode(stream_get_contents(STDIN),true); echo "Released: ", $r["html_url"], PHP_EOL;'
