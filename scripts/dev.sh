#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
if ! command -v node >/dev/null; then export PATH="$HOME/n/bin:$PATH"; fi
exec node_modules/.bin/concurrently --kill-others --names web,vite,queue,schedule "bash scripts/serve.sh" "npm run dev" "php artisan queue:work --sleep=1 --timeout=360" "php artisan schedule:work"
