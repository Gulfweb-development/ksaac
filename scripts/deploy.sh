#!/usr/bin/env bash
set -e

# Run from the app root whatever directory the script is called from.
cd "$(dirname "${BASH_SOURCE[0]}")/.."

# Source the scripts in order
source ./scripts/detect_os.sh
source ./scripts/setup_commands.sh
source ./scripts/pre_deploy.sh

# Production: keep visitors on the maintenance page while code and DB change; bring it back up even if a step fails.
if $IS_PRODUCTION && ! $FRESH_INSTALLATION; then
    run_php artisan down --retry=60 || true
    trap 'run_php artisan up' EXIT
fi

source ./scripts/install_deps.sh
source ./scripts/migrate.sh
source ./scripts/optimize.sh

echo "✅ Deployment complete!"
