#!/bin/bash
# Functional checks for the public pages and the file endpoint, against the LOCAL dev site.
# Needs ./dev/up.sh, ./dev/install.sh and ./dev/seed-fixtures.sh first. Creates a throwaway member in the local database.
# The in-browser checks (frame fit, race links, phone width, isolation probe) are listed in docs/build-plan.md.
cd "$(dirname "$0")"
U=http://localhost:8080
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
id() { DB "SELECT id FROM ${PFX}sailwaveimport_regattas WHERE alias='$1'"; }
V2=$(id example-v2); BLOG=$(id example-blog); EMPTY=$(id example-empty); OLD=$(id example-2026)
F="$U/index.php?option=com_sailwaveimport&task=file.serve"
P="$U/index.php?option=com_sailwaveimport&view=regatta"

H=$(curl -s -D - -o /tmp/sw-raw.html "$F&id=$V2")
echo "$H" | grep -qi '^Content-Security-Policy: sandbox allow-scripts' && ok "file is sent with the sandbox header" || bad "sandbox header"
echo "$H" | grep -qi '^Content-Type: text/html; charset=ISO-8859-1' && ok "file is sent with its declared charset" || bad "charset header"
echo "$H" | grep -qi '^X-Content-Type-Options: nosniff' && ok "nosniff" || bad "nosniff"
grep -q postMessage /tmp/sw-raw.html && ok "served copy carries the sizing script" || bad "sizing script"
cmp -s <(head -c 100 /tmp/sw-raw.html) <(head -c 100 ../tests/fixtures/results-v2.html) && ok "served bytes start exactly as the stored file" || bad "stored bytes untouched"

E=$(echo "$H" | grep -i '^etag' | cut -d' ' -f2 | tr -d '\r')
check "unchanged file answers 304" "$(curl -s -o /dev/null -w '%{http_code}' -H "If-None-Match: $E" "$F&id=$V2")" 304

curl -s "$F&id=$BLOG" | head -c 15 | grep -q '<!doctype html>' && ok "blog fragment is wrapped to be framed" || bad "blog wrapped"
check "regatta without a file: raw is 404" "$(curl -s -o /dev/null -w '%{http_code}' "$F&id=$EMPTY")" 404
check "unknown regatta: raw is 404" "$(curl -s -o /dev/null -w '%{http_code}' "$F&id=99999")" 404
curl -s "$P&season=2027&id=$EMPTY" | grep -q "Results will be posted here" && ok "empty regatta says results will be posted" || bad "empty regatta text"
curl -s "$P&season=2027&id=$V2" | tr '\n' ' ' | grep -q 'sandbox="allow-scripts"' && ok "page frames the file with a sandbox attribute too" || bad "sandbox attribute"

# earlier season: guest refused, member allowed
check "guest: earlier-season file refused" "$(curl -s -o /dev/null -w '%{http_code}' "$F&id=$OLD")" 403
check "guest: earlier-season page goes to log in" "$(curl -s -o /dev/null -w '%{http_code}' "$P&season=2026&id=$OLD")" 303
docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=member1 --password='member-password-12345' --name='Member One' --email=member1@example.org --usergroup=Registered >/dev/null 2>&1
J=$(mktemp)
T=$(curl -sL -c "$J" "$U/index.php?option=com_users&view=login" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
curl -sL -b "$J" -c "$J" -o /dev/null -d "username=member1&password=member-password-12345&return=&$T=1&task=user.login&option=com_users" "$U/index.php?option=com_users&task=user.login"
check "member: earlier-season file allowed" "$(curl -s -b "$J" -o /dev/null -w '%{http_code}' "$F&id=$OLD")" 200
check "member: earlier-season page allowed" "$(curl -s -b "$J" -o /dev/null -w '%{http_code}' "$P&season=2026&id=$OLD")" 200
rm -f "$J"

# current season changes by itself: a newer published season makes 2027 members-only
DB "UPDATE ${PFX}sailwaveimport_regattas SET season=2028, alias='example-next' WHERE alias='example-empty'"
check "guest: 2027 becomes members-only once 2028 exists" "$(curl -s -o /dev/null -w '%{http_code}' "$F&id=$V2")" 403
DB "UPDATE ${PFX}sailwaveimport_regattas SET season=2027, alias='example-empty' WHERE alias='example-next'"
check "guest: 2027 public again when it is the newest" "$(curl -s -o /dev/null -w '%{http_code}' "$F&id=$V2")" 200
exit $fail
