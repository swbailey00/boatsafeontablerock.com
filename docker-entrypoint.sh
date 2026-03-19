#!/bin/sh
# Ensure the SQLite database file is owned by www-data so PHP-FPM can read/write it.
# This is needed because the file is bind-mounted from the host where ownership differs.
touch /var/www/html/boatsafe.db
chown www-data:www-data /var/www/html/boatsafe.db
exec "$@"
