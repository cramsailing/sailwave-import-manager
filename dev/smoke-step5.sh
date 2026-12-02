#!/bin/bash
# Pickup checks on the LOCAL dev site: files dropped in the inbox are found once, a file still being
# written is skipped, an identical re-send is ignored, rejects and arrivals send email. Uses the real
# scheduler command. Needs ./dev/up.sh and ./dev/install.sh.
cd "$(dirname "$0")"
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
UP=${PFX}sailwaveimport_uploads
mail_count() { curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; print(json.load(sys.stdin)["total"])'; }
mail_subjects() { curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; print("\n".join(m["Subject"] for m in json.load(sys.stdin)["messages"]))'; }
run_task() { docker compose exec -T -u www-data joomla php cli/joomla.php scheduler:run --id="$TASK" --live-site=https://example.org 2>&1; }

./seed-fixtures.sh >/dev/null
python3 -I ./set_option.py /var/sailwave-inbox >/dev/null
# Recipients: an extra address list, no groups. Merge into the saved options.
DB "UPDATE ${PFX}extensions SET params=JSON_SET(params,'$.notify_emails','scorer-team@example.org, scorer-team@example.org','$.notify_groups',JSON_ARRAY(),'$.stability_seconds',10) WHERE element='com_sailwaveimport'"
DB "DELETE FROM $UP WHERE source_type='ftp'"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null
docker compose exec -T joomla sh -c 'rm -rf /var/sailwave-inbox/* /var/sailwave-inbox/.taken; mkdir -p /var/sailwave-inbox/club-scoring; chown -R www-data /var/sailwave-inbox'

TASK=$(DB "SELECT id FROM ${PFX}scheduler_tasks WHERE type='sailwaveimport.pickup' LIMIT 1")
if [ -z "$TASK" ]; then
  DB "INSERT INTO ${PFX}scheduler_tasks (asset_id,title,type,execution_rules,cron_rules,state,next_execution,priority,ordering,cli_exclusive,params,created,created_by) VALUES (0,'Sailwave inbox pickup','sailwaveimport.pickup','{\"rule-type\":\"interval-minutes\",\"interval-minutes\":5}','{\"type\":\"interval\",\"exp\":\"PT5M\"}',1,NOW(),0,0,0,'{}',NOW(),0)"
  TASK=$(DB "SELECT id FROM ${PFX}scheduler_tasks WHERE type='sailwaveimport.pickup' LIMIT 1")
fi
# An upgrade leaves the plugin as the site had it; a fresh install enables it. Enable it here for the test.
DB "UPDATE ${PFX}extensions SET enabled=1 WHERE element='sailwaveimport' AND folder='task'"
DB "UPDATE ${PFX}scheduler_tasks SET locked=NULL,state=1 WHERE id=$TASK"
check "the task is registered and the plugin is enabled" "$(DB "SELECT enabled FROM ${PFX}extensions WHERE element='sailwaveimport' AND folder='task'")" 1

I=../dev/inbox/club-scoring
cp $FX/results-v2.html $I/results.html
printf '\n<!-- sent once -->\n' >> $I/results.html
cp $FX/not-sailwave.html $I/notes.html
cp $FX/results-provisional.html $I/fresh.html; printf '\n<!-- fresh -->\n' >> $I/fresh.html
sleep 12   # past the 10 second stability wait for the first two...
touch $I/fresh.html   # ...but this one is still "being written"
ln -s /etc/passwd $I/link.html 2>/dev/null

OUT=$(run_task); echo "$OUT" | grep -qi "error\|fail" && echo "$OUT" | head -5
check "arrival stored as waiting" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp' AND state='waiting'")" 1
check "rejected file stored as rejected" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp' AND state='rejected'")" 1
check "sender folder is recorded" "$(DB "SELECT DISTINCT source FROM $UP WHERE source_type='ftp'")" club-scoring
check "file still being written is left in the inbox" "$(ls $I | grep -c '^fresh.html$')" 1
check "link is left alone and never read" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp'")" 2
check "taken files are moved out of the sender's folder" "$(ls $I | grep -c 'results.html\|notes.html')" 0
check "taken files are kept in the hidden folder" "$(ls -A ../dev/inbox/.taken/club-scoring | wc -l | tr -d ' ')" 2
sleep 2
check "two emails (arrival, rejection), one per address" "$(mail_count)" 2
SUBJ=$(mail_subjects)
echo "$SUBJ" | grep -q "Results are waiting" && ok "arrival email sent" || bad "arrival email sent"
echo "$SUBJ" | grep -q "not accepted" && ok "rejection email sent" || bad "rejection email sent"
BODY=$(curl -s "localhost:8025/api/v1/message/latest" | python3 -c 'import sys,json; print(json.load(sys.stdin)["Text"])')
curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; d=json.load(sys.stdin)["messages"]; print([m["ID"] for m in d if "waiting" in m["Subject"]][0])' > /tmp/sw-mid
ARR=$(curl -s "localhost:8025/api/v1/message/$(cat /tmp/sw-mid)" | python3 -c 'import sys,json; print(json.load(sys.stdin)["Text"])')
echo "$ARR" | grep -q "https://example.org/index.php?option=com_sailwaveimport&view=review&id=" && ok "arrival email links to the review page on the live-site address" || { bad "email link"; echo "$ARR" | head -20; }

# identical re-send: ignored (no second row, no email)
cp $FX/results-v2.html $I/results.html; printf '\n<!-- sent once -->\n' >> $I/results.html
touch -t 202001010000 $I/results.html
run_task >/dev/null
check "identical re-send is not stored twice" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp' AND state='waiting'")" 1
check "identical re-send sends no email" "$(mail_count)" 2
check "the duplicate is still cleared from the inbox" "$(ls $I | grep -c '^results.html$')" 0

# the file that was still being written is taken on a later run
touch -t 202001010000 $I/fresh.html
run_task >/dev/null
check "the settled file is taken on the next run" "$(DB "SELECT COUNT(*) FROM $UP WHERE source_type='ftp' AND original_name='fresh.html'")" 1

# an unconfigured inbox does nothing and does not fail
python3 -I ./set_option.py "" >/dev/null 2>&1
run_task | grep -qi "fail" && bad "empty inbox setting must not fail" || ok "empty inbox setting does nothing"
python3 -I ./set_option.py /var/sailwave-inbox >/dev/null
rm -f $I/link.html /tmp/sw-mid
exit $fail
