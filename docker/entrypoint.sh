#!/bin/sh
set -e

# Create the app key once and keep it in the storage volume, so sessions survive a rebuild.
key_file=storage/app/docker-app.key

if [ -z "$APP_KEY" ]; then
    if [ ! -s "$key_file" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key_file"
        chown www-data:www-data "$key_file"
        chmod 600 "$key_file"
    fi

    APP_KEY=$(cat "$key_file")
    export APP_KEY
fi

# Only the web container prepares the database; the scheduler waits for it.
if [ "$1" = "apache2-foreground" ]; then
    setpriv --reuid=www-data --regid=www-data --init-groups php artisan migrate --seed --force
fi

exec "$@"
