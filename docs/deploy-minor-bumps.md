# Deploy runbook: dependency minor bumps (branch `chore/minor-bumps`)

Laravel 13.38 → 13.46, Filament 5.10.3 → 5.12.6, Livewire 4.4.8 → 4.4.12, plus
93 other minor/patch updates. Same majors, PHP 8.3 compatible (platform pinned
to 8.3.0 in `composer.json`). No new migrations, no data changes, no config
changes required.

Run as the deploy user from the app root (`$APP` below). Replace placeholders.

## 0. Pre-flight

```bash
cd $APP
php -v                      # must be 8.3.x
git status --short          # must be clean; stop if not
git rev-parse HEAD > ~/ksaac-pre-deploy-commit.txt
```

## 1. Backups

```bash
TS=$(date +%Y%m%d-%H%M)
mkdir -p ~/backups/$TS

# Full DB dump (single transaction, no table locks for InnoDB)
mysqldump --single-transaction --routines --triggers \
  -h $DB_HOST -u $DB_USER -p $DB_DATABASE | gzip > ~/backups/$TS/db.sql.gz

# Code archive incl. vendor and .env (exclude storage/app user files if huge;
# they are not touched by this deploy)
tar -czf ~/backups/$TS/code.tar.gz \
  --exclude='storage/logs/*' --exclude='storage/framework/cache/*' \
  -C $(dirname $APP) $(basename $APP)

ls -lh ~/backups/$TS        # confirm both files are non-trivial in size
gunzip -t ~/backups/$TS/db.sql.gz && echo "db dump OK"
```

## 2. Maintenance mode

```bash
php artisan down --retry=60 --secret="<random-bypass-token>"
```

Bypass for checks: `https://<site>/<random-bypass-token>`.

## 3. Update code and dependencies

```bash
git fetch origin
git checkout <release branch>      # branch the bumps were merged into
git pull --ff-only
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
```

`composer install` runs `filament:upgrade` via `post-autoload-dump`.
If composer reports "lock file is not up to date", stop and roll back:
the lock committed on the branch must be the one deployed.

## 4. Migrate, rebuild caches

```bash
php artisan migrate --force          # expected: "Nothing to migrate"
php artisan optimize:clear
php artisan filament:optimize-clear
php artisan filament:upgrade
php artisan optimize
php artisan filament:optimize
php artisan queue:restart            # QUEUE_CONNECTION=database
```

Note: `scripts/deploy.sh` also runs `shield:generate --all` on every deploy.
Not needed for this release; skip it unless you deploy via that script.

## 5. Bring up and verify

```bash
php artisan up
```

Checklist (use the bypass URL before `up` if you want to verify first):

- [ ] `php artisan about` shows Laravel 13.46.x, PHP 8.3.x
- [ ] Public homepage and JAC site load, both languages (en/ar), RTL correct
- [ ] `/admin` login works; dashboard widgets load (not stuck on "Loading…")
- [ ] One list page: search, sort, filter, pagination
- [ ] One edit page opens; Save shows validation if a required field is empty
- [ ] Media thumbnails render (medialibrary/glide)
- [ ] Language switcher in admin toggles en/ar
- [ ] Browser devtools: no 404s on `/css/filament/*`, `/js/filament/*`, `/fonts/filament/*`
- [ ] MyFatoorah: open a payment page (do not complete a live payment unless intended)
- [ ] `tail -n 100 storage/logs/laravel.log` shows no new errors
- [ ] Queue worker running (`ps aux | grep queue:work`)

## 6. Rollback

No schema or data changed, so rollback is code-only.

```bash
php artisan down --retry=60
git checkout $(cat ~/ksaac-pre-deploy-commit.txt)
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan optimize:clear && php artisan filament:optimize-clear
php artisan optimize && php artisan filament:optimize
php artisan queue:restart
php artisan up
```

If composer cannot install (network/registry issue), restore the archive:

```bash
php artisan down
mv $APP $APP.failed
tar -xzf ~/backups/$TS/code.tar.gz -C $(dirname $APP)
php artisan optimize:clear && php artisan up
```

DB restore (only if something unexpectedly wrote bad data):

```bash
gunzip < ~/backups/$TS/db.sql.gz | mysql -h $DB_HOST -u $DB_USER -p $DB_DATABASE
```
