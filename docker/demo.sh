#!/bin/sh
# Arranque de la imagen de demostración: MariaDB local, datos ficticios y FrankenPHP.
set -e

DATOS=/tmp/mariadb
SOCKET=/tmp/mariadb.sock

# La base inicial viene dentro de la imagen; se copia a /tmp porque es la carpeta con escritura.
if [ ! -d "$DATOS/mysql" ]; then
  mkdir -p "$DATOS"
  cp -R /opt/mariadb-base/. "$DATOS/"
fi

mariadbd --no-defaults --user=root \
  --datadir="$DATOS" --socket="$SOCKET" --pid-file=/tmp/mariadb.pid --tmpdir=/tmp \
  --skip-networking --skip-log-bin --performance-schema=OFF \
  --innodb-buffer-pool-size=32M --innodb-log-file-size=8M --innodb-use-native-aio=0 \
  --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci &

intentos=0
until mariadb-admin --no-defaults --socket="$SOCKET" --user=root ping > /dev/null 2>&1; do
  intentos=$((intentos + 1))
  if [ "$intentos" -gt 150 ]; then
    echo "MariaDB no arrancó a tiempo" >&2
    exit 1
  fi
  sleep 0.1
done

if command -v php > /dev/null 2>&1; then
  php /app/bin/demo-seed.php
else
  frankenphp php-cli /app/bin/demo-seed.php
fi

exec frankenphp run --config /etc/caddy/Caddyfile
