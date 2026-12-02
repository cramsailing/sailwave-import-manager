#!/bin/sh
# Stop the stack and delete its data (database, Joomla files). The inbox folder is kept.
cd "$(dirname "$0")" && docker compose down -v
