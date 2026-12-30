#!/usr/bin/env bash
# Build the installable ZIP into dist/. Needs msgfmt (gettext) and zip.
set -euo pipefail
cd "$(dirname "$0")/.."

slug=kestner-backup-heartbeat
version=$(sed -n 's/^ \* Version: *//p' "$slug/$slug.php" | tr -d '[:space:]')
stable=$(sed -n 's/^Stable tag: *//p' "$slug/readme.txt" | tr -d '[:space:]')

[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "No usable version in the plugin header" >&2; exit 1; }
[[ "$version" == "$stable" ]] || { echo "Stable tag $stable differs from version $version" >&2; exit 1; }
grep -qx "= $version =" "$slug/readme.txt" || { echo "No changelog entry for $version" >&2; exit 1; }

rm -rf dist
mkdir -p dist
cp -r "$slug" dist/
cp LICENSE "dist/$slug/license.txt"
msgfmt --check -o "dist/$slug/languages/$slug-de_DE.mo" "dist/$slug/languages/$slug-de_DE.po"
cp "dist/$slug/languages/$slug-de_DE.mo" "dist/$slug/languages/$slug-de_DE_formal.mo"
(cd dist && zip -qr "$slug-$version.zip" "$slug")
echo "$version"
