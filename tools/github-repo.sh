#!/usr/bin/env bash
# Prints the GitHub repository (owner/name) the development tools publish to (ADR-0055).
#
# Order: the GITHUB_REPO environment variable, otherwise the git remote "origin"
# (https://github.com/<owner>/<name>(.git) or git@github.com:<owner>/<name>(.git)).
# No repository name is hard-coded here: after the repository moves, updating the
# remote (git remote set-url origin <new url>) is enough.
#
# Usage: tools/github-repo.sh            -> owner/name, exit 1 when it cannot be found
set -euo pipefail
cd "$(dirname "$0")/.."

repo="${GITHUB_REPO:-}"
if [ -z "$repo" ]; then
	url="$(git remote get-url origin 2>/dev/null || true)"
	repo="$(printf '%s' "$url" | sed -E -n 's#^(https?://([^@/]+@)?github\.com/|ssh://git@github\.com/|git@github\.com:)([^/]+/[^/]+)$#\3#p' | sed -E 's#\.git$##; s#/$##')"
fi
if ! [[ "$repo" =~ ^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$ ]]; then
	echo "ERROR: cannot tell the GitHub repository: set GITHUB_REPO=owner/name or a github.com 'origin' remote." >&2
	exit 1
fi
printf '%s\n' "$repo"
