#!/bin/sh
set -e

# Run database migrations on start-up (only the main app container sets this)
if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"