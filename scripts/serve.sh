#!/usr/bin/env bash
# Dev server with raised upload limits (MP3 / photos).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
export PHP_INI_SCAN_DIR=":${ROOT}/.php"
exec php spark serve --host "${1:-127.0.0.1}" --port "${2:-8080}"
