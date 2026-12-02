#!/bin/sh
# Run PHPUnit in Docker (no local PHP needed).
set -e
cd "$(dirname "$0")/.."
docker run --rm -v "$PWD":/app -w /app composer:2 sh -c 'composer install -q --no-progress && vendor/bin/phpunit'
