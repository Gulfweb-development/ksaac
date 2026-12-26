#!/usr/bin/env bash
# Pull latest code, check .env and vendor directory

FRESH_INSTALLATION=false

echo "📥 Pulling latest code..."
# --ff-only: stop instead of creating a merge commit when the server copy has diverged.
git pull --ff-only

if [ ! -f .env ]; then
    echo "⚙️ Copying .env.example to .env..."
    cp .env.example .env
    echo "✍️ Please edit your .env file and rerun the script."
    exit 1
fi

if [ ! -d "vendor" ]; then
    FRESH_INSTALLATION=true
fi

echo "🆕 Fresh installation: $FRESH_INSTALLATION"
export FRESH_INSTALLATION
