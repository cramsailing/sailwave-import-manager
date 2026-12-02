#!/bin/bash
# Automatic posting on the LOCAL dev site: a clean file from the inbox goes live by itself; anything
# doubtful waits and the email says why; the option off, the form and unmatched files never auto-post.
cd "$(dirname "$0")"
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
UP=${PFX}sailwaveimport_uploads; R=${PFX}sailwaveimport_regattas
subjects() { curl -s localhost:8025/api/v1/messages | python3 -c 'import sys,json; print("\n".join(m["Subject"] for m in json.load(sys.stdin)["messages"]))'; }
body_of() { curl -s localhost:8025/api/v1/messages | python3 -c "
import sys,json,urllib.request
for m in json.load(sys.stdin)['messages']:
    if '$1' in m['Subject']:
        print(json.load(urllib.request.urlopen('http://localhost:8025/api/v1/message/'+m['ID']))['Text']); break"; }
setopt() { DB "UPDATE ${PFX}extensions SET params=JSON_SET(params,'$.auto_post',$1) WHERE element='com_sailwaveimport'"; }
drop() { cp "$1" "$I/$2"; touch -t 202001010000 "$I/$2"; }
run_task() { docker compose exec -T -u www-data joomla php cli/joomla.php scheduler:run --id="$TASK" --live-site=https://example.org >/dev/null 2>&1; }
variant() { python3 - "$@" <<'PY'
import sys,re
src,dst,status,sailed=sys.argv[1:5]
t=open(src,encoding='latin-1').read()
t=t.replace('Results are final as of','Results are %s as of'%status)
t=re.sub(r'Sailed: \d+','Sailed: %s'%sailed,t)
t+='\n<!-- %s -->\n'%dst
open(dst,'w',encoding='latin-1').write(t)
PY
}

./seed-fixtures.sh >/dev/null
python3 -I ./set_option.py /var/sailwave-inbox >/dev/null
DB "UPDATE ${PFX}extensions SET params=JSON_SET(params,'$.notify_emails','scorer-team@example.org','$.notify_groups',JSON_ARRAY(),'$.stability_seconds',10) WHERE element='com_sailwaveimport'"
DB "UPDATE ${PFX}extensions SET enabled=1 WHERE element='sailwaveimport' AND folder='task'"
TASK=$(DB "SELECT id FROM ${PFX}scheduler_tasks WHERE type='sailwaveimport.pickup' LIMIT 1")
DB "UPDATE ${PFX}scheduler_tasks SET locked=NULL,state=1 WHERE id=$TASK"
PROBE=$(DB "SELECT id FROM $R WHERE alias='example-probe'")
I=../dev/inbox/club-scoring
docker compose exec -T joomla sh -c 'rm -rf /var/sailwave-inbox/* /var/sailwave-inbox/.taken; mkdir -p /var/sailwave-inbox/club-scoring; chown -R www-data /var/sailwave-inbox'
DB "DELETE FROM $UP WHERE source_type='ftp'"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null
W=$(mktemp -d)
live() { DB "SELECT original_name FROM $UP WHERE regatta_id=$PROBE AND state='current'"; }

# 1. option off: even a clean file waits
setopt 0
variant $FX/isolation-probe.html $W/clean1.html final 2; drop $W/clean1.html clean1.html; run_task
check "option off: a clean file still waits" "$(DB "SELECT state FROM $UP WHERE original_name='clean1.html'")" waiting
subjects | grep -q "Results are waiting" && ok "option off: arrival email" || bad "option off: arrival email"
body_of waiting | grep -q "Automatic posting is on" && bad "option off: email must not mention automatic" || ok "option off: email does not claim automatic is on"
DB "UPDATE $UP SET state='rejected' WHERE original_name='clean1.html'"   # clear it out of the way (kept, not live)
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null

# 2. option on: a clean, matched file goes live by itself
setopt 1
variant $FX/isolation-probe.html $W/clean2.html final 2; drop $W/clean2.html clean2.html; run_task
check "auto: a clean matched file goes live" "$(live)" clean2.html
check "auto: recorded as automatic (decided_by 0)" "$(DB "SELECT decided_by FROM $UP WHERE original_name='clean2.html'")" 0
check "auto: the previous version was kept as replaced" "$(DB "SELECT COUNT(*) FROM $UP WHERE regatta_id=$PROBE AND state='replaced'")" 1
subjects | grep -q "posted automatically" && ok "auto: posted email sent" || bad "auto: posted email sent"
subjects | grep -q "Results are waiting" && bad "auto: no waiting email for a file that went live" || ok "auto: no waiting email for a file that went live"
body_of "posted automatically" | grep -q "https://example.org/index.php?option=com_sailwaveimport&view=post" && ok "auto: email carries the undo link" || bad "auto: undo link"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null

# 3. final turning provisional is held
variant $FX/isolation-probe.html $W/prov.html provisional 2; drop $W/prov.html prov.html; run_task
check "held: final to provisional waits" "$(DB "SELECT state FROM $UP WHERE original_name='prov.html'")" waiting
check "held: the live version is unchanged" "$(live)" clean2.html
body_of waiting | grep -q "Automatic posting is on" && ok "held: email says why a person is needed" || bad "held: email reason"
curl -s -X DELETE localhost:8025/api/v1/messages >/dev/null

# 4. fewer races is held
variant $FX/isolation-probe.html $W/fewer.html final 1; drop $W/fewer.html fewer.html; run_task
check "held: fewer races waits" "$(DB "SELECT state FROM $UP WHERE original_name='fewer.html'")" waiting
check "held: the live version is still unchanged" "$(live)" clean2.html

# 5. a file that matches several regattas stays unassigned and waits
variant $FX/results-v2.html $W/multi.html final 3; drop $W/multi.html multi.html; run_task
check "unmatched: waits, unassigned" "$(DB "SELECT CONCAT(state,'/',COALESCE(regatta_id,'none')) FROM $UP WHERE original_name='multi.html'")" waiting/none

# 6. a not-Sailwave file is rejected, never posted
drop $FX/not-sailwave.html nosail.html; run_task
check "bad file: rejected, not posted" "$(DB "SELECT state FROM $UP WHERE original_name='nosail.html'")" rejected

# 7. the form never posts by itself, even with the option on
setopt 1
check "form: option is on" "$(DB "SELECT JSON_EXTRACT(params,'$.auto_post') FROM ${PFX}extensions WHERE element='com_sailwaveimport'")" 1
grep -q "autoPublish" ../src/com_sailwaveimport/site/src/Controller/UploadController.php && bad "form must not auto-post" || ok "form never calls automatic posting"

setopt 0
rm -rf $W
exit $fail
