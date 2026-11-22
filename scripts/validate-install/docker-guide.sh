#!/usr/bin/env bash
# Follows docs/installation/docker.md step by step in a temporary folder, then
# checks the result. The Dockerfile, php.ini, Nginx configuration, and
# compose.yaml are taken from the guide itself, so the check always tests what
# the guide says.
#
# It runs on the Docker host and doesn't touch other Compose projects: it uses
# its own project name, image name, port, and volume, and removes all of them
# at the end (KEEP=1 keeps them for inspection).
#
# Settings (environment variables):
#   YARM_SOURCE     a local clone of YARM Core (default: this repository)
#   YARM_VERSION    empty: install the files in YARM_SOURCE as they are;
#                   a version such as 0.8.22: install that release (vcs repository)
#   SHIFT_IDS       1 (default): reference data starts at unusual IDs
#   VALIDATE_PORT   host port for Nginx (default 18080)
#   VALIDATE_HTTP_HOST  host name under which that port is reachable (default 127.0.0.1)
#   RESULTS         folder for the report and the step logs
# Needs Docker with Compose, bash, curl, and internet access.
set -u
HERE="$(cd "$(dirname "$0")" && pwd)"
GUIDE="$(cd "$HERE/../.." && pwd)/docs/installation/docker.md"
YARM_SOURCE="$(cd "${YARM_SOURCE:-$HERE/../..}" && pwd)"
YARM_VERSION="${YARM_VERSION:-}"
SHIFT_IDS="${SHIFT_IDS:-1}"
PORT="${VALIDATE_PORT:-18080}"
HTTP_HOST="${VALIDATE_HTTP_HOST:-127.0.0.1}"
ID="yarm-validate-docker-$$"
DIR="$(mktemp -d "/tmp/$ID.XXXXXX")" || { echo "Can't create a temporary folder." >&2; exit 2; }
RESULTS="${RESULTS:-$PWD/$ID}"
mkdir -p "$RESULTS"
export VALIDATE_REPORT="$RESULTS/report.txt" VALIDATE_LOG_DIR="$RESULTS/logs"
. "$HERE/lib.sh"
VALIDATE_GUIDE="docs/installation/docker.md"
VALIDATE_DB=mysql
ADMIN_EMAIL="validation-admin@example.org"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-Va1!$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')}"
export ADMIN_EMAIL ADMIN_PASSWORD
if [ -n "$YARM_VERSION" ]; then
    VALIDATE_SOURCE_DESC="release $YARM_VERSION (Composer vcs repository $YARM_SOURCE)"
else
    VALIDATE_SOURCE_DESC="files in $YARM_SOURCE (Composer path repository)"
fi

dc() { (cd "$DIR" && docker compose -p "$ID" -f compose.yaml -f compose.validate.yaml "$@"); }
cleanup() {
    if [ "${KEEP:-0}" = 1 ]; then
        echo "Kept for inspection: Compose project $ID in $DIR."
        echo "Remove it with: (cd $DIR && docker compose -p $ID --profile worker down -v) && docker image rm $ID-php && docker run --rm -v $DIR:/d ubuntu:24.04 rm -rf /d/app && rm -rf $DIR"
        return
    fi
    dc --profile worker down -v --remove-orphans > /dev/null 2>&1
    docker image rm "$ID-php" > /dev/null 2>&1
    # Files created by root inside the containers can't be removed by the host user.
    rm -rf "$DIR" 2>/dev/null || docker run --rm -v "$DIR:/d" ubuntu:24.04 rm -rf /d/app > /dev/null 2>&1
    rm -rf "$DIR" 2>/dev/null
}
trap cleanup EXIT

# The first fenced code block after the line "`<file>`:" in the guide.
extract() {
    awk -v marker="\`$1\`:" '
        $0 == marker { found = 1; next }
        found && /^```/ { if (inblock) exit; inblock = 1; next }
        inblock { print }
    ' "$GUIDE"
}

# Facts about the platform: the Docker host, and PHP/Composer inside the image.
environment_report() {
    echo "Platform:    Docker $(docker version --format '{{.Server.Version}}' 2>/dev/null) on $(docker info --format '{{.OperatingSystem}}' 2>/dev/null), Compose $(docker compose version --short 2>/dev/null)"
    if dc ps --status running --services 2>/dev/null | grep -q '^php$'; then
        echo "PHP:         $(dc exec -T php php -r 'echo PHP_VERSION;' 2>/dev/null)"
        echo "Composer:    $(dc exec -T php composer --version 2>/dev/null | awk '{print $3}')"
        echo "Laravel:     $(dc exec -T php php artisan --version 2>/dev/null | awk '{print $3}')"
        echo "YARM Core:   $(dc exec -T php composer show yarm/yarm 2>/dev/null | awk '/^versions/ {print $NF}')"
        echo "Database:    mysql $(dc exec -T mysql mysqld --version 2>/dev/null | grep -o '[0-9]*\.[0-9]*\.[0-9]*' | head -1)"
    fi
    echo "Source:      $VALIDATE_SOURCE_DESC"
}

# 1. Create the project files
step "1. Create the project files from the guide" bash -c "
    set -e
    cd '$DIR'
    mkdir -p docker/nginx docker/php app
    $(declare -f extract)
    GUIDE='$GUIDE'
    extract docker/php/Dockerfile > docker/php/Dockerfile
    extract docker/php/php.ini > docker/php/php.ini
    extract docker/nginx/default.conf > docker/nginx/default.conf
    extract compose.yaml > compose.yaml
    for f in docker/php/Dockerfile docker/php/php.ini docker/nginx/default.conf compose.yaml; do
        [ -s \"\$f\" ] || { echo \"\$f not found in the guide\"; exit 1; }
        echo \"\$f: \$(wc -l < \"\$f\") lines\"
    done
    # Own image name, so an existing yarm-php:8.4 image isn't replaced.
    sed -i 's#image: yarm-php:8.4#image: $ID-php#' compose.yaml
    # The YARM files and these scripts, for the containers that run Composer and Artisan.
    cat > compose.validate.yaml <<YAML
services:
  php:
    volumes:
      - $YARM_SOURCE:/yarm-src:ro
      - $HERE:/validate:ro
YAML"

# 2. Create the settings file
step "2. Create the settings file" bash -c "
    set -e
    cd '$DIR'
    cat > .env <<EOF
UID=\$(id -u)
GID=\$(id -g)
DB_PASSWORD=\$(openssl rand -hex 16)
DB_ROOT_PASSWORD=\$(openssl rand -hex 16)
YARM_PORT=$PORT
EOF"

# 3. Build the PHP image
step "3. Build the PHP image" dc build
step "3. Check the PHP version and the extensions" bash -c "
    set -e
    $(declare -f dc); ID='$ID'; DIR='$DIR'
    dc run --rm --no-deps php php -v | grep -q '^PHP 8\.4'
    n=\$(dc run --rm --no-deps php php -m | grep -ciE '^(dom|gd|intl|libxml|simplexml|xsl|zip|pdo_mysql)\$')
    echo \"extensions found: \$n of 8\"
    [ \"\$n\" = 8 ]"

# 4. Create the Laravel application
step "4. Create the Laravel application" dc run --rm --no-deps php composer create-project laravel/laravel:^12 .

# 5. Connect the application to MySQL and start the containers
step "5. Connect the application to MySQL" bash -c "
    set -e
    cd '$DIR'
    DBPASS=\$(grep '^DB_PASSWORD=' .env | cut -d= -f2)
    sed -i \
      -e 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' \
      -e 's/^# *DB_HOST=.*/DB_HOST=mysql/' \
      -e 's/^# *DB_PORT=.*/DB_PORT=3306/' \
      -e 's/^# *DB_DATABASE=.*/DB_DATABASE=yarm/' \
      -e 's/^# *DB_USERNAME=.*/DB_USERNAME=yarm/' \
      -e \"s/^# *DB_PASSWORD=.*/DB_PASSWORD=\$DBPASS/\" \
      -e 's#^APP_URL=.*#APP_URL=http://localhost:$PORT#' \
      app/.env
    grep -n '^DB_\|^APP_URL\|^QUEUE' app/.env | sed 's/PASSWORD=.*/PASSWORD=(hidden)/'
    for line in DB_CONNECTION=mysql DB_HOST=mysql DB_DATABASE=yarm DB_USERNAME=yarm QUEUE_CONNECTION=database; do
        grep -q \"^\$line\$\" app/.env || { echo \"missing: \$line\"; exit 1; }
    done"
step "5. Start the containers" bash -c "
    set -e
    $(declare -f dc); ID='$ID'; DIR='$DIR'
    dc up -d
    dc ps
    dc ps mysql | grep -q '(healthy)'
    [ \"\$(dc ps --status running --services | grep -cE '^(php|nginx)\$')\" = 2 ]"
# Never change an existing database: the Compose project and its volume are new,
# and this confirms it before migrations, ID shifting, and seeding.
step "5. The database is new (no existing data is changed)" \
    dc exec -T php php /validate/check-installation.php /var/www/html fresh-database

# 6. Install YARM
if [ -n "$YARM_VERSION" ]; then
    step "6. Install YARM $YARM_VERSION" bash -c "
        set -e
        $(declare -f dc); ID='$ID'; DIR='$DIR'
        # The clone may belong to another user ID; allow Git to read it without
        # writing a global Git configuration (www-data's home isn't writable).
        dc exec -T php composer config repositories.yarm vcs /yarm-src
        dc exec -T -e GIT_CONFIG_COUNT=1 -e GIT_CONFIG_KEY_0=safe.directory -e 'GIT_CONFIG_VALUE_0=*' \
            php composer require yarm/yarm:$YARM_VERSION
        dc exec -T php php artisan yarm:install"
else
    # Composer needs a version for the files; use the last release tag before them.
    step "6. Find the last release tag in $YARM_SOURCE" bash -c "
        git -C '$YARM_SOURCE' -c safe.directory='*' describe --tags --abbrev=0 > '$DIR/tag' ||
            { echo 'No release tag found. Fetch the tags (git fetch --tags) or set YARM_VERSION.'; exit 1; }
        cat '$DIR/tag'"
    VERSION_FOR_TREE="$(sed 's/^v//' "$DIR/tag")"
    step "6. Install YARM from $YARM_SOURCE (as $VERSION_FOR_TREE)" bash -c "
        set -e
        $(declare -f dc); ID='$ID'; DIR='$DIR'
        dc exec -T php composer config repositories.yarm '{\"type\": \"path\", \"url\": \"/yarm-src\", \"options\": {\"symlink\": false, \"versions\": {\"yarm/yarm\": \"$VERSION_FOR_TREE\"}}}'
        dc exec -T php composer require yarm/yarm:$VERSION_FOR_TREE
        dc exec -T php php artisan yarm:install"
fi
step "6. Remove Laravel's default start page" bash -c "
    set -e
    cd '$DIR'
    sed -i \"/Route::get('\\/', function/,/});/d\" app/routes/web.php
    ! grep -q \"Route::get('/', function\" app/routes/web.php"

# 7. Create the database tables, reference data, and an administrator
step "7. php artisan migrate" dc exec -T php php artisan migrate
if [ "$SHIFT_IDS" = 1 ]; then
    step "7. Let reference data start at unusual IDs (101, 205, 9901, ...)" \
        dc exec -T php php /validate/check-installation.php /var/www/html shift-ids
fi
step "7. Add a decoy language before seeding (shares the code dut)" \
    dc exec -T php php /validate/check-installation.php /var/www/html decoys-before
step "7. Seed the reference data" dc exec -T php php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
step "7. Seeding again changes no counts" bash -c "
    set -e
    $(declare -f dc); ID='$ID'; DIR='$DIR'
    dc exec -T php php /validate/check-installation.php /var/www/html counts > '$DIR/counts-1.txt'
    dc exec -T php php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
    dc exec -T php php /validate/check-installation.php /var/www/html counts > '$DIR/counts-2.txt'
    cat '$DIR/counts-2.txt'
    diff '$DIR/counts-1.txt' '$DIR/counts-2.txt'"
step "7. Add a decoy language after seeding (shares the code pap)" \
    dc exec -T php php /validate/check-installation.php /var/www/html decoys-after
step "7. Every reference-data name resolves to its own row" \
    dc exec -T php php /validate/check-installation.php /var/www/html reference-data \
    "$([ "$SHIFT_IDS" = 1 ] && echo expect-shifted)"
step "7. Create an administrator" dc exec -T -e ADMIN_PASSWORD php php artisan yarm:create-admin \
    --no-interaction --name='Validation Admin' --email="$ADMIN_EMAIL" --password-env=ADMIN_PASSWORD

# 8. Verify the installation
step "8. Verify the installation (HTTP smoke test)" bash "$HERE/smoke-test.sh" "http://$HTTP_HOST:$PORT"

# 9. Enable background imports
step "9. Enable background imports and start the queue worker" bash -c "
    set -e
    $(declare -f dc); ID='$ID'; DIR='$DIR'
    cd '$DIR'
    echo 'YARM_BACKGROUND_IMPORTS=true' >> app/.env
    dc exec -T php php artisan config:clear
    dc --profile worker up -d
    dc --profile worker ps --status running --services | grep -q '^queue\$'"
step "9. The queue worker runs a test job" bash -c "
    set -e
    $(declare -f dc); ID='$ID'; DIR='$DIR'
    dc exec -T php php /validate/check-installation.php /var/www/html queue-job
    dc --profile worker logs queue"

# Extra checks from work item #16. In this setup Artisan runs as the PHP-FPM user
# (www-data), so there are no root-run cache commands; build the caches as the
# guide's user and check that the web server can still write and serve.
step "Build the caches (php artisan optimize)" dc exec -T php php artisan optimize
step "File-cache write as the PHP-FPM user after building the caches" \
    dc exec -T php php /validate/check-installation.php /var/www/html cache-write
step "HTTP smoke test after building the caches" bash "$HERE/smoke-test.sh" "http://$HTTP_HOST:$PORT"

finish "PASSED"
