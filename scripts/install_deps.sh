#!/usr/bin/env bash
# Install composer dependencies (front-end assets are prebuilt and committed in public/build)

echo "📦 Installing composer dependencies..."
if $IS_PRODUCTION; then
    run_composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
else
    run_composer install --no-interaction
fi
