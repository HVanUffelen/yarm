# Helpers for the installation validation scripts. Source this file; don't run it.
#
# step NAME COMMAND...  runs one validation step, records the result, and stops
#                       the validation with a summary when the step fails.

VALIDATE_REPORT="${VALIDATE_REPORT:-/tmp/yarm-validate-report.txt}"
VALIDATE_LOG_DIR="${VALIDATE_LOG_DIR:-/tmp/yarm-validate-logs}"
mkdir -p "$VALIDATE_LOG_DIR"
rm -f "$VALIDATE_LOG_DIR"/[0-9][0-9]-*.log   # logs of an earlier run in the same folder
: > "$VALIDATE_REPORT.steps"
VALIDATE_STEP_NO=0

step() {
    local name="$1"; shift
    VALIDATE_STEP_NO=$((VALIDATE_STEP_NO + 1))
    local log
    log="$VALIDATE_LOG_DIR/$(printf '%02d' "$VALIDATE_STEP_NO")-$(echo "$name" | tr -c 'A-Za-z0-9' '-' | tr -s '-' | sed 's/-$//').log"
    local start=$SECONDS
    printf '==> %s\n' "$name"
    if "$@" > "$log" 2>&1; then
        printf 'OK      %4ss  %s\n' "$((SECONDS - start))" "$name" >> "$VALIDATE_REPORT.steps"
        return 0
    fi
    printf 'FAILED  %4ss  %s\n' "$((SECONDS - start))" "$name" >> "$VALIDATE_REPORT.steps"
    echo "---- last lines of $log ----"
    tail -n 40 "$log"
    finish "FAILED at step: $name"
    exit 1
}

# Facts about the platform and the installed versions, collected as far as
# they are available at the time of the call.
environment_report() {
    local app="${1:-}"
    echo "Platform:    $( (. /etc/os-release 2>/dev/null && echo "$PRETTY_NAME") || uname -s) ($(uname -m))"
    echo "PHP:         $(php -r 'echo PHP_VERSION;' 2>/dev/null || echo '-')"
    echo "Composer:    $(composer --version 2>/dev/null | awk '{print $3}' || echo '-')"
    echo "Nginx:       $(nginx -v 2>&1 | sed 's#.*/##' || echo '-')"
    if [ -n "$app" ] && [ -f "$app/artisan" ]; then
        echo "Laravel:     $(cd "$app" && php artisan --version 2>/dev/null | awk '{print $3}')"
        echo "YARM Core:   $(cd "$app" && composer show yarm/yarm 2>/dev/null | awk '/^versions/ {print $NF}')"
    fi
    echo "Database:    ${VALIDATE_DB:-sqlite}${VALIDATE_DB_VERSION:+ $VALIDATE_DB_VERSION}"
    echo "Source:      ${VALIDATE_SOURCE_DESC:-unknown}"
}

finish() {
    local result="$1"
    {
        echo "YARM installation validation"
        echo "Guide:       ${VALIDATE_GUIDE:-unknown}"
        echo "Date:        $(date -u '+%Y-%m-%d %H:%M UTC')"
        environment_report "${VALIDATE_APP:-}"
        echo
        cat "$VALIDATE_REPORT.steps"
        echo
        echo "Result:      $result"
    } > "$VALIDATE_REPORT"
    rm -f "$VALIDATE_REPORT.steps"
    echo
    cat "$VALIDATE_REPORT"
}
