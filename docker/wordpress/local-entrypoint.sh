#!/bin/sh
set -eu
# Install into the local plugins bind mount as well as the fresh container.
mkdir -p /var/www/html/wp-content/plugins/relevanssi
cp -a /opt/wp-senior/plugins/relevanssi/. /var/www/html/wp-content/plugins/relevanssi/
exec /usr/local/bin/docker-entrypoint.sh "$@"
