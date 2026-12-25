#!/usr/bin/env bash
# Runtime smoke test against a local WordPress (ADR-0017). Not shipped.
#
# Needs: wp-cli, curl, a WordPress install with OptiKit active, reachable over HTTP.
# Usage: OPTIKIT_WP_PATH=/path/to/wp OPTIKIT_URL=http://127.0.0.1:8080 tools/smoke.sh
# The script restores the OptiKit settings it found.
set -euo pipefail
WP_PATH="${OPTIKIT_WP_PATH:?set OPTIKIT_WP_PATH}"
URL="${OPTIKIT_URL:?set OPTIKIT_URL}"
wpc() { wp --path="$WP_PATH" "$@"; }
pass=0; failed=0
check() { if [ "$2" = "$3" ]; then pass=$((pass+1)); echo "ok   $1"; else failed=$((failed+1)); echo "FAIL $1 (expected '$3', got '$2')"; fi; }

BACKUP="$(mktemp)"
wpc optikit settings export "$BACKUP" >/dev/null
trap 'wpc optikit settings import "$BACKUP" >/dev/null 2>&1 || true; rm -f "$BACKUP"' EXIT

check "plugin active" "$(wpc plugin is-active optikit && echo yes || echo no)" "yes"
check "front page" "$(curl -s -o /dev/null -w '%{http_code}' "$URL/")" "200"
check "REST tab data logged out" "$(curl -s -o /dev/null -w '%{http_code}' "$URL/wp-json/optikit/v1/admin/tabs/modules")" "401"
check "REST export logged out" "$(curl -s -o /dev/null -w '%{http_code}' "$URL/wp-json/optikit/v1/settings/export")" "401"

wpc optikit module disable disable-emojis disable-xmlrpc >/dev/null 2>&1 || true
check "emoji script present when off" "$(curl -s "$URL/" | grep -c 'wp-emoji-release' || true)" "1"
wpc optikit module enable disable-emojis >/dev/null
check "emoji script gone when on" "$(curl -s "$URL/" | grep -c 'wp-emoji-release' || true)" "0"

wpc optikit module enable disable-xmlrpc >/dev/null
wpc optikit module set disable-xmlrpc mode all >/dev/null
check "xmlrpc.php 403 in all mode" "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d '<methodCall><methodName>system.listMethods</methodName></methodCall>' "$URL/xmlrpc.php")" "403"
wpc optikit module set disable-xmlrpc mode pingbacks >/dev/null
check "xmlrpc.php 200 in pingbacks mode" "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d '<methodCall><methodName>system.listMethods</methodName></methodCall>' "$URL/xmlrpc.php")" "200"
check "invalid value rejected" "$(wpc optikit module set disable-xmlrpc mode nonsense 2>&1 >/dev/null | grep -c Warning || true)" "1"

EXPORT="$(mktemp)"
wpc optikit settings export "$EXPORT" >/dev/null
wpc optikit module disable disable-emojis >/dev/null
wpc optikit settings import "$EXPORT" >/dev/null
check "import round trip" "$(wpc optikit module list --format=csv | grep '^disable-emojis,' | awk -F, '{print $NF}')" "on"
rm -f "$EXPORT"
check "faults command" "$(wpc optikit faults >/dev/null 2>&1 && echo ok)" "ok"

echo "passed=$pass failed=$failed"
[ "$failed" = 0 ]
