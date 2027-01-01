#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SOURCE="$ROOT/formula-price-sync-v2.0.0-release/formula-price-sync"

if [[ ! -d "$SOURCE" ]]; then
  echo "Canonical plugin source is missing: $SOURCE" >&2
  exit 1
fi

if [[ -e "$SOURCE/includes/Licensing" ]]; then
  echo "Licensing subsystem still exists: $SOURCE/includes/Licensing" >&2
  exit 1
fi

PATTERN='Zhaket_Guard|zhaket|fps_licens|fps-license|license_key|license_status|license_server|trial_version|trial_end'
TARGETS=(
  "$SOURCE/formula-price-sync.php"
  "$SOURCE/includes"
  "$SOURCE/readme.txt"
  "$SOURCE/tests"
)

if grep -RInE --exclude-dir=vendor "$PATTERN" "${TARGETS[@]}"; then
  echo "Licensing implementation references remain in the canonical plugin." >&2
  exit 1
fi

echo "PASS: the Licensing directory and implementation references are absent from the canonical plugin."
