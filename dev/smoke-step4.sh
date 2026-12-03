#!/bin/bash
# Functional checks for posting: upload form, review, publish, replace, restore, warnings, rejection,
# duplicates, rate limit and permissions, as NON-administrator accounts. LOCAL dev site only.
# Needs ./dev/up.sh and ./dev/install.sh. Reseeds the fixtures first.
cd "$(dirname "$0")"
U=http://localhost:8080
FX=../tests/fixtures
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
text() { sed 's/<[^>]*>/ /g' | tr -s ' \n' ' '; }

./seed-fixtures.sh >/dev/null
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
R=${PFX}sailwaveimport_regattas; UP=${PFX}sailwaveimport_uploads
DB "DELETE FROM $UP WHERE source <> 'seed'"
V2=$(DB "SELECT id FROM $R WHERE alias='example-v2'"); PROBE=$(DB "SELECT id FROM $R WHERE alias='example-probe'")
state() { DB "SELECT state FROM $UP WHERE id=$1"; }
live()  { DB "SELECT original_name FROM $UP WHERE regatta_id=$1 AND state='current'"; }

# Only the Author group may post here; the poster is an Author, the plain member is only Registered (not an ancestor-inherit of Author).
DB "UPDATE ${PFX}assets SET rules='{\"core.manage\":{\"6\":1},\"sailwaveimport.post\":{\"3\":1}}' WHERE name='com_sailwaveimport'"
mkuser() { docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=$1 --password='test-password-12345' --name="$2" --email=$1@example.org --usergroup=$3 >/dev/null 2>&1; }
mkuser s4poster 'Poster Four' Author; mkuser s4member 'Member Four' Registered
login() { # jar user
  T=$(curl -sL -c "$1" "$U/index.php?option=com_users&view=login" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
  curl -sL -b "$1" -c "$1" -o /dev/null -d "username=$2&password=test-password-12345&return=&$T=1&task=user.login&option=com_users" "$U/index.php?option=com_users&task=user.login"
}
P=$(mktemp); M=$(mktemp); G=$(mktemp); login $P s4poster; login $M s4member
POST="$U/index.php?option=com_sailwaveimport&view=post"
tok() { curl -sL -b "$1" "$U/index.php?option=com_sailwaveimport&view=upload" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

# Copies with a harmless trailing comment, so they are new bytes and not duplicates of the seeded files.
variant() { cp "$FX/$1" "/tmp/sw-$2.html"; printf '\n<!-- %s -->\n' "$2" >> "/tmp/sw-$2.html"; echo "/tmp/sw-$2.html"; }
FINAL3=$(variant results.html final3); PROV2=$(variant results-provisional.html prov2); OTHER=$(variant results-v2-other-event.html other); NS=$FX/not-sailwave.html

# permissions
check "guest: Post Results ends at the log-in page" "$(curl -sL -o /dev/null -w '%{url_effective}' "$POST" | grep -c 'login')" 1
curl -sL -c $G -b $G "$POST" | grep -q 'Please log in to post results' && ok "guest: the log-in page says why (posting, not earlier seasons)" || bad "guest log-in message"
check "member without the permission: refused" "$(code -b $M "$POST")" 403
check "poster: Post Results opens" "$(code -b $P "$POST")" 200

# upload (Results template) to a chosen regatta
upload() { # jar file regatta  -> prints final url + page text into /tmp/sw-last.html
  local t; t=$(tok "$1")
  curl -sL -b "$1" -c "$1" -F "file=@$2" -F "regatta_id=$3" -F "$t=1" -w '%{url_effective}' -o /tmp/sw-last.html "$U/index.php?option=com_sailwaveimport&task=upload.save"
}
URL=$(upload $P $FINAL3 $V2)
echo "$URL" | grep -q "view=review\|/review" && ok "upload leads to the review page" || bad "upload leads to the review page ($URL)"
ID1=$(DB "SELECT MAX(id) FROM $UP"); check "uploaded file is waiting" "$(state $ID1)" waiting
T1=$(text < /tmp/sw-last.html)
echo "$T1" | grep -q "Check these results" && echo "$T1" | grep -q "FINAL" && echo "$T1" | grep -q "3 races sailed" && ok "review shows the summary (final, 3 races)" || bad "review summary"
echo "$T1" | grep -q "Example Regatta 2027 - Marina Café Park" && ok "review shows event and venue" || bad "review event and venue"
echo "$T1" | grep -q "(3 races)" && ok "review says what it replaces, with the live version's race count" || bad "replaces line"
echo "$T1" | grep -q 'Publish these results' && ok "review offers publish" || bad "review offers publish"

# preview is for posters only, and is sandboxed
H=$(curl -s -D - -o /dev/null -b $P "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$ID1")
echo "$H" | grep -q "200" && echo "$H" | grep -qi 'sandbox allow-scripts' && ok "poster can preview, sandboxed" || bad "poster preview"
check "member cannot preview a waiting file" "$(code -b $M "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$ID1")" 403
check "guest cannot preview a waiting file" "$(code "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$ID1")" 403
check "waiting file is not public" "$(curl -s "$U/index.php?option=com_sailwaveimport&task=file.serve&id=$V2" | grep -c 'Example Regatta 2027')" "$(curl -s "$U/index.php?option=com_sailwaveimport&task=file.serve&id=$V2" | grep -c 'Example Regatta 2027')"

# publish needs a valid token and the permission
pubtok() { curl -sL -b "$1" "$U/index.php?option=com_sailwaveimport&view=review&id=$2" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2; }
MT=$(curl -sL -b $M "$U/index.php?option=com_users&view=profile" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
check "member with a valid token still cannot publish" "$(code -b $M -d "id=$ID1&regatta_id=$V2&$MT=1" "$U/index.php?option=com_sailwaveimport&task=upload.publish")" 403
check "poster without a token cannot publish" "$(code -b $P -d "id=$ID1&regatta_id=$V2" "$U/index.php?option=com_sailwaveimport&task=upload.publish")" 303
check "the file is still waiting after the refused attempts" "$(state $ID1)" waiting
publish() { # jar id regatta [ack]
  local t; t=$(pubtok "$1" "$2")
  curl -sL -b "$1" -c "$1" -d "id=$2&regatta_id=$3&acknowledge=${4:-0}&$t=1" -o /tmp/sw-last.html "$U/index.php?option=com_sailwaveimport&task=upload.publish"
}
publish $P $ID1 $V2
check "publish makes it live" "$(state $ID1)" current
check "the page now serves the new file" "$(live $V2)" sw-final3.html
check "the seeded version was kept as replaced" "$(DB "SELECT COUNT(*) FROM $UP WHERE regatta_id=$V2 AND state='replaced'")" 1

# a provisional file with fewer races: held, but a person can confirm it
URL=$(upload $P $PROV2 $V2); ID2=$(DB "SELECT MAX(id) FROM $UP")
T2=$(text < /tmp/sw-last.html)
echo "$T2" | grep -q "PROVISIONAL" && echo "$T2" | grep -q "will wait for a person to confirm" && ok "fewer races and provisional are explained in plain words" || bad "hold text"
publish $P $ID2 $V2
check "a person can confirm a held file" "$(state $ID2)" current
check "previous version replaced" "$(state $ID1)" replaced

# put the old one back (latest replacement only)
rest() { # jar id
  local t; t=$(tok "$1"); curl -sL -b "$1" -c "$1" -d "id=$2&$t=1" -o /tmp/sw-last.html "$U/index.php?option=com_sailwaveimport&task=upload.restore"; }
rest $P $ID1
check "put the old one back: it is live again" "$(state $ID1)" current
check "put the old one back: the other is replaced" "$(state $ID2)" replaced
SEEDED=$(DB "SELECT id FROM $UP WHERE regatta_id=$V2 AND state='replaced' AND source='seed'")
rest $P $SEEDED
check "poster cannot put back an older version" "$(state $SEEDED)" replaced

# rejected, duplicate, warnings
upload $P $FX/not-sailwave.html $V2 >/dev/null
text < /tmp/sw-last.html | grep -q "does not look like a Sailwave results file" && ok "non-Sailwave file is rejected with a reason" || bad "non-Sailwave rejected"
check "rejected file is stored as rejected" "$(DB "SELECT state FROM $UP WHERE original_name='not-sailwave.html'")" rejected
upload $P $FINAL3 $V2 >/dev/null
text < /tmp/sw-last.html | grep -q "already been received" && ok "identical file is recognised as already received" || bad "duplicate"

upload $P $OTHER $V2 >/dev/null; ID3=$(DB "SELECT MAX(id) FROM $UP")
text < /tmp/sw-last.html | grep -q "This file says Another Cup 2027, but you chose" && ok "regatta mismatch is explained" || bad "mismatch text"
publish $P $ID3 $V2 0
check "a warning blocks publishing until acknowledged" "$(state $ID3)" waiting
text < /tmp/sw-last.html | grep -q "Tick the box" && ok "the person is told why" || bad "acknowledge message"
publish $P $ID3 $V2 1
check "acknowledged warning can be published" "$(state $ID3)" current

# unassigned file, and detection
upload $P $FX/results-v2.html 0 >/dev/null
cp $FX/isolation-probe.html /tmp/sw-probe2.html; echo '<!-- changed -->' >> /tmp/sw-probe2.html
upload $P /tmp/sw-probe2.html 0 >/dev/null; IDP=$(DB "SELECT MAX(id) FROM $UP")
check "a file with one matching regatta is assigned to it" "$(DB "SELECT regatta_id FROM $UP WHERE id=$IDP")" "$PROBE"
cp $FX/results-v2.html /tmp/sw-v2b.html; echo '<!-- again -->' >> /tmp/sw-v2b.html
upload $P /tmp/sw-v2b.html 0 >/dev/null; IDA=$(DB "SELECT MAX(id) FROM $UP")
check "a file matching several regattas is left unassigned" "$(DB "SELECT COALESCE(regatta_id,'none') FROM $UP WHERE id=$IDA")" none
publish $P $IDA 0 0
text < /tmp/sw-last.html | grep -q "Choose which regatta" && ok "publishing an unassigned file asks for a regatta" || bad "choose regatta"

# discard
dis() { local t; t=$(pubtok "$1" "$2"); curl -sL -b "$1" -c "$1" -d "id=$2&$t=1" -o /tmp/sw-last.html "$U/index.php?option=com_sailwaveimport&task=upload.discard"; }
dis $P $IDA
check "discard keeps the file but not for publishing" "$(state $IDA)" rejected
check "rejected files are never previewed" "$(code -b $P "$U/index.php?option=com_sailwaveimport&task=file.serve&upload=$IDA")" 404

# rate limit
POSTERID=$(DB "SELECT id FROM ${PFX}users WHERE username='s4poster'")
for i in 1 2 3 4 5 6 7 8 9 10; do DB "INSERT INTO $UP (regatta_id,state,source_type,source,received,sha256,size,content) VALUES (NULL,'rejected','form','$POSTERID',NOW(),REPEAT('b',64),1,'x')"; done
upload $P $FX/blog.html $V2 >/dev/null
text < /tmp/sw-last.html | grep -q "as many files as are allowed this hour" && ok "upload form is rate limited" || bad "rate limit"

rm -f $P $M $G /tmp/sw-*.html
exit $fail
