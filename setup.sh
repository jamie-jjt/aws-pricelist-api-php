#!/bin/sh
set -e

TARGET=/laravel

if [ ! -f "$TARGET/vendor/autoload.php" ]; then
    echo "=== Creating fresh Laravel project ==="
    composer create-project laravel/laravel "$TARGET" --prefer-dist --no-interaction

    echo "=== Adding AWS SDK ==="
    cd "$TARGET"
    composer require aws/aws-sdk-php:"^3.300" --no-interaction

    echo "=== Generating APP_KEY ==="
    php artisan key:generate --force
else
    echo "=== Laravel already installed ==="
fi

echo "=== Setup complete ==="
