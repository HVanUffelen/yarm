#!/usr/bin/env bash
# HTTP smoke test of a running YARM installation:
#   - the start page and the login page load
#   - a visitor without a login doesn't see the record list (YARM requires a
#     login by default; set EXPECT_LOGIN_REQUIRED=0 for an installation with
#     YARM_LOGIN_OBLIGATORY=false)
#   - the administrator can log in, open the record list, save a record
#     through the Add data form, and find it with the search
#
# Usage: ADMIN_EMAIL=... ADMIN_PASSWORD=... smoke-test.sh BASE_URL [SYS_NAME]
# The record it creates has a title that starts with "Install validation".
set -u
BASE="${1:?Usage: smoke-test.sh BASE_URL [SYS_NAME]}"; BASE="${BASE%/}"
SYS="${2:-yarm}"
: "${ADMIN_EMAIL:?ADMIN_EMAIL is not set}" "${ADMIN_PASSWORD:?ADMIN_PASSWORD is not set}"
JAR="$(mktemp)"; PAGE="$(mktemp)"
trap 'rm -f "$JAR" "$PAGE"' EXIT
FAILED=0

ok()   { echo "OK    $*"; }
fail() { echo "FAIL  $*"; FAILED=1; }
text() { sed 's/<[^>]*>/ /g' "$PAGE" | tr -s ' \n\t' ' '; }
token() { grep -o 'name="_token" value="[^"]*"' "$PAGE" | head -1 | sed 's/.*value="//; s/"$//'; }
get() { curl -s -o "$PAGE" -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" "$BASE$1"; }
server_error() { grep -q -E 'Server Error|Whoops, looks like something went wrong' "$PAGE"; }

read -r code _ <<< "$(get /)"
[ "$code" = 200 ] && ! server_error && ok "GET / returns 200" || fail "GET / returned $code"

read -r code _ <<< "$(get /login)"
[ "$code" = 200 ] && grep -q 'name="email"' "$PAGE" && ok "GET /login shows the login form" || fail "GET /login returned $code without a login form"
TOKEN="$(token)"

# The login page loads YARM's CSS and JavaScript, which yarm:install copies into
# public/. Only the installation's own files are checked, not external ones.
ASSETS="$(grep -o -E '(href|src)="[^"]*/(css|js)/[^"]*\.(css|js)[^"]*"' "$PAGE" | sed -E 's/^(href|src)="//; s/"$//' \
    | while read -r a; do case "$a" in http*) [[ "$a" == "$BASE"/* ]] && echo "${a#"$BASE"}" ;; *) echo "/${a#/}" ;; esac; done | sort -u)"
[ -n "$ASSETS" ] || fail "the login page references no CSS or JavaScript files of the installation"
for asset in $ASSETS; do
    acode="$(curl -s -o /dev/null -w '%{http_code}' "$BASE$asset")"
    [ "$acode" = 200 ] && ok "asset $asset loads" || fail "asset $asset returned $acode"
done

if [ "${EXPECT_LOGIN_REQUIRED:-1}" = 1 ]; then
    read -r code _ <<< "$(curl -s -L -o "$PAGE" -w '%{http_code} %{url_effective}' "$BASE/$SYS/showSelected/all")"
    if [ "$code" != 200 ] || server_error; then
        fail "visitor: the record list address returned $code"
    elif text | grep -q 'Search result'; then
        fail "visitor: the record list is shown without a login"
    else
        ok "visitor: the record list is not shown without a login"
    fi
fi

# The password goes to curl on stdin, so it doesn't appear in the process list.
read -r code redirect <<< "$(printf '%s' "$ADMIN_PASSWORD" | curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" -X POST "$BASE/login" \
    --data-urlencode "_token=$TOKEN" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password@-")"
[ "$code" = 302 ] && [[ "$redirect" != */login ]] && ok "administrator login redirects to ${redirect#"$BASE"}" \
    || { fail "login returned $code ${redirect:-}"; exit 1; }

read -r code _ <<< "$(get "/$SYS/showSelected/all")"
[ "$code" = 200 ] && ! server_error && text | grep -q 'Search result' && ok "GET /$SYS/showSelected/all shows the record list" \
    || fail "GET /$SYS/showSelected/all returned $code"

read -r code _ <<< "$(get "/$SYS/refs/create")"
[ "$code" = 200 ] && grep -q 'name="title"' "$PAGE" && ok "GET /$SYS/refs/create shows the Add data form" || fail "Add data form returned $code"
TOKEN="$(token)"
LANG_ID="$(grep -o '<option value="[0-9]*"[^>]*>English</option>' "$PAGE" | head -1 | grep -o 'value="[0-9]*"' | grep -o '[0-9]*')"
[ -n "$LANG_ID" ] || { fail "the Add data form offers no language English"; exit 1; }
TITLE="Install validation $(date -u +%Y%m%d%H%M%S)-$RANDOM"
read -r code _ <<< "$(curl -s -o "$PAGE" -w '%{http_code} %{redirect_url}' -c "$JAR" -b "$JAR" -X POST "$BASE/$SYS/refs" \
    --data-urlencode "_token=$TOKEN" --data-urlencode "type_id=Book Whole" \
    --data-urlencode "author_surname[]=Validation" --data-urlencode "author_first_name[]=Test" \
    --data-urlencode "title=$TITLE" --data-urlencode "year=2026" \
    --data-urlencode "language_source_id=$LANG_ID" --data-urlencode "language_target_id=$LANG_ID")"
{ [ "$code" = 200 ] || [ "$code" = 302 ]; } && ! server_error && ok "saving a record through the Add data form returned $code" \
    || fail "saving a record returned $code"

read -r code _ <<< "$(get "/$SYS/search?field0%5B%5D=title&criterium0%5B%5D=like&search0%5B%5D=$(printf '%s' "$TITLE" | sed 's/ /%20/g')")"
found="$(text | grep -o -E '[0-9]+ items? found' | head -1)"
[ "$code" = 200 ] && [ "$found" = "1 items found" ] && text | grep -q "$TITLE" && ok "search finds the new record ($found)" \
    || fail "search returned $code, '${found:-no result count}'"

exit "$FAILED"
