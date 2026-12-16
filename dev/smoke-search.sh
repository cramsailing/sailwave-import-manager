#!/bin/bash
# Functional checks for member search (issue #19), against the LOCAL dev site.
# Needs ./dev/up.sh and ./dev/install.sh. Reseeds the fixtures. Creates a throwaway member in the local database.
cd "$(dirname "$0")"
U=http://localhost:8080
fail=0
ok()  { echo "ok   $1"; }
bad() { echo "FAIL $1"; fail=1; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (got '$2', want '$3')"; fi; }
DB() { docker compose exec -T db mariadb -ujoomla -pjoomla-dev joomla -N -e "$1" 2>/dev/null; }

./seed-fixtures.sh >/dev/null
PFX=$(docker compose exec -T joomla sh -c "grep dbprefix /var/www/html/configuration.php" | sed "s/.*'\(.*\)'.*/\1/")
R=${PFX}sailwaveimport_regattas; UP=${PFX}sailwaveimport_uploads
id() { DB "SELECT id FROM $R WHERE alias='$1'"; }
V2=$(id example-v2)
S="$U/index.php?option=com_sailwaveimport&view=search"
RESULTS="$U/index.php?option=com_sailwaveimport&view=results"

check "guest: search goes to log in" "$(curl -s -o /dev/null -w '%{http_code}' "$S&q=testsailor")" 303
curl -s "$RESULTS" | grep -q 'class="swi-search"' && bad "guest sees no search box" || ok "guest sees no search box"

docker compose exec -T -u www-data joomla php cli/joomla.php user:add --username=member1 --password='member-password-12345' --name='Member One' --email=member1@example.org --usergroup=Registered >/dev/null 2>&1
J=$(mktemp); trap 'rm -f "$J"' EXIT
T=$(curl -sL -c "$J" "$U/index.php?option=com_users&view=login" | grep -o 'name="[0-9a-f]\{32\}" value="1"' | head -1 | cut -d'"' -f2)
curl -sL -b "$J" -c "$J" -o /dev/null -d "username=member1&password=member-password-12345&return=&$T=1&task=user.login&option=com_users" "$U/index.php?option=com_users&task=user.login"

page() { curl -s -b "$J" "$S&q=$1"; }
# Is the regatta with this exact (URL-safe) name linked in the results for this query?
found() { page "$1" | grep -c ">$2</a>"; }
V2NAME='Example Regatta (Results V2)'

curl -s -b "$J" "$RESULTS" | grep -q 'class="swi-search"' && ok "member sees the search box" || bad "member sees the search box"
check "member: finds a sailor inside a file" "$(found testsailor "$V2NAME")" 1
page testsailor | grep -q 'swi-found__line.*Chris Testsailor' && ok "the matching line is shown" || bad "matching line"
check "files stored before search were given text" "$(DB "SELECT COUNT(*) FROM $UP WHERE state='current' AND search_text IS NULL")" 0
check "part of a word in any case" "$(found TESTSAIL "$V2NAME")" 1
check "all words must match" "$(found testsailor+nobodyhere "$V2NAME")" 0
check "earlier season is found by a member" "$(found testsailor 'Example Regatta 2026')" 1
check "a regatta with nothing posted is found by name" "$(found 'not+posted' 'Example, not posted yet')" 1
page '%25%25' | grep -q "Nothing found" && ok "a wildcard is taken literally" || bad "wildcard"
page a | grep -q "at least two characters" && ok "one letter is too short" || bad "short query"
page '%3Cscript%3E' | grep -q 'value="<script>"' && bad "query is escaped" || ok "query is escaped"

for state in withdrawn waiting replaced rejected; do
  DB "UPDATE $UP SET state='$state' WHERE regatta_id=$V2"
  check "a $state file is not searched" "$(found testsailor "$V2NAME")" 0
done
DB "UPDATE $UP SET state='current' WHERE regatta_id=$V2"
DB "UPDATE $R SET published=0 WHERE id=$V2"
check "an unpublished regatta is not found" "$(found testsailor "$V2NAME")" 0
DB "UPDATE $R SET published=1 WHERE id=$V2"

# Who may search: Special (3) leaves an ordinary member out.
OLDP=$(DB "SELECT params FROM ${PFX}extensions WHERE element='com_sailwaveimport'")
DB "UPDATE ${PFX}extensions SET params=JSON_SET(IF(params IN ('', '[]'), '{}', params), '\$.search_access', '3') WHERE element='com_sailwaveimport'"
check "option: a member below the level is refused" "$(curl -s -b "$J" -o /dev/null -w '%{http_code}' "$S&q=testsailor")" 403
DB "UPDATE ${PFX}extensions SET params=JSON_SET(params, '\$.search_access', '1') WHERE element='com_sailwaveimport'"
check "option set to Public: guests are still refused" "$(curl -s -o /dev/null -w '%{http_code}' "$S&q=testsailor")" 303
DB "UPDATE ${PFX}extensions SET params=FROM_BASE64('$(printf %s "$OLDP" | base64 | tr -d '\n')') WHERE element='com_sailwaveimport'"
exit $fail
