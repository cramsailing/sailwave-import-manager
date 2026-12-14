#!/bin/bash
# Functional checks for taking down live results, putting them back and deleting stored versions (issue #4),
# as NON-administrator accounts. LOCAL dev site only. Needs ./dev/up.sh and ./dev/install.sh. Reseeds the fixtures.
cd "$(dirname "$0")"
U=http://localhost:8080
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
text() { sed 's/<[^>]*>/ /g' | tr -s ' \n' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
mail_subjects() { curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; print("\n".join(m["Subject"] for m in json.load(sys.stdin)["messages"]))'; }

./seed-fixtures.sh >/dev/null
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
R=${PFX}sailwaveimport_regattas; UP=${PFX}sailwaveimport_uploads
DB "DELETE FROM $UP WHERE source <> 'seed'"
REG=$(DB "SELECT id FROM $R WHERE alias='example-v2'"); SEASON=$(DB "SELECT season FROM $R WHERE id=$REG")
FIRST=$(DB "SELECT id FROM $UP WHERE regatta_id=$REG AND state='current'")
state() { DB "SELECT COALESCE((SELECT state FROM $UP WHERE id=$1),'gone')"; }

# Authors may post; Editors (children of Author) may also manage versions. A plain member may do neither.
DB "UPDATE ${PFX}assets SET rules='{\"core.manage\":{\"6\":1},\"sailwaveimport.post\":{\"3\":1},\"sailwaveimport.manage\":{\"4\":1}}' WHERE name='com_sailwaveimport'"
# Send the emails to a throwaway address the mail catcher receives (other options are left as they are).
DB "UPDATE ${PFX}extensions SET params=JSON_SET(IF(params IN ('','{}'),'{}',params),'\$.notify_emails','notify@example.org') WHERE element='com_sailwaveimport' AND type='component'"
mkuser() { docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=$1 --password='test-password-12345' --name="$2" --email=$1@example.org --usergroup=$3 >/dev/null 2>&1; }
mkuser tdposter 'Poster Takedown' Author; mkuser tdmanager 'Manager Takedown' Editor; mkuser tdmember 'Member Takedown' Registered
login() { # jar user
  T=$(curl -sL -c "$1" "$U/index.php?option=com_users&view=login" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
  curl -sL -b "$1" -c "$1" -o /dev/null -d "username=$2&password=test-password-12345&return=&$T=1&task=user.login&option=com_users" "$U/index.php?option=com_users&task=user.login"
}
P=$(mktemp); MG=$(mktemp); M=$(mktemp); login $P tdposter; login $MG tdmanager; login $M tdmember
tok() { curl -sL -b "$1" "$U/index.php?option=com_sailwaveimport&view=review&id=$2" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2; }
act() { # jar task id [extra]   -> page text in /tmp/td-last.html
  local t; t=$(tok "$1" "$3"); curl -sL -b "$1" -c "$1" -d "id=$3&$t=1${4:+&$4}" -o /tmp/td-last.html "$U/index.php?option=com_sailwaveimport&task=upload.$2"; }
PAGE="$U/index.php?option=com_sailwaveimport&view=regatta&season=$SEASON&id=$REG"
FILE="$U/index.php?option=com_sailwaveimport&task=file.serve&id=$REG"
POST="$U/index.php?option=com_sailwaveimport&view=post"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null

# the first and only version is live: this is the case "Put the old one back" cannot fix
check "setup: one live version and nothing earlier" "$(DB "SELECT COUNT(*) FROM $UP WHERE regatta_id=$REG")" 1
curl -sL -b $P "$POST" | text | grep -q "Take down" && ok "Post Results offers Take down for live results" || bad "Take down offered"
curl -sL -b $P "$U/index.php?option=com_sailwaveimport&view=review&id=$FIRST" | text | grep -q "Take these results off the site" && ok "the live file's page has the take-down panel" || bad "take-down panel"

# who may take down
MT=$(curl -sL -b $M "$U/index.php?option=com_users&view=profile" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
check "member cannot take down" "$(code -b $M -d "id=$FIRST&confirm=1&$MT=1" "$U/index.php?option=com_sailwaveimport&task=upload.takedown")" 403
check "guest cannot take down" "$(code -d "id=$FIRST&confirm=1" "$U/index.php?option=com_sailwaveimport&task=upload.takedown")" 303
check "still live after refused attempts" "$(state $FIRST)" current

# confirmation is required
act $P takedown $FIRST
check "without the confirmation tick nothing changes" "$(state $FIRST)" current
text < /tmp/td-last.html | grep -q "Tick the box to confirm" && ok "the person is told to confirm" || bad "confirm message"

# take down
act $P takedown $FIRST confirm=1
check "poster takes it down" "$(state $FIRST)" withdrawn
text < /tmp/td-last.html | grep -q "The results are off the site" && ok "the person is told it is off the site and kept" || bad "taken-down message"
curl -sL "$PAGE" | text | grep -q "Results will be posted here" && ok "public page says results will be posted here" || bad "public page after take-down"
check "the results file is no longer served" "$(code "$FILE")" 404
curl -sL -b $P "$POST" | text | grep -q "Taken down" && ok "Post Results shows it as taken down" || bad "taken-down chip"
check "a poster can still preview the taken-down file" "$(code -b $P "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$FIRST")" 200
check "a member cannot preview it" "$(code -b $M "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$FIRST")" 403
sleep 1; mail_subjects | grep -q "Results taken down" && ok "an email says the results were taken down" || bad "take-down email"
docker compose exec -T joomla sh -c 'cat /var/www/html/administrator/logs/com_sailwaveimport.php' | grep -q "Taken down: upload $FIRST" && ok "the take-down is in the component log" || bad "take-down log line"

# an identical re-send is not posted again
SEEDFILE=$(DB "SELECT original_name FROM $UP WHERE id=$FIRST")
UT=$(curl -sL -b $P "$U/index.php?option=com_sailwaveimport&view=upload" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
curl -sL -b $P -c $P -F "file=@$FX/$SEEDFILE" -F "regatta_id=$REG" -F "$UT=1" -o /tmp/td-last.html "$U/index.php?option=com_sailwaveimport&task=upload.save"
text < /tmp/td-last.html | grep -q "already been received" && ok "sending the same file again is recognised as already received" || bad "re-send duplicate"
check "and is not stored or posted again" "$(DB "SELECT COUNT(*) FROM $UP WHERE regatta_id=$REG")" 1

# put it back while the page is empty
act $P restore $FIRST
check "poster puts the taken-down file back" "$(state $FIRST)" current
check "it is served again" "$(code "$FILE")" 200

# a new file goes live after a take-down; putting the old one back over it needs manage
act $P takedown $FIRST confirm=1
cp $FX/results.html /tmp/td-new.html; printf '\n<!-- takedown smoke -->\n' >> /tmp/td-new.html
UT=$(curl -sL -b $P "$U/index.php?option=com_sailwaveimport&view=upload" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
curl -sL -b $P -c $P -F "file=@/tmp/td-new.html" -F "regatta_id=$REG" -F "$UT=1" -o /dev/null "$U/index.php?option=com_sailwaveimport&task=upload.save"
NEW=$(DB "SELECT MAX(id) FROM $UP"); act $P publish $NEW "regatta_id=$REG&acknowledge=1"
check "a new file goes live after a take-down" "$(state $NEW)" current
act $P restore $FIRST
check "poster cannot put a taken-down file back over live results" "$(state $FIRST)" withdrawn
text < /tmp/td-last.html | grep -q "permission to manage versions" && ok "the poster is told why" || bad "put-back refusal message"
act $MG restore $FIRST
check "a manager can" "$(state $FIRST)" current
check "and what was live is kept as an earlier version" "$(state $NEW)" replaced

# delete: managers only, never the live version, confirmed
curl -sL -b $P "$U/index.php?option=com_sailwaveimport&view=review&id=$NEW" | text | grep -q "Delete this file for good" && bad "poster sees no delete panel" || ok "poster sees no delete panel"
curl -sL -b $MG "$U/index.php?option=com_sailwaveimport&view=review&id=$NEW" | text | grep -q "Delete this file for good" && ok "manager sees the delete panel" || bad "manager delete panel"
curl -sL -b $MG "$U/index.php?option=com_sailwaveimport&view=review&id=$FIRST" | text | grep -q "Delete this file for good" && bad "no delete panel on the live file" || ok "no delete panel on the live file"
act $P delete $NEW confirm=1
check "poster cannot delete" "$(state $NEW)" replaced
act $MG delete $FIRST confirm=1
check "manager cannot delete the live version" "$(state $FIRST)" current
text < /tmp/td-last.html | grep -q "Take them down first" && ok "the manager is told to take it down first" || bad "delete-live message"
act $MG delete $NEW
check "without the confirmation tick nothing is deleted" "$(state $NEW)" replaced
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null
act $MG delete $NEW confirm=1
check "manager deletes an earlier version" "$(state $NEW)" gone
check "the live version is untouched" "$(state $FIRST)" current
sleep 1; mail_subjects | grep -q "A stored results file was deleted" && ok "an email says a file was deleted" || bad "delete email"
docker compose exec -T joomla sh -c 'cat /var/www/html/administrator/logs/com_sailwaveimport.php' | grep -q "Deleted: upload $NEW" && ok "the deletion is in the component log" || bad "delete log line"

rm -f $P $MG $M /tmp/td-*.html
exit $fail
