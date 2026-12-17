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
# Offer it to installed sites. A version already tagged is published: its zip and checksum must not change.
if git rev-parse -q --verify "refs/tags/v$VERSION" >/dev/null; then
  echo "v$VERSION is already tagged: updates/ left as it is."
else
  python3 -I scripts/update_entry.py "$VERSION" "$(cut -d' ' -f1 "$OUT.sha256")"
  echo "Wrote the $VERSION entry in updates/pkg_sailwaveimport.xml."
  echo "Publish this zip as release v$VERSION first, then merge the entry to main."
fi
