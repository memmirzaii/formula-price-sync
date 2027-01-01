#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SOURCE="$ROOT/formula-price-sync-v2.0.0-release/formula-price-sync"
OUTPUT="${RATEMATIC_RELEASE_OUTPUT:-$ROOT/dist/formula-price-sync.zip}"
if [[ "$OUTPUT" != /* ]]; then
  OUTPUT="$ROOT/$OUTPUT"
fi

if [[ ! -f "$SOURCE/formula-price-sync.php" || ! -f "$SOURCE/composer.json" ]]; then
  echo "Canonical plugin source is missing: $SOURCE" >&2
  exit 1
fi

if [[ -e "$OUTPUT" ]]; then
  echo "Refusing to overwrite existing release artifact: $OUTPUT" >&2
  exit 1
fi

WORK="$(mktemp -d "${TMPDIR:-/tmp}/ratematic-release.XXXXXX")"
STAGE="$WORK/formula-price-sync"
mkdir -p "$STAGE" "$(dirname "$OUTPUT")"

# Copy production files only. Composer metadata is copied back temporarily below
# to generate a production-only vendor/autoload.php for the installable archive.
tar -C "$SOURCE" \
  --exclude='./.git' \
  --exclude='./vendor' \
  --exclude='./tests' \
  --exclude='./coverage' \
  --exclude='./.phpunit.result.cache' \
  --exclude='./phpunit.xml' \
  --exclude='./patchwork.json' \
  --exclude='./composer.json' \
  --exclude='./composer.lock' \
  -cf - . | tar -C "$STAGE" -xf -

cp "$SOURCE/composer.json" "$STAGE/composer.json"
if [[ -f "$SOURCE/composer.lock" ]]; then
  cp "$SOURCE/composer.lock" "$STAGE/composer.lock"
fi
composer install \
  --working-dir="$STAGE" \
  --no-dev \
  --no-interaction \
  --prefer-dist \
  --optimize-autoloader \
  --no-progress

if [[ ! -f "$STAGE/vendor/autoload.php" ]]; then
  echo "Production Composer autoloader was not generated." >&2
  exit 1
fi

# Keep all generated staging files; exclude Composer build manifests from the ZIP.
(
  cd "$WORK"
  zip -qr "$OUTPUT" formula-price-sync -x 'formula-price-sync/composer.json' 'formula-price-sync/composer.lock'
)

python3 - "$OUTPUT" <<'PY'
import sys
import zipfile
from pathlib import PurePosixPath

archive = sys.argv[1]
with zipfile.ZipFile(archive) as bundle:
    names = bundle.namelist()
    roots = {PurePosixPath(name).parts[0] for name in names if name and not name.startswith('/')}
    if roots != {'formula-price-sync'}:
        raise SystemExit(f'Unexpected ZIP roots: {sorted(roots)}')
    required = {
        'formula-price-sync/formula-price-sync.php',
        'formula-price-sync/vendor/autoload.php',
    }
    missing = required.difference(names)
    if missing:
        raise SystemExit(f'Missing required package files: {sorted(missing)}')
    forbidden = [name for name in names if '/tests/' in name or name.endswith('/phpunit.xml') or '/coverage/' in name or name.endswith('/.phpunit.result.cache')]
    if forbidden:
        raise SystemExit(f'Development artifacts found in ZIP: {forbidden[:10]}')
    bad = bundle.testzip()
    if bad:
        raise SystemExit(f'ZIP CRC check failed at {bad}')
print(f'Validated {archive}: {len(names)} entries, one plugin root, production autoloader present.')
PY

echo "Built $OUTPUT"
echo "Staging retained at $WORK; no existing files were removed."
