#!/bin/sh
# Build the installable package into build/pkg_sailwaveimport.zip
set -e
cd "$(dirname "$0")/.."
rm -rf build/work && mkdir -p build/work/packages build/work/language
(cd src/com_sailwaveimport && zip -qr ../../build/work/packages/com_sailwaveimport.zip . -x '.DS_Store')
(cd src/plg_task_sailwaveimport && zip -qr ../../build/work/packages/plg_task_sailwaveimport.zip . -x '.DS_Store')
cp src/pkg_sailwaveimport.xml src/pkg_script.php build/work/
cp -R src/language/en-GB build/work/language/
(cd build/work && rm -f ../pkg_sailwaveimport.zip && zip -qr ../pkg_sailwaveimport.zip .)
rm -rf build/work
echo "Built build/pkg_sailwaveimport.zip"
