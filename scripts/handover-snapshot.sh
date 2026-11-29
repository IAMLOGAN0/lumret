#!/usr/bin/env bash
# Prints the factual items needed for DEVELOPER_HANDOVER.md (branch, commits, working tree, verification result).
# It does not edit any file. Usage: bash scripts/handover-snapshot.sh
set -u
cd "$(dirname "$0")/.." || exit 2
echo "## Snapshot $(date -u +%Y-%m-%dT%H:%M:%SZ)"
echo "branch: $(git branch --show-current 2>/dev/null)"
echo "latest commit: $(git log -1 --format='%H %s' 2>/dev/null)"
echo "recent commits:"; git log --oneline -10 2>/dev/null | sed 's/^/  /'
echo "tags:"; git tag --list 'phase-*' 2>/dev/null | sed 's/^/  /'
echo "working tree:"; git status --porcelain 2>/dev/null | sed 's/^/  /'
echo "files changed vs main (if on another branch):"; git diff --stat main...HEAD 2>/dev/null | tail -1 | sed 's/^/  /'
echo "verification:"; bash scripts/verify.sh | tail -1 | sed 's/^/  /'
