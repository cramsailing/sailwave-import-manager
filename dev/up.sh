#!/bin/sh
# Start the local stack, wait for Joomla to install itself, point mail at the catcher.
set -e
cd "$(dirname "$0")"
docker compose up -d
printf 'Waiting for Joomla'
until docker compose exec -T joomla test -f /var/www/html/configuration.php 2>/dev/null; do printf .; sleep 3; done
echo
docker compose exec -T -u www-data joomla php cli/joomla.php config:set \
  mailer=smtp smtphost=mail smtpport=1025 smtpauth=0 smtpsecure=none mailfrom=noreply@example.org >/dev/null
echo "Site:  http://localhost:8080/   Admin: http://localhost:8080/administrator/ (devadmin)"
echo "Mail:  http://localhost:8025/"
