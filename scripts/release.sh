#!/bin/sh
# Build the release zip, named with the version in the package manifest, and write its checksum.
# Usage: scripts/release.sh
set -e
cd "$(dirname "$0")/.."
VERSION=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' src/pkg_sailwaveimport.xml | head -1)
[ -n "$VERSION" ] || { echo "No version found in src/pkg_sailwaveimport.xml" >&2; exit 1; }
for f in src/com_sailwaveimport/sailwaveimport.xml src/plg_task_sailwaveimport/sailwaveimport.xml; do
  V=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$f" | head -1)
  [ "$V" = "$VERSION" ] || { echo "$f has version $V, the package has $VERSION" >&2; exit 1; }
done
./scripts/build.sh >/dev/null
OUT="build/pkg_sailwaveimport-$VERSION.zip"
mv build/pkg_sailwaveimport.zip "$OUT"
(cd build && shasum -a 256 "pkg_sailwaveimport-$VERSION.zip" > "pkg_sailwaveimport-$VERSION.zip.sha256")
echo "Built $OUT"
cat "$OUT.sha256"
