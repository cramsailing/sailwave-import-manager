#!/bin/bash
# Functional checks for "Check for new files now" on Post Results (issue #3), as NON-administrator accounts.
# LOCAL dev site only. Needs ./dev/up.sh and ./dev/install.sh. Uses dev/inbox, the mail catcher and the
# real scheduler command. Takes about a minute, because it waits out the spacing between checks.
cd "$(dirname "$0")"
U=http://localhost:8080
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
has() { if text < /tmp/cn-last.html | grep -q "$2"; then ok "$1"; else bad "$1 (no '$2' on the page)"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
text() { sed 's/<[^>]*>/ /g' | tr -s ' \n' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
mail_subjects() { curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; print("\n".join(m["Subject"] for m in json.load(sys.stdin)["messages"]))'; }
run_task() { docker compose exec -T -u www-data joomla php cli/joomla.php scheduler:run --id="$TASK" --live-site=https://example.org 2>&1; }

./seed-fixtures.sh >/dev/null
python3 -I ./set_option.py /var/sailwave-inbox >/dev/null
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
UP=${PFX}sailwaveimport_uploads
GAP=10
opts() { DB "UPDATE ${PFX}extensions SET params=JSON_SET(params,$1) WHERE element='com_sailwaveimport' AND type='component'"; }
opts "'\$.notify_emails','notify@example.org','\$.notify_groups',JSON_ARRAY(),'\$.stability_seconds',10,'\$.manual_check_seconds',$GAP,'\$.auto_post',0"
DB "DELETE FROM $UP WHERE source_type='ftp'"
docker compose exec -T joomla sh -c 'rm -rf /var/sailwave-inbox/* /var/sailwave-inbox/.taken /var/sailwave-inbox/.pickup*; mkdir -p /var/sailwave-inbox/club-scoring; chown -R www-data /var/sailwave-inbox'
I=../dev/inbox/club-scoring

# Authors may post; a plain member may not.
DB "UPDATE ${PFX}assets SET rules='{\"core.manage\":{\"6\":1},\"sailwaveimport.post\":{\"3\":1},\"sailwaveimport.manage\":{\"4\":1}}' WHERE name='com_sailwaveimport'"
mkuser() { docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=$1 --password='test-password-12345' --name="$2" --email=$1@example.org --usergroup=$3 >/dev/null 2>&1; }
mkuser cnposter 'Poster Checknow' Author; mkuser cnmember 'Member Checknow' Registered
login() { # jar user
  T=$(curl -sL -c "$1" "$U/index.php?option=com_users&view=login" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
  curl -sL -b "$1" -c "$1" -o /dev/null -d "username=$2&password=test-password-12345&return=&$T=1&task=user.login&option=com_users" "$U/index.php?option=com_users&task=user.login"
}
P=$(mktemp); M=$(mktemp); login $P cnposter; login $M cnmember
POST="$U/index.php?option=com_sailwaveimport&view=post"
CHECK="$U/index.php?option=com_sailwaveimport&task=upload.checknow"
press() { # jar  -> page after the redirect in /tmp/cn-last.html
  local t; t=$(curl -sL -b "$1" "$POST" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
  curl -sL -b "$1" -c "$1" -d "$t=1" -o /tmp/cn-last.html "$CHECK"; }
# A minute old, so the pickup takes it. BSD (macOS) and GNU date spell this differently.
age() { touch -t "$(date -v-1M +%Y%m%d%H%M.%S 2>/dev/null || date -d '-1 minute' +%Y%m%d%H%M.%S)" "$1"; }
settled() { cp "$FX/$1" "$I/$2"; printf '\n<!-- %s -->\n' "$2-$RANDOM" >> "$I/$2"; age "$I/$2"; }
TASK=$(DB "SELECT id FROM ${PFX}scheduler_tasks WHERE type='sailwaveimport.pickup' LIMIT 1")
DB "UPDATE ${PFX}extensions SET enabled=1 WHERE element='sailwaveimport' AND folder='task'"
DB "UPDATE ${PFX}scheduler_tasks SET locked=NULL,state=1 WHERE id=$TASK"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null

# the button and who may use it
curl -sL -b $P "$POST" > /tmp/cn-last.html
has "Post Results shows the button" "Check for new files now"
has "Post Results explains the wait for a file still arriving" "left until it has finished arriving"
curl -sL -b $M "$POST" | text | grep -q "Check for new files now" && bad "a member sees the button" || ok "a member does not see the button"
MT=$(curl -sL -b $M "$U/index.php?option=com_users&view=profile" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
check "member cannot run a check" "$(code -b $M -d "$MT=1" "$CHECK")" 403
check "guest is sent to log in" "$(code -d "x=1" "$CHECK")" 303
check "a request without the form token is refused" "$(curl -sL -b $P -d "x=1" "$CHECK" | text | grep -c 'token')" 1

# an empty inbox, then a second press straight away
press $P
has "empty inbox: told there is nothing new" "No new files."
press $P
has "a second press straight away is refused with the time to wait" "You can check again in"
check "the mark is a dot-file the senders cannot see" "$(ls -A ../dev/inbox | grep -c '^\.pickup-checked$')" 1

# a settled file and one still arriving
sleep $((GAP + 1))
settled results-v2.html results.html
cp $FX/results-provisional.html $I/fresh.html; printf '\n<!-- fresh %s -->\n' $RANDOM >> $I/fresh.html
press $P
has "the settled file is reported as waiting" "1 new file is waiting for you."
has "the fresh file is reported as still arriving" "1 file is still arriving"
has "the person is told when to check again" "Check again in $GAP seconds"
check "the settled file is stored as waiting" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp' AND state='waiting'")" 1
check "the fresh file is still in the inbox" "$(ls $I | grep -c '^fresh.html$')" 1
check "the settled file left the inbox" "$(ls $I | grep -c '^results.html$')" 0
sleep 1; mail_subjects | grep -qi "waiting" && ok "the arrival email went out, as for a scheduled run" || bad "arrival email"
curl -sL -b $P "$POST" | text | grep -q "results.html" && ok "the new file is on Post Results" || bad "new file listed"

# another run holds the lock: the button and the scheduler both stand back
sleep $((GAP + 1))
age $I/fresh.html
docker compose exec -d joomla flock /var/sailwave-inbox/.pickup.lock sleep 15
sleep 1
press $P
has "while another run is going the button says so" "A check is already running"
run_task >/dev/null
docker compose exec -T joomla sh -c 'grep "Task>" /var/www/html/administrator/logs/joomla_scheduler.php | tail -1' | grep -q '"busy":1' && ok "the scheduled run stands back while another run is going" || bad "scheduled run while locked"
check "a busy scheduled run is not a failure" "$(DB "SELECT last_exit_code FROM ${PFX}scheduler_tasks WHERE id=$TASK")" 0
check "nothing was taken while the lock was held" "$(ls $I | grep -c '^fresh.html$')" 1
sleep 15
press $P
has "once the other run ends, a press works without waiting again" "1 new file is waiting for you."
check "the formerly fresh file is now taken" "$(ls $I | grep -c '^fresh.html$')" 0

# the scheduled run is not spaced out by checks by hand
settled results.html another.html
DB "UPDATE ${PFX}scheduler_tasks SET locked=NULL WHERE id=$TASK"
OUT=$(run_task)
check "a scheduled run straight after a press still takes files" "$(ls $I | grep -c '^another.html$')" 0

# an identical re-send
sleep $((GAP + 1))
cp $(ls -t ../dev/inbox/.taken/club-scoring/* | head -1) $I/again.html; age $I/again.html
press $P
has "an identical re-send is reported as already received" "1 file had already been received."

# not set up
sleep $((GAP + 1))
opts "'\$.inbox_path',''"
press $P
has "with no inbox set the person is told to ask the administrator" "The inbox folder is not set up"
opts "'\$.inbox_path','/var/sailwave-inbox'"

docker compose exec -T joomla sh -c 'cat /var/www/html/administrator/logs/com_sailwaveimport.php' | grep -q "Check for new files by user" && ok "checks by hand are in the component log" || bad "log line"

rm -f $P $M /tmp/cn-*.html
exit $fail
