#!/usr/bin/env bash
# End-to-end smoke test of the PHP site, using curl like a browser would.
# Needs: a freshly loaded database (schema.sql + seed.sql), the site running at $BASE
# (default http://127.0.0.1:8000/index.php), and the mysql client able to log in as root.
# Run it BEFORE starting the Node game server (Node closes the seeded sample games).
# It changes data (creates, edits and deletes users), so reload the database afterwards.
B=${BASE:-http://127.0.0.1:8000/index.php}
T=$(mktemp -d)
pass=0; fail=0
ok()   { echo "PASS $1"; pass=$((pass+1)); }
bad()  { echo "FAIL $1"; fail=$((fail+1)); }
chk()  { if eval "$2"; then ok "$1"; else bad "$1"; fi; }

# Each "jar" ($1) is a separate browser with its own cookies.
get()  { curl -s -b $T/$1 -c $T/$1 "$B?url=$2"; }
hdr()  { curl -s -o /dev/null -D - -b $T/$1 -c $T/$1 "$B?url=$2"; }
tok()  { get $1 "$2" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { local j=$1 r=$2; shift 2; curl -s -o /dev/null -D - -b $T/$j -c $T/$j -X POST "$B?url=$r" "$@"; }
loc()  { grep -i '^location:' | tr -d '\r' | sed 's/^[Ll]ocation: //'; }
login(){ local t; t=$(tok $1 login); post $1 login --data-urlencode "csrf_token=$t" --data-urlencode "username=$2" --data-urlencode "password=$3" | loc; }

# --- game search ---
P=$(get g games)
chk "games lists lobby game" "grep -q 'Paradox Pit' <<<\"\$P\""
chk "games hides finished game" "! grep -q 'Old Finished Match' <<<\"\$P\""
P=$(get g 'games&search=pit')
chk "search by name" "grep -q 'Paradox Pit' <<<\"\$P\" && ! grep -q 'Timeline Brawl' <<<\"\$P\""
P=$(get g 'games&search=moderator')
chk "search by host" "grep -q 'Anchor Wars' <<<\"\$P\" && grep -q '1 active game' <<<\"\$P\""
P=$(get g "games&search=%27%20OR%201%3D1%20--")
chk "SQL injection text finds nothing, no error" "grep -q '0 active game' <<<\"\$P\""
P=$(get g 'games&status=running')
chk "status filter running" "grep -q 'Timeline Brawl' <<<\"\$P\" && ! grep -q 'Paradox Pit' <<<\"\$P\""

# --- session cookie ---
H=$(hdr c login)
chk "session cookie is HttpOnly and SameSite=Lax" "grep -i 'set-cookie: PHPSESSID' <<<\"\$H\" | grep -qi 'httponly' && grep -i 'set-cookie: PHPSESSID' <<<\"\$H\" | grep -qi 'samesite=lax'"

# --- guards ---
H=$(hdr g dashboard)
chk "dashboard needs login" "grep -qi 'location: index.php?url=login' <<<\"\$H\""
H=$(hdr g account)
chk "account needs login" "grep -qi 'location: index.php?url=login' <<<\"\$H\""

# --- sign up ---
t=$(tok n register)
L=$(post n register --data-urlencode "csrf_token=$t" -d username=newbie --data-urlencode "email=new@example.com" \
    --data-urlencode "display_name=<script>alert(1)</script>" -d password=Secret123 -d password_confirm=Secret123 | loc)
chk "register goes to dashboard" "[[ \"\$L\" == *dashboard ]]"
P=$(get n dashboard)
chk "dashboard escapes display name" "grep -q '&lt;script&gt;' <<<\"\$P\" && ! grep -q '<script>alert' <<<\"\$P\""
chk "new user is a member" "grep -q 'badge\">member' <<<\"\$P\""
H=$(hdr n admin/members)
chk "member gets 403 on the member list" "grep -q ' 403' <<<\"\$H\""
mysql -uroot dominion -N -e "select password_hash from users where username='newbie'" | grep -q '^\$2y\$' && ok "password stored as a hash" || bad "password stored as a hash"

t=$(tok x register)
post x register --data-urlencode "csrf_token=$t" -d username=newbie -d email=other@example.com -d password=Secret123 -d password_confirm=Secret123 >/dev/null
chk "duplicate username rejected" "get x register | grep -q 'That username is taken'"
post x register --data-urlencode "csrf_token=$t" -d username=other -d email=bad -d password=Secret123 -d password_confirm=Secret123 >/dev/null
chk "bad email rejected" "get x register | grep -q 'valid email'"
post x register --data-urlencode "csrf_token=$t" -d username=other -d email=o@example.com -d password=short -d password_confirm=short >/dev/null
chk "short password rejected" "get x register | grep -q 'at least 8'"

# --- CSRF ---
H=$(post n account/edit -d username=hacked -d email=h@example.com)
chk "POST without CSRF token refused" "grep -q ' 403' <<<\"\$H\" && get n account | grep -q 'newbie'"

# --- account CRUD ---
t=$(tok n account/edit)
post n account/edit --data-urlencode "csrf_token=$t" -d username=newbie2 -d email=new2@example.com -d display_name=Newbie >/dev/null
P=$(get n account)
chk "profile update" "grep -q 'new2@example.com' <<<\"\$P\" && grep -q 'Profile updated' <<<\"\$P\""
chk "header shows new username" "grep -q 'Log out (newbie2)' <<<\"\$P\""
t=$(tok n account/edit)
post n account/edit --data-urlencode "csrf_token=$t" -d username=admin -d email=new2@example.com >/dev/null
chk "can't take another member's username" "get n account/edit | grep -q 'That username is taken'"
t=$(tok n account/password)
post n account/password --data-urlencode "csrf_token=$t" -d password=Another123 -d password_confirm=Nope12345 >/dev/null
chk "password confirm must match" "get n account/password | grep -q 'do not match'"
post n account/password --data-urlencode "csrf_token=$t" -d password=Another123 -d password_confirm=Another123 >/dev/null
chk "password changed" "get n account | grep -q 'Password changed'"

# --- logout / login ---
t=$(tok n dashboard)
post n logout --data-urlencode "csrf_token=$t" >/dev/null
H=$(hdr n dashboard)
chk "logout ends the session" "grep -qi 'location: index.php?url=login' <<<\"\$H\""
L=$(login n newbie2 Secret123)
chk "old password fails" "[[ \"\$L\" == *login ]]"
chk "one message for a failed login" "get n login | grep -q 'Invalid username or password'"
L=$(login n newbie2 Another123)
chk "new password works" "[[ \"\$L\" == *dashboard ]]"
L=$(login z nobody Whatever1)
chk "unknown user gets the same message" "[[ \"\$L\" == *login ]] && get z login | grep -q 'Invalid username or password'"

# --- session ID changes at login ---
get f login >/dev/null
before=$(grep PHPSESSID $T/f | awk '{print $7}')
login f player1 'Password123!' >/dev/null
after=$(grep PHPSESSID $T/f | awk '{print $7}')
chk "session ID regenerated on login" "[[ -n \"\$before\" && \"\$before\" != \"\$after\" ]]"

# --- roles and permissions ---
login m moderator 'Password123!' >/dev/null
P=$(get m admin/members)
chk "moderator can view members" "grep -q 'player1@example.com' <<<\"\$P\""
chk "moderator sees no Edit or Delete" "! grep -q '>Edit<' <<<\"\$P\" && ! grep -q '>Delete<' <<<\"\$P\""
H=$(hdr m 'admin/members/edit&id=3')
chk "moderator can't open the edit page" "grep -q ' 403' <<<\"\$H\""

login a admin 'Password123!' >/dev/null
P=$(get a admin/members)
chk "admin sees Edit and Delete" "grep -q '>Edit<' <<<\"\$P\" && grep -q '>Delete<' <<<\"\$P\""
NID=$(mysql -uroot dominion -N -e "select user_id from users where username='newbie2'")
t=$(tok a "admin/members/edit&id=$NID")
post a admin/members/edit --data-urlencode "csrf_token=$t" -d id=$NID -d username=newbie2 -d email=new2@example.com -d display_name=Newbie -d role=moderator >/dev/null
chk "admin changes a role" "[[ \$(mysql -uroot dominion -N -e \"select role from users where user_id=$NID\") == moderator ]]"
login n2 newbie2 Another123 >/dev/null
chk "new role applies at next login" "get n2 admin/members | grep -q 'player1@example.com'"
AID=$(mysql -uroot dominion -N -e "select user_id from users where username='admin'")
t=$(tok a "admin/members/edit&id=$AID")
post a admin/members/edit --data-urlencode "csrf_token=$t" -d id=$AID -d username=admin -d email=admin@example.com -d display_name=Admin -d role=member >/dev/null
chk "admin can't change their own role" "[[ \$(mysql -uroot dominion -N -e \"select role from users where user_id=$AID\") == admin ]]"
t=$(tok a admin/members)
post a admin/members/delete --data-urlencode "csrf_token=$t" -d id=$NID >/dev/null
chk "admin deletes a member" "[[ -z \$(mysql -uroot dominion -N -e \"select 1 from users where user_id=$NID\") ]]"

# --- delete own account ---
t=$(tok p register)
post p register --data-urlencode "csrf_token=$t" -d username=leaver -d email=leaver@example.com -d password=Secret123 -d password_confirm=Secret123 >/dev/null
t=$(tok p account/delete)
L=$(post p account/delete --data-urlencode "csrf_token=$t" | loc)
chk "delete own account" "[[ \"\$L\" == *login ]] && [[ -z \$(mysql -uroot dominion -N -e \"select 1 from users where username='leaver'\") ]]"

# --- play: tickets for members, none for guests ---
t=$(tok g games)
L=$(post g games/play --data-urlencode "csrf_token=$t" -d game_id=1 | loc)
chk "guest goes to the game with no ticket" "[[ \"\$L\" == 'http://localhost:3000/?game=1' ]]"
t=$(tok f games)
L=$(post f games/play --data-urlencode "csrf_token=$t" | loc)
chk "member hosting gets new=1 and a ticket" "[[ \"\$L\" =~ ^http://localhost:3000/\?new=1\&ticket=[0-9a-f]{64}$ ]]"
TK=${L##*ticket=}
chk "ticket saved, unused, expires in about 60s" "[[ \$(mysql -uroot dominion -N -e \"select used, expires_at - UNIX_TIMESTAMP() between 55 and 60 from game_tickets where token='$TK'\") == \$'0\t1' ]]"
L=$(post f games/play --data-urlencode "csrf_token=$t" -d game_id=5 | loc)
chk "finished game can't be joined" "[[ \"\$L\" == *games ]]"

rm -rf $T
echo
echo "$pass passed, $fail failed"
[ $fail -eq 0 ]
