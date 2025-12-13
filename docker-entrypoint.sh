#!/bin/sh
set -e

# var/ is a mounted named volume, so the image-time chown does not survive.
# Apache runs as www-data and must be able to write cache/log/data at runtime.
chown -R www-data:www-data /var/www/html/var

exec "$@"
