#!/usr/bin/env bash
# Run migrations and fresh install tasks

# Only when empty: regenerating an existing key breaks sessions and encrypted data.
if ! grep -qE '^APP_KEY=.+' .env; then
    run_php artisan key:generate --force
fi

echo "🗄️ Running migrations..."
run_php artisan migrate --force

[ -e public/storage ] || run_php artisan storage:link

# Permissions only: policies in app/Policies are committed and hand-edited (e.g. SubmissionReviewPolicy);
# regenerating them here would overwrite that logic and leave the git tree dirty for the next pull.
run_php artisan shield:generate --all --panel=admin --option=permissions --no-interaction

if $FRESH_INSTALLATION; then
    echo "🆕 Running fresh install tasks..."

    run_php artisan shield:super-admin --panel=admin
    run_php artisan db:seed --class=EditorRolesSeeder --force
    run_php -d memory_limit=1G -d max_execution_time=300 artisan db:seed --class=WorldSeeder --force
    # Starter KSAAC / JAC content; each only fills empty tables.
    run_php artisan db:seed --class=KsaacContentSeeder --force
    run_php artisan db:seed --class=JournalContentSeeder --force
    run_php artisan db:seed --class=JacContentSeeder --force
fi
