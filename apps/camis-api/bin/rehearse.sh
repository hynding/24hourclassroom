#!/usr/bin/env bash
# The cutover's data move, for a rehearsal on staging (README: "Cutover: moving the live data").
#
#   bin/rehearse.sh <camis app dir> <old api dir>
#
# The camis app's .env must name its own, rehearsal-only database (DB_DATABASE) and the old one
# (LEGACY_DB_DATABASE). It EMPTIES the camis app's database first, then imports, copies the
# uploaded files and checks both. It only reads the old database and files. It refuses an app
# whose APP_ENV is production unless ALLOW_PRODUCTION=1.
set -euo pipefail
app="${1:?camis app dir}"
old="${2:?old api dir}"
php="${PHP:-php}"
cd "$app"

env_of() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"'; }
[[ -f artisan && -f "$old/artisan" ]] || { echo "both directories must be Laravel apps" >&2; exit 1; }
if [[ "$(env_of APP_ENV)" == "production" && "${ALLOW_PRODUCTION:-}" != "1" ]]; then
  echo "APP_ENV is production: set ALLOW_PRODUCTION=1 for the real cutover" >&2; exit 1
fi
db="$(env_of DB_DATABASE)"; legacy="$(env_of LEGACY_DB_DATABASE)"
[[ -n "$legacy" && "$db" != "$legacy" ]] || { echo "set LEGACY_DB_DATABASE, different from DB_DATABASE" >&2; exit 1; }

echo "== emptying $db and migrating"
"$php" artisan migrate:fresh --force
"$php" artisan db:seed --class='Database\Seeders\RolePermissionSeeder' --force
echo "== importing from $legacy"
"$php" artisan legacy:import --force
echo "== copying uploaded files"
rsync -a "$old/storage/app/" storage/app/
"$php" artisan storage:link --force
echo "== checking"
"$php" artisan legacy:check
