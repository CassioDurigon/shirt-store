#!/bin/sh
set -eu
chown -R www-data:www-data storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod 2770 {} +
find storage bootstrap/cache -type f -exec chmod 0660 {} +
