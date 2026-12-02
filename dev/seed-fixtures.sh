#!/bin/sh
# Load the synthetic fixtures into the LOCAL dev database as posted results, so the public pages can be
# tried before the pickup and upload form exist. Safe to run again. Local development only.
set -e
cd "$(dirname "$0")"
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
R="${PFX}sailwaveimport_regattas"; U="${PFX}sailwaveimport_uploads"

DB "DELETE FROM $U WHERE regatta_id IN (SELECT id FROM $R WHERE alias LIKE 'example-%')"
DB "DELETE FROM $R WHERE alias LIKE 'example-%'"

# alias | season | name | date | match text | fixture file | template kind | charset
seed() {
  DB "INSERT INTO $R (season,name,alias,regatta_date,match_text,published,created) VALUES ($2,'$3','$1','$4','$5',1,NOW())"
  [ -n "$6" ] || return 0
  ID=$(DB "SELECT id FROM $R WHERE alias='$1' AND season=$2")
  FILE=../tests/fixtures/$6
  HEX=$(xxd -p "$FILE" | tr -d '\n')
  SHA=$(shasum -a 256 "$FILE" | cut -d' ' -f1)
  SIZE=$(wc -c < "$FILE" | tr -d ' ')
  DB "INSERT INTO $U (regatta_id,slot,state,source_type,source,original_name,received,sha256,size,charset,template_kind,content) VALUES ($ID,1,'current','form','seed','$6',NOW(),'$SHA',$SIZE,'$8','$7',UNHEX('$HEX'))"
}
seed example-v2       2027 'Example Regatta (Results V2)' 2027-06-12 'Example Regatta' results-v2.html results_v2 ISO-8859-1
seed example-results  2027 'Example Regatta (Results)'    2027-06-19 'Example Regatta' results.html    results    ISO-8859-1
seed example-blog     2027 'Example Regatta (blog)'       2027-06-26 'Example Regatta' blog.html       blog       ''
seed example-probe    2027 'Isolation probe'              2027-07-03 'Probe Cup'       isolation-probe.html results_v2 ISO-8859-1
seed example-empty    2027 'Example, not posted yet'      2027-07-10 'Example'         ''              ''         ''
seed example-2026     2026 'Example Regatta 2026'         2026-06-13 'Example Regatta' results-v2.html results_v2 ISO-8859-1
echo "Seeded regattas (id, season, alias):"; DB "SELECT id, season, alias FROM $R WHERE alias LIKE 'example-%' ORDER BY id"
echo "Page:  http://localhost:8080/index.php?option=com_sailwaveimport&view=regatta&season=<season>&id=<id>"
echo "File:  http://localhost:8080/index.php?option=com_sailwaveimport&task=file.serve&id=<id>"
