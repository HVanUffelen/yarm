#!/usr/bin/env bash
# Runs ubuntu-guide.sh in a throwaway Ubuntu 24.04 container. For MySQL it also
# starts a throwaway MySQL 8.4 container. Both run on their own Docker network
# and are removed at the end; no existing database is touched.
#
# Usage: run-ubuntu-docker.sh [sqlite|mysql] [RESULT_DIR]
# Environment: YARM_VERSION (see ubuntu-guide.sh), YARM_SOURCE (default: this
# repository), KEEP=1 to keep the containers for inspection.
# Needs Docker and internet access (Ubuntu packages, Composer, Packagist).
set -u
DB="${1:-sqlite}"
case "$DB" in sqlite|mysql) ;; *) echo "Usage: $0 [sqlite|mysql] [RESULT_DIR]" >&2; exit 2 ;; esac
HERE="$(cd "$(dirname "$0")" && pwd)"
SOURCE="$(cd "${YARM_SOURCE:-$HERE/../..}" && pwd)"
RESULTS="${2:-$PWD/yarm-validate-ubuntu-$DB-$(date +%Y%m%d-%H%M%S)}"
mkdir -p "$RESULTS"
ID="yarm-validate-$$"
NET="$ID-net"

cleanup() {
    if [ "${KEEP:-0}" = 1 ]; then
        echo "Kept for inspection: container $ID-ubuntu$([ "$DB" = mysql ] && echo " and $ID-mysql"), network $NET."
        echo "Remove them with: docker rm -f $ID-ubuntu $ID-mysql; docker network rm $NET"
        return
    fi
    docker rm -f "$ID-ubuntu" "$ID-mysql" > /dev/null 2>&1
    docker network rm "$NET" > /dev/null 2>&1
}
trap cleanup EXIT

docker network create "$NET" > /dev/null
DB_ENV=()
if [ "$DB" = mysql ]; then
    ROOT_PW="$(head -c 18 /dev/urandom | base64 | tr -dc 'A-Za-z0-9')"
    YARM_PW="$(head -c 18 /dev/urandom | base64 | tr -dc 'A-Za-z0-9')"
    docker run -d --name "$ID-mysql" --network "$NET" -e MYSQL_ROOT_PASSWORD="$ROOT_PW" mysql:8.4 > /dev/null
    echo "Waiting for MySQL ..."
    # Over TCP: the image's temporary setup server only listens on the socket.
    ready=0
    for _ in $(seq 1 90); do
        if docker exec -e MYSQL_PWD="$ROOT_PW" "$ID-mysql" mysqladmin ping -h 127.0.0.1 -uroot --silent > /dev/null 2>&1; then
            ready=1; break
        fi
        sleep 2
    done
    [ "$ready" = 1 ] || { echo "MySQL didn't start within 3 minutes." >&2; exit 1; }
    # Guide step 3, option B. The user is 'yarm'@'%' instead of 'yarm'@'localhost',
    # because the application runs in a different container.
    docker exec -i -e MYSQL_PWD="$ROOT_PW" "$ID-mysql" mysql -uroot <<SQL || exit 1
CREATE DATABASE yarm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'yarm'@'%' IDENTIFIED BY '$YARM_PW';
GRANT ALL PRIVILEGES ON yarm.* TO 'yarm'@'%';
SQL
    DB_ENV=(-e DB_HOST="$ID-mysql" -e DB_PORT=3306 -e DB_PASSWORD="$YARM_PW")
fi

# The container starts as root only to create the deploy user with sudo rights,
# as on a fresh server; the guide itself runs as that user.
docker run --name "$ID-ubuntu" --network "$NET" \
    -v "$SOURCE:/yarm-src:ro" -v "$HERE:/validate:ro" -v "$RESULTS:/results" \
    -e VALIDATE_DB="$DB" -e YARM_VERSION="${YARM_VERSION:-}" ${DB_ENV[@]+"${DB_ENV[@]}"} \
    -e HOST_UID="$(id -u)" -e HOST_GID="$(id -g)" \
    ubuntu:24.04 bash -c '
        set -u
        export DEBIAN_FRONTEND=noninteractive
        apt-get update -qq > /dev/null && apt-get install -y -qq sudo > /dev/null
        useradd -m -s /bin/bash deploy
        echo "deploy ALL=(ALL) NOPASSWD:ALL" > /etc/sudoers.d/deploy
        sudo -u deploy --preserve-env=VALIDATE_DB,YARM_VERSION,DB_HOST,DB_PORT,DB_PASSWORD \
            VALIDATE_REPORT=/tmp/report.txt VALIDATE_LOG_DIR=/tmp/logs YARM_SOURCE=/yarm-src \
            bash /validate/ubuntu-guide.sh
        status=$?
        cp -r /tmp/report.txt /tmp/logs /results/ 2>/dev/null
        chown -R "$HOST_UID:$HOST_GID" /results
        exit $status'
STATUS=$?
echo
echo "Report and step logs: $RESULTS"
exit $STATUS
