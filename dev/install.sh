#!/bin/sh
# Install (or upgrade) the built package into the local Joomla.
# Joomla unpacks next to the zip, so work from a copy in its tmp folder.
set -e
cd "$(dirname "$0")"
docker compose exec -T -u www-data joomla cp /build/pkg_sailwaveimport.zip /var/www/html/tmp/pkg_sailwaveimport.zip
docker compose exec -T -u www-data joomla php cli/joomla.php extension:install --path=/var/www/html/tmp/pkg_sailwaveimport.zip
docker compose exec -T -u www-data joomla rm -f /var/www/html/tmp/pkg_sailwaveimport.zip
