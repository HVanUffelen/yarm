#!/usr/bin/env bash
# Follows docs/installation/ubuntu.md step by step on a clean Ubuntu 24.04
# system, then checks the result. Run it as the deploy user (a user with sudo
# rights), never as root. It installs into /var/www/yarm, so only run it on a
# throwaway system: a container (see run-ubuntu-docker.sh) or a test VM.
#
# Settings (environment variables):
#   VALIDATE_DB          sqlite (default) or mysql
#   DB_HOST, DB_PORT     MySQL server; the database "yarm" and the user "yarm"
#   DB_PASSWORD          must exist already (guide step 3, option B)
#   YARM_SOURCE          a local clone of YARM Core (default /yarm-src)
#   YARM_VERSION         empty: install the files in YARM_SOURCE as they are;
#                        a version such as 0.8.22: install that release through
#                        a Composer "vcs" repository, as the guide does
#   SHIFT_IDS            1 (default): reference data starts at unusual IDs
#   APP_HOST             server_name and APP_URL host (default localhost)
#   ADMIN_PASSWORD       optional; a random password is used otherwise
# DB_CONNECTION, DB_DATABASE, DB_USERNAME, DB_URL, and DB_SOCKET must not be set:
# the check chooses the database itself, and stops before migrations if the
# database isn't new.
set -u
HERE="$(cd "$(dirname "$0")" && pwd)"
. "$HERE/lib.sh"

VALIDATE_GUIDE="docs/installation/ubuntu.md"
VALIDATE_DB="${VALIDATE_DB:-sqlite}"
YARM_SOURCE="${YARM_SOURCE:-/yarm-src}"
YARM_VERSION="${YARM_VERSION:-}"
SHIFT_IDS="${SHIFT_IDS:-1}"
APP_HOST="${APP_HOST:-localhost}"
APP=/var/www/yarm
VALIDATE_APP="$APP"
ADMIN_EMAIL="validation-admin@example.org"
ADMIN_PASSWORD="${ADMIN_PASSWORD:-Va1!$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')}"
export ADMIN_EMAIL ADMIN_PASSWORD
APT="sudo DEBIAN_FRONTEND=noninteractive apt"
if [ -n "$YARM_VERSION" ]; then
    VALIDATE_SOURCE_DESC="release $YARM_VERSION (Composer vcs repository $YARM_SOURCE)"
else
    VALIDATE_SOURCE_DESC="files in $YARM_SOURCE (Composer path repository)"
fi

if [ "$(id -u)" = 0 ]; then
    echo "Run this script as the deploy user, not as root." >&2
    exit 2
fi
if [ "$VALIDATE_DB" != sqlite ] && [ "$VALIDATE_DB" != mysql ]; then
    echo "VALIDATE_DB must be sqlite or mysql." >&2
    exit 2
fi
if [ "$VALIDATE_DB" = mysql ] && { [ -z "${DB_HOST:-}" ] || [ -z "${DB_PASSWORD:-}" ]; }; then
    echo "For MySQL, set DB_HOST and DB_PASSWORD (the database \"yarm\" and the user \"yarm\" must exist)." >&2
    exit 2
fi
# The check sets the database connection itself. Laravel would prefer these
# variables over .env, so an inherited value could point it at another database.
for var in DB_CONNECTION DB_DATABASE DB_USERNAME DB_URL DB_SOCKET; do
    if [ -n "${!var:-}" ]; then
        echo "$var is set in the environment. Unset it: this check chooses the database itself." >&2
        exit 2
    fi
done
# Never overwrite an existing installation.
if [ -e "$APP" ] || [ -e /etc/nginx/sites-available/yarm ]; then
    echo "$APP or the Nginx site 'yarm' already exists. Run this check only on a fresh system." >&2
    exit 2
fi
# Allow Git to read a clone that belongs to another user. A Git configuration
# file of its own (GIT_CONFIG_GLOBAL) leaves the user's ~/.gitconfig untouched.
GIT_CONFIG_GLOBAL="$(mktemp)"
printf '[safe]\n\tdirectory = *\n' > "$GIT_CONFIG_GLOBAL"
export GIT_CONFIG_GLOBAL
trap 'rm -f "$GIT_CONFIG_GLOBAL"' EXIT

# 1. Install the system packages
step "1. Install the system packages" bash -c "
    set -e
    sudo apt update
    $APT install -y software-properties-common
    sudo add-apt-repository -y ppa:ondrej/php
    sudo apt update
    $APT install -y nginx php8.4-fpm php8.4-cli php8.4-xml php8.4-intl \
        php8.4-zip php8.4-gd php8.4-mbstring php8.4-curl php8.4-sqlite3 \
        php8.4-mysql unzip git curl
    php -v | grep -q '^PHP 8\.4'"

# 2. Install Composer
step "2. Install Composer" bash -c '
    set -e
    cd ~
    curl -sS https://getcomposer.org/installer -o composer-setup.php
    php composer-setup.php
    sudo mv composer.phar /usr/local/bin/composer
    rm composer-setup.php
    composer --version'

# 3. Prepare the database
if [ "$VALIDATE_DB" = mysql ]; then
    step "3. Prepare the database (MySQL: database and user exist)" php -r '
        $pdo = new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=yarm", "yarm", getenv("DB_PASSWORD"));
        echo "MySQL ", $pdo->query("select version()")->fetchColumn(), "\n";'
    VALIDATE_DB_VERSION="$(php -r '$p = new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=yarm", "yarm", getenv("DB_PASSWORD")); echo $p->query("select version()")->fetchColumn();' 2>/dev/null)"
else
    VALIDATE_DB_VERSION="$(php -r 'echo (new PDO("sqlite::memory:"))->query("select sqlite_version()")->fetchColumn();' 2>/dev/null)"
fi

# 4. Create the Laravel application
step "4. Create the Laravel application" bash -c "
    set -e
    sudo mkdir -p $APP
    sudo chown \"\$USER\":www-data $APP
    composer create-project laravel/laravel:^12 $APP
    cd $APP
    sed -i 's#^APP_URL=.*#APP_URL=http://$APP_HOST#' .env"
if [ "$VALIDATE_DB" = mysql ]; then
    # The guide edits these lines with nano; the same change, without an editor.
    step "4. Set the MySQL connection in .env" bash -c "
        set -e
        cd $APP
        for kv in DB_CONNECTION=mysql DB_HOST=$DB_HOST DB_PORT=${DB_PORT:-3306} DB_DATABASE=yarm DB_USERNAME=yarm DB_PASSWORD=\"\$DB_PASSWORD\"; do
            key=\${kv%%=*}
            sed -i \"/^#\\? *\$key=/d\" .env
            echo \"\$kv\" >> .env
        done"
fi
step "4. Check which database Laravel uses" bash -c "
    set -e
    cd $APP
    php artisan config:clear
    php artisan config:show database | tee /dev/stderr | grep -E '^ *default ' | grep -q '$VALIDATE_DB'"
# Never change an existing database: migrations, ID shifting, and seeding below
# only run on a database that was created for this check.
step "4. The database is new (no existing data is changed)" php "$HERE/check-installation.php" "$APP" fresh-database

# 5. Install YARM
if [ -n "$YARM_VERSION" ]; then
    step "5. Install YARM $YARM_VERSION" bash -c "
        set -e
        cd $APP
        # A mirror that belongs to this user, so Composer's own Git calls accept it.
        rm -rf /tmp/yarm-validate-src.git
        git clone --quiet --mirror $YARM_SOURCE /tmp/yarm-validate-src.git
        composer config repositories.yarm vcs /tmp/yarm-validate-src.git
        composer require yarm/yarm:$YARM_VERSION
        php artisan yarm:install"
else
    # Composer needs a version for the files; use the last release tag before them.
    step "5. Find the last release tag in $YARM_SOURCE" bash -c "
        git -C '$YARM_SOURCE' describe --tags --abbrev=0 > /tmp/yarm-validate-tag ||
            { echo 'No release tag found. Fetch the tags (git fetch --tags) or set YARM_VERSION.'; exit 1; }
        cat /tmp/yarm-validate-tag"
    VERSION_FOR_TREE="$(sed 's/^v//' /tmp/yarm-validate-tag)"
    step "5. Install YARM from $YARM_SOURCE (as $VERSION_FOR_TREE)" bash -c "
        set -e
        cd $APP
        composer config repositories.yarm '{\"type\": \"path\", \"url\": \"$YARM_SOURCE\", \"options\": {\"symlink\": false, \"versions\": {\"yarm/yarm\": \"$VERSION_FOR_TREE\"}}}'
        composer require yarm/yarm:$VERSION_FOR_TREE
        php artisan yarm:install"
fi
step "5. Remove Laravel's default start page" bash -c "
    set -e
    cd $APP
    sed -i \"/Route::get('\\/', function/,/});/d\" routes/web.php
    ! grep -q \"Route::get('/', function\" routes/web.php"

# 6. Create the database tables and reference data
step "6. php artisan migrate" bash -c "cd $APP && php artisan migrate"
if [ "$SHIFT_IDS" = 1 ]; then
    step "6. Let reference data start at unusual IDs (101, 205, 9901, ...)" php "$HERE/check-installation.php" "$APP" shift-ids
fi
step "6. Add a decoy language before seeding (shares the code dut)" php "$HERE/check-installation.php" "$APP" decoys-before
step "6. Seed the reference data" bash -c "cd $APP && php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'"
step "6. Seeding again changes no counts" bash -c "
    set -e
    cd $APP
    php $HERE/check-installation.php $APP counts > /tmp/counts-1.txt
    php artisan db:seed --class='Database\Seeders\YarmDatabaseSeeder'
    php $HERE/check-installation.php $APP counts > /tmp/counts-2.txt
    cat /tmp/counts-2.txt
    diff /tmp/counts-1.txt /tmp/counts-2.txt"
step "6. Add a decoy language after seeding (shares the code pap)" php "$HERE/check-installation.php" "$APP" decoys-after
step "6. Every reference-data name resolves to its own row" php "$HERE/check-installation.php" "$APP" reference-data \
    "$([ "$SHIFT_IDS" = 1 ] && echo expect-shifted)"

# 7. Create an administrator
step "7. Create an administrator" bash -c "
    cd $APP && php artisan yarm:create-admin --no-interaction --name='Validation Admin' \
        --email='$ADMIN_EMAIL' --password-env=ADMIN_PASSWORD"

# 8. Set the file permissions
step "8. Set the file permissions (ACLs)" bash -c "
    set -e
    cd $APP
    $APT install -y acl
    sudo setfacl -R -m u:www-data:rwX -m u:\"\$USER\":rwX storage bootstrap/cache
    sudo setfacl -dR -m u:www-data:rwX -m u:\"\$USER\":rwX storage bootstrap/cache
    if [ '$VALIDATE_DB' = sqlite ]; then
        sudo setfacl -m u:www-data:rwX -m u:\"\$USER\":rwX database database/database.sqlite
        sudo setfacl -d -m u:www-data:rwX -m u:\"\$USER\":rwX database
    fi"

# 9. Configure Nginx (the guide writes this file with nano)
step "9. Configure Nginx" bash -c "
    set -e
    sudo tee /etc/nginx/sites-available/yarm > /dev/null <<'NGINX'
server {
    listen 80;
    server_name $APP_HOST;
    root /var/www/yarm/public;
    index index.php;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \\.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\\.(?!well-known).* {
        deny all;
    }
}
NGINX
    sudo ln -s /etc/nginx/sites-available/yarm /etc/nginx/sites-enabled/yarm
    sudo rm /etc/nginx/sites-enabled/default
    sudo nginx -t
    # Containers have no systemd: start the services directly there.
    if pidof systemd > /dev/null; then
        sudo systemctl reload nginx
    else
        sudo service php8.4-fpm start
        sudo service nginx start
    fi"

# 10. Verify the installation
step "10. Verify the installation (HTTP smoke test)" bash "$HERE/smoke-test.sh" "http://127.0.0.1"

# Extra checks from work item #16. The guide says to run Artisan as the deploy user,
# but deployments run as root broke installations before (HTTP 500 from root-owned
# cache files). Simulate one, then the web server must still work.
step "Build the caches as root (simulated root-run deployment)" bash -c "cd $APP && sudo php artisan optimize"
step "File-cache write as root (creates root-owned cache folders)" \
    sudo php "$HERE/check-installation.php" "$APP" cache-write yarm-validate-shared-key
step "File-cache write as www-data after the root-run commands" \
    sudo -u www-data php "$HERE/check-installation.php" "$APP" cache-write yarm-validate-shared-key
step "HTTP smoke test after the root-run commands" bash "$HERE/smoke-test.sh" "http://127.0.0.1"

finish "PASSED"
