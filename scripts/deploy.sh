#!/usr/bin/env bash
set -euo pipefail
base=/srv/neova
export PHP_INI_SCAN_DIR=:$base/ini
export HOME=$base/shared
exec 9>"$base/shared/deploy.lock"
flock 9
previous=$(readlink -f "$base/live/current" || true)
latest=$(git ls-remote https://github.com/AmirMehrabi/neova.ir.git refs/heads/main | cut -f1)
if [[ -f "$previous/.revision" && $(cat "$previous/.revision") == "$latest" ]]; then
    exit 0
fi
release=$(mktemp -d "$base/releases/XXXXXXXX")
chmod 755 "$release"
git clone --depth 1 --branch main https://github.com/AmirMehrabi/neova.ir.git "$release"
cd "$release"
commit=$(git rev-parse HEAD)
echo "$commit" > .revision
ln -s "$base/shared/.env" .env
for dir in app logs; do
    mv "storage/$dir" "storage/$dir.dist"
    ln -s "$base/shared/$dir" "storage/$dir"
done
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --ignore-scripts
npm run build
chmod 700 bootstrap/cache storage/framework
php artisan config:cache -n
php artisan route:cache -n
php artisan view:cache -n
php artisan migrate --force -n
php artisan db:seed --force -n
php artisan route:list --except-vendor -n >/dev/null
switch_release() {
    ln -s "$1" "$base/live/next-$$"
    mv -Tf "$base/live/next-$$" "$base/live/current"
}
switch_release "$release"
if [[ -f "$previous/.revision" ]]; then
    if ! curl --resolve neova.ir:443:127.0.0.1 -fsS --max-time 15 https://neova.ir/login | grep 'name="password"' >/dev/null; then
        switch_release "$previous"
        exit 1
    fi
fi
php artisan queue:restart -n
# Keep the current release and four rollback candidates. Never prune the live target.
python3 - <<'PY'
from pathlib import Path
import shutil
root = Path('/srv/neova/releases')
active = Path('/srv/neova/live/current').resolve()
backups = sorted((p for p in root.iterdir() if p != active and not p.is_symlink()
                  and (p / '.revision').is_file()), key=lambda p: p.stat().st_mtime, reverse=True)
for old in backups[4:]:
    shutil.rmtree(old)
PY
