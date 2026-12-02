#!/bin/sh
# Functional checks for step 1 against the local dev site. Needs ./dev/up.sh and ./dev/install.sh first.
# Creates a throwaway Manager user and a few regattas in the LOCAL database only.
cd "$(dirname "$0")"
B=http://localhost:8080/administrator/index.php
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }

login() { # jar user pass
  T=$(curl -s -c "$1" "$B" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
  curl -s -b "$1" -c "$1" -o /dev/null -d "username=$2&passwd=$3&option=com_login&task=login&return=&$T=1" "$B"
}
token() { curl -sL -b "$1" "$2" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2; }
msgs() { sed 's/<[^>]*>/ /g' | tr -s ' \n' ' ' ; }

N="Test Regatta $(date +%s)"; AL=$(echo "$N" | tr "A-Z " "a-z-")
A=$(mktemp); M=$(mktemp)
login "$A" devadmin dev-admin-password-1

# create a regatta
T=$(token "$A" "$B?option=com_sailwaveimport&task=regatta.add")
R=$(curl -s -L -b "$A" -c "$A" -d "jform[name]=$N&jform[regatta_date]=2027-06-12&jform[season]=&jform[alias]=&jform[match_text]=Test Venue&jform[published]=1&jform[id]=0&task=regatta.save&$T=1" "$B?option=com_sailwaveimport&layout=edit")
echo "$R" | msgs | grep -q "Regatta saved" && ok "create regatta" || bad "create regatta"
LIST=$(curl -s -b "$A" "$B?option=com_sailwaveimport&view=regattas")
echo "$LIST" | grep -q "/2027/$AL" && ok "season and alias derived (2027, $AL)" || bad "alias derived"

# duplicate alias in same season
T=$(token "$A" "$B?option=com_sailwaveimport&task=regatta.add")
R=$(curl -s -L -b "$A" -c "$A" -d "jform[name]=$N&jform[regatta_date]=2027-07-01&jform[id]=0&jform[published]=1&task=regatta.save&$T=1" "$B?option=com_sailwaveimport&layout=edit")
echo "$R" | msgs | grep -q "already uses that address word" && ok "duplicate address word refused" || bad "duplicate address word refused"

# options: a path inside the web root is refused, a path outside is saved
python3 -I ./set_option.py /var/www/html/inbox | grep -q "outside the website" && ok "inbox inside web root refused" || bad "inbox inside web root refused"
python3 -I ./set_option.py /var/sailwave-inbox | grep -q "Configuration saved" && ok "valid inbox path saved" || bad "valid inbox path saved"

# a Manager without sailwaveimport.manage may look but not add
docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=mgr --password='mgr-password-12345' --name='Mgr' --email=mgr@example.org --usergroup=Manager >/dev/null 2>&1
# Managers get no access to a new component by default, so grant core.manage only (not sailwaveimport.manage).
docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -e "UPDATE joom_assets SET rules='{\"core.manage\":{\"6\":1}}' WHERE name='com_sailwaveimport'" 2>/dev/null
login "$M" mgr mgr-password-12345
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$M" "$B?option=com_sailwaveimport&view=regattas"); check "manager can open the list" "$code" 200
R=$(curl -s -L -b "$M" -c "$M" "$B?option=com_sailwaveimport&task=regatta.add")
echo "$R" | msgs | grep -qi "not permitted\|not allowed\|permission" && ok "manager without permission cannot add" || bad "manager without permission cannot add"
curl -s -L -b "$M" -c "$M" "$B?option=com_sailwaveimport&view=regattas" | grep -q "regatta.add" && bad "manager sees no New button" || ok "manager sees no New button"

# address lock and delete protection once a file exists for the regatta
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
RID=$(DB "SELECT id FROM joom_sailwaveimport_regattas WHERE alias='$AL'")
DB "INSERT INTO joom_sailwaveimport_uploads (regatta_id,state,received,sha256,size,content) VALUES ($RID,'current',NOW(),REPEAT('a',64),1,'x')"
T=$(token "$A" "$B?option=com_sailwaveimport&task=regatta.edit&id=$RID")
R=$(curl -s -L -b "$A" -c "$A" -d "jform[name]=$N&jform[regatta_date]=2027-06-12&jform[season]=2027&jform[alias]=changed-word&jform[published]=1&jform[id]=$RID&task=regatta.apply&$T=1" "$B?option=com_sailwaveimport&layout=edit&id=$RID")
echo "$R" | msgs | grep -q "can no longer change" && ok "address locked after a file is posted" || bad "address locked after a file is posted"
T=$(token "$A" "$B?option=com_sailwaveimport&view=regattas")
curl -s -L -b "$A" -c "$A" -o /dev/null -d "cid[]=$RID&boxchecked=1&task=regattas.trash&$T=1" "$B?option=com_sailwaveimport&view=regattas"
curl -s -L -b "$A" -c "$A" -o /dev/null -d "cid[]=$RID&boxchecked=1&task=regattas.delete&$T=1" "$B?option=com_sailwaveimport&view=regattas"
check "regatta with files cannot be deleted" "$(DB "SELECT COUNT(*) FROM joom_sailwaveimport_regattas WHERE id=$RID")" 1
DB "DELETE FROM joom_sailwaveimport_uploads WHERE regatta_id=$RID"
curl -s -L -b "$A" -c "$A" -o /dev/null -d "cid[]=$RID&boxchecked=1&task=regattas.delete&$T=1" "$B?option=com_sailwaveimport&view=regattas"
check "trashed regatta without files can be deleted" "$(DB "SELECT COUNT(*) FROM joom_sailwaveimport_regattas WHERE id=$RID")" 0
rm -f "$A" "$M"
exit $fail
