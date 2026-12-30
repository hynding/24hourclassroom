#!/usr/bin/env bash
# Generate the API from camis.json and, given a directory, make it a runnable Laravel app there.
#
#   bin/build-app.sh            camis build into generated/filament
#   bin/build-app.sh /tmp/app   ... then scaffold a Laravel host app at /tmp/app (once) and copy
#                               the generated overlay into it
#
# camis comes from CAMIS_DIR when set (a local checkout), else from hynding/camis at the commit in
# CAMIS_REF, cloned once into .camis/.
set -euo pipefail
here="$(cd "$(dirname "$0")/.." && pwd)"
cd "$here"

if [[ -z "${CAMIS_DIR:-}" ]]; then
  CAMIS_DIR="$here/.camis"
  ref="$(tr -d '[:space:]' < CAMIS_REF)"
  if [[ ! -d "$CAMIS_DIR/.git" ]]; then
    git clone --quiet https://github.com/hynding/camis.git "$CAMIS_DIR"
  fi
  if [[ "$(git -C "$CAMIS_DIR" rev-parse HEAD)" != "$ref" ]]; then
    git -C "$CAMIS_DIR" fetch --quiet origin "$ref"
    git -C "$CAMIS_DIR" checkout --quiet --detach "$ref"
    (cd "$CAMIS_DIR" && corepack enable >/dev/null 2>&1 || true; pnpm install --frozen-lockfile --silent)
  fi
fi
camis=(node "$CAMIS_DIR/packages/cli/bin/camis.mjs")

"${camis[@]}" build

app="${1:-}"
[[ -z "$app" ]] && exit 0
if [[ ! -f "$app/artisan" ]]; then
  "${camis[@]}" scaffold filament "$app" --name 24hourclassroom-api
fi
# Take away what the last copy put there first, so a file a rebuild no longer writes (a migration
# whose number moved, say) does not linger.
record="$app/.camis-api-overlay"
if [[ -f "$record" ]]; then
  while IFS= read -r path; do rm -f "$app/$path"; done < "$record"
fi
cp -R generated/filament/. "$app/"
(cd generated/filament && find . -type f | sed 's|^\./||') > "$record"
(cd "$app" && composer dump-autoload --quiet)
echo "✓ app at $app"
