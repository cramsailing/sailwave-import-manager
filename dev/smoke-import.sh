#!/bin/bash
# Functional checks for Import older results (bulk import) against the LOCAL dev site.
# Needs ./dev/up.sh and ./dev/install.sh. Creates test data there and removes it again by undoing.
cd "$(dirname "$0")"
B=http://localhost:8080/administrator/index.php
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
text() { sed 's/<[^>]*>/ /g' | tr -s ' \n' ' '; }
has() { if text < "$PAGE" | grep -q "$2"; then ok "$1"; else bad "$1 (no '$2' on the page)"; fi; }

./seed-fixtures.sh >/dev/null
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
R=${PFX}sailwaveimport_regattas; UP=${PFX}sailwaveimport_uploads
DB "DELETE FROM $UP WHERE source_type='import'"; DB "DELETE FROM $R WHERE season=2019"

W=$(mktemp -d); mkdir "$W/old"; PAGE="$W/page.html"; J="$W/jar"
LC_ALL=C sed 's/2027/2019/g' $FX/results-v2.html > "$W/old/a.html"
LC_ALL=C sed 's/2027/2019/g' $FX/results.html > "$W/old/b.html"
LC_ALL=C sed 's/2027/2019/g' $FX/results-provisional.html > "$W/old/c.html"
printf 'season,name,date,file,notes\n2019,Example Cup,2019-06-12,a.html,x\n2019,Example Cup,7/19/2019,b.html,\n2019,Late Cup,2019-09-01,c.html,\n' > "$W/old/list.csv"
(cd "$W" && zip -qr good.zip old)
printf 'season,name,date,file\n2019,Missing Cup,2019-06-12,nowhere.html\n2019,Example Cup,2019-06-12,a.html\n' > "$W/list.csv"
(cd "$W" && cp old/a.html . && zip -q broken.zip list.csv a.html)

T=$(curl -s -c "$J" "$B" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
curl -s -b "$J" -c "$J" -o /dev/null -d "username=devadmin&passwd=${DEV_ADMIN_PASSWORD:-dev-admin-password-1}&option=com_login&task=login&return=&$T=1" "$B"
VIEW="$B?option=com_sailwaveimport&view=import"
token() { curl -sL -b "$J" "$VIEW" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2; }
send() { # task zip [accept]
  curl -sL -b "$J" -c "$J" -F "archive=@$2" -F "task=$1" -F "accept=${3:-0}" -F "$(token)=1" -o "$PAGE" "$B?option=com_sailwaveimport"; }
count() { DB "SELECT COUNT(*) FROM $UP WHERE source_type='import'"; }
regattas() { DB "SELECT COUNT(*) FROM $R WHERE season=2019"; }

send import.check "$W/good.zip"
has "check only reports the plan" "New regattas: 3. Into existing regattas: 0. Left out: 0. Errors: 0. With warnings: 0."
check "check only changes nothing" "$(count) $(regattas)" "0 0"

send import.check "$W/broken.zip"
has "a missing file is reported" "The file is not in the zip."
printf 'season,name,date,file\n2019,Not Sailwave,2019-06-12,plain.html\n' > "$W/list.csv"
echo '<html><body><table><tr><td>x</td></tr></table></body></html>' > "$W/plain.html"
(cd "$W" && zip -q plain.zip list.csv plain.html)
send import.check "$W/plain.zip"
check "a rejected file says why, in words" "$(grep -c 'COM_SAILWAVEIMPORT_' "$PAGE")" 0
send import.import "$W/broken.zip" 1
has "nothing is imported while a line has an error" "Fix the lines marked Error first."
check "and nothing was" "$(count) $(regattas)" "0 0"

send import.import "$W/good.zip"
has "import" "Imported 3 files."
check "three files are live" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='import' AND state='current'")" 3
check "a repeated name gets its own address" "$(DB "SELECT GROUP_CONCAT(alias ORDER BY alias) FROM $R WHERE season=2019")" "example-cup,example-cup-2,late-cup"
ID=$(DB "SELECT id FROM $R WHERE season=2019 AND alias='example-cup'")
check "guest cannot see the earlier season" "$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:8080/index.php?option=com_sailwaveimport&task=file.serve&id=$ID")" 403

send import.import "$W/good.zip" 1
has "running it again imports nothing" "There is nothing new to import."

# a later upload to one of the regattas survives the undo, and so does its regatta
DB "UPDATE $UP SET state='replaced' WHERE source_type='import' AND regatta_id=$ID"
DB "INSERT INTO $UP (regatta_id,slot,state,source_type,source,original_name,received,sha256,size,content) VALUES ($ID,1,'current','form','1','later.html',NOW(),REPEAT('a',64),1,'x')"
BATCH=$(DB "SELECT DISTINCT source FROM $UP WHERE source_type='import'")
undo() { curl -sL -b "$J" -c "$J" -d "batch=$BATCH" -d "task=import.undo" -d "confirm=$1" -d "$(token)=1" -o "$PAGE" "$B?option=com_sailwaveimport"; }
undo 0; has "undo needs the tick" "Tick the box to confirm."
check "nothing removed without it" "$(count)" 3
undo 1; has "undo" "Removed 3 files and 2 regattas."
check "the regatta with a later file is kept" "$(regattas) $(DB "SELECT original_name FROM $UP WHERE regatta_id=$ID")" "1 later.html"

check "a guest is refused the screen" "$(curl -s "$VIEW" | grep -c 'name="archive"')" 0

DB "DELETE FROM $UP WHERE regatta_id=$ID"; DB "DELETE FROM $R WHERE season=2019"; rm -rf "$W"
exit $fail
