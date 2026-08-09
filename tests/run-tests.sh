#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PASS=0
FAIL=0
for t in "$ROOT"/tests/test-*.php; do
  echo "==> $(basename "$t")"
  if php "$t"; then
    PASS=$((PASS + 1))
  else
    FAIL=$((FAIL + 1))
  fi
done
echo "Passed: $PASS  Failed: $FAIL"
exit "$FAIL"
