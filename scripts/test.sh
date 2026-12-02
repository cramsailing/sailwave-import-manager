#!/bin/sh
# Run PHPUnit in Docker (no local PHP needed) on the oldest PHP the project supports, 8.3 by default.
# Usage: scripts/test.sh [php-version]   e.g. scripts/test.sh 8.5
# Dependencies are installed with the composer image; the tests run on the chosen PHP, because
# libxml and mbstring behave differently between PHP versions and the parser depends on them.
set -e
cd "$(dirname "$0")/.."
PHP="${1:-8.3}"
docker run --rm -v "$PWD":/app -w /app composer:2 composer install -q --no-progress --ignore-platform-reqs
docker run --rm -v "$PWD":/app -w /app "php:$PHP-cli" php vendor/bin/phpunit
